<?php
/*
 * Carousel : propose une description et des tags (# et @) pour un carousel Instagram.
 * Petit proxy vers l'API Claude. La clé reste ici, sur le serveur, et n'arrive jamais au navigateur.
 *
 * Configuration dans un fichier .env, cherché dans cet ordre :
 *   1. carousel/api/.env       (à côté de ce fichier ; bloqué par le .htaccess du dossier, ignoré par git)
 *   2. ~/sites/.env            (à côté du dossier mustacc.io, donc carrément hors du web)
 *
 *   CLAUDE_API_KEY=sk-ant-...        obligatoire
 *   CAROUSEL_CODE=un-mot-de-passe    conseillé : sans lui, n'importe qui peut utiliser ta clé
 *   CLAUDE_MODEL=claude-opus-5-5     facultatif (claude-sonnet-5-5 coûte deux fois moins)
 *   LIMITE_JOUR=200                  facultatif : appels max par jour, tout le monde confondu
 *   LIMITE_JOUR_IP=40                facultatif : appels max par jour et par adresse IP
 *
 * Appel direct sur l'API HTTP (cURL) plutôt que le SDK PHP : le site est déployé par un simple
 * git reset, sans composer ni dossier vendor.
 */

declare(strict_types=1);
// Un avertissement PHP affiché avant le JSON casserait la réponse : on le journalise au lieu de l'afficher.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function repondre(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function erreur(int $code, string $msg, array $extra = []): void {
    repondre($code, ['erreur' => $msg] + $extra);
}

/* ---------- configuration ---------- */
function lire_env(string $fichier): array {
    $vars = [];
    foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || $ligne[0] === '#' || strpos($ligne, '=') === false) continue;
        [$k, $v] = array_map('trim', explode('=', $ligne, 2));
        if (substr($k, 0, 7) === 'export ') $k = trim(substr($k, 7));
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[-1] === $v[0]) $v = substr($v, 1, -1);
        $vars[$k] = $v;
    }
    return $vars;
}
$candidats = [__DIR__ . '/.env', dirname(__DIR__, 3) . '/.env'];
$env = []; $dossierEnv = null;
foreach ($candidats as $f) {
    if (is_readable($f)) { $env = lire_env($f); $dossierEnv = dirname($f); break; }
}
$cfg = fn(string $k, ?string $defaut = null) => ($env[$k] ?? null) ?: (getenv($k) ?: $defaut);

$cle = $cfg('CLAUDE_API_KEY') ?: $cfg('ANTHROPIC_API_KEY');
$modele     = $cfg('CLAUDE_MODEL', 'claude-opus-5-5');
$codeAttendu = $cfg('CAROUSEL_CODE');
$limiteJour = max(1, (int)$cfg('LIMITE_JOUR', '200'));
$limiteIp   = max(1, (int)$cfg('LIMITE_JOUR_IP', '40'));
$baseUrl    = rtrim($cfg('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'), '/');

/* ---------- diagnostic : /carousel/api/legende.php?diag ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['diag'])) {
    repondre(200, [
        'php' => PHP_VERSION,
        'curl' => function_exists('curl_init'),
        'env' => $dossierEnv === null ? 'introuvable' : ($dossierEnv === __DIR__ ? 'carousel/api/.env' : '~/sites/.env'),
        'cle_presente' => (bool)$cle,
        'cle_format_ok' => (bool)$cle && strpos((string)$cle, 'sk-ant-') === 0,
        'code_requis' => $codeAttendu !== null && $codeAttendu !== '',
        'modele' => $modele,
    ]);
}

/* ---------- garde-fous ---------- */
if (!$cle) erreur(503, "La clé API n'est pas trouvée sur le serveur (fichier .env ou variable CLAUDE_API_KEY).");
if (!function_exists('curl_init')) erreur(500, "L'extension PHP cURL manque sur le serveur.");
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') erreur(405, 'Méthode non autorisée.');
$origine = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origine !== '' && parse_url($origine, PHP_URL_HOST) !== strtok($_SERVER['HTTP_HOST'] ?? '', ':')) {
    erreur(403, 'Origine refusée.');
}
$brut = file_get_contents('php://input', false, null, 0, 12_000_000);
$req = json_decode($brut ?: '', true);
if (!is_array($req)) erreur(400, 'Requête illisible.');

if ($codeAttendu !== null && $codeAttendu !== '' && !hash_equals($codeAttendu, (string)($req['code'] ?? ''))) {
    usleep(400_000);
    erreur(401, "Code d'accès requis.", ['code_requis' => true]);
}

$images = [];
foreach (array_slice((array)($req['images'] ?? []), 0, 10) as $img) {
    $type = (string)($img['type'] ?? '');
    $data = (string)($img['data'] ?? '');
    if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true)) continue;
    if ($data === '' || strlen($data) > 3_000_000 || !preg_match('/^[A-Za-z0-9+\/=]+$/', $data)) continue;
    $images[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $type, 'data' => $data]];
}
if (!$images) erreur(400, 'Aucune image valable reçue.');

$contexte = mb_substr(trim((string)($req['contexte'] ?? '')), 0, 600);
$comptes = [];
foreach (preg_split('/\R/', mb_substr((string)($req['comptes'] ?? ''), 0, 4000)) as $ligne) {
    if (preg_match('/^\s*@?([A-Za-z0-9._]{1,30})\s*(?:[-–—:]\s*(.*))?$/u', $ligne, $m)) {
        $comptes[strtolower($m[1])] = ['nom' => $m[1], 'info' => trim($m[2] ?? '')];
    }
}

/* ---------- limite d'usage (fichier du jour, verrouillé) ---------- */
$dossierData = $dossierEnv ?: sys_get_temp_dir();
$fichierUsage = $dossierData . '/carousel-usage-' . date('Ymd') . '.json';
$fp = @fopen($fichierUsage, 'c+');
if ($fp) {
    flock($fp, LOCK_EX);
    $usage = json_decode(stream_get_contents($fp) ?: '', true) ?: ['total' => 0, 'ip' => []];
    $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '?') . date('Ymd'));
    $parIp = $usage['ip'][$ip] ?? 0;
    if ($usage['total'] >= $limiteJour || $parIp >= $limiteIp) {
        flock($fp, LOCK_UN); fclose($fp);
        erreur(429, "Limite du jour atteinte. Réessaie demain.");
    }
    $usage['total']++; $usage['ip'][$ip] = $parIp + 1;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($usage));
    flock($fp, LOCK_UN); fclose($fp);
    foreach (glob($dossierData . '/carousel-usage-*.json') ?: [] as $vieux) {
        if ($vieux !== $fichierUsage && filemtime($vieux) < time() - 3 * 86400) @unlink($vieux);
    }
}

/* ---------- prompt ---------- */
$systeme = <<<TXT
Tu rédiges la légende d'un post Instagram en carousel, à partir de ses images (dans l'ordre des slides).
Écris en français, sur un ton naturel et chaleureux, à la première personne, comme la personne qui publie. Pas de formules creuses ni d'emojis en rafale (un ou deux au plus, seulement s'ils apportent quelque chose).

- description : 1 à 3 phrases courtes, concrètes sur ce qu'on voit (lieu, ambiance, détail marquant). Sans hashtag ni mention dedans.
- hashtags : 8 à 15 hashtags pertinents, sans le #, en minuscules, sans espace ni accent. Mélange quelques tags larges et des tags plus précis (lieu, sujet, style photo). Pas de tags génériques du type instagood, photooftheday, follow.
- mentions : uniquement des comptes de la liste fournie, et seulement s'ils sont clairement liés aux images ou au contexte. Ne devine jamais un compte qui n'est pas dans la liste. Liste vide si rien ne colle.
TXT;

$texte = 'Voici les ' . count($images) . " image(s) du carousel, dans l'ordre.";
if ($contexte !== '') $texte .= "\n\nContexte donné par la personne : " . $contexte;
if ($comptes) {
    $texte .= "\n\nComptes souvent tagués (tu peux seulement piocher dedans) :";
    foreach ($comptes as $c) $texte .= "\n- @" . $c['nom'] . ($c['info'] !== '' ? ' : ' . $c['info'] : '');
} else {
    $texte .= "\n\nAucune liste de comptes : laisse mentions vide.";
}

$corps = [
    'model' => $modele,
    'max_tokens' => 4000,
    'system' => $systeme,
    'messages' => [[
        'role' => 'user',
        'content' => array_merge($images, [['type' => 'text', 'text' => $texte]]),
    ]],
    'output_config' => [
        'effort' => 'low',
        'format' => [
            'type' => 'json_schema',
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'description' => ['type' => 'string'],
                    'hashtags' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'mentions' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
                'required' => ['description', 'hashtags', 'mentions'],
                'additionalProperties' => false,
            ],
        ],
    ],
    // si un filtre de sécurité refuse (faux positif), l'API réessaie toute seule sur un modèle de repli
    'fallbacks' => 'default',
];

/* ---------- appel ---------- */
$ch = curl_init($baseUrl . '/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 90,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_HTTPHEADER => [
        'content-type: application/json',
        'x-api-key: ' . $cle,
        'anthropic-version: 2026-10-21',
        'anthropic-beta: server-side-fallback-2026-07-01',
    ],
    CURLOPT_POSTFIELDS => json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);
$rep = curl_exec($ch);
$http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$errCurl = curl_error($ch);

if ($rep === false) erreur(502, "Impossible de joindre Claude ($errCurl).");
$msg = json_decode($rep, true);
if ($http !== 200 || !is_array($msg)) {
    error_log("carousel/legende: HTTP $http " . substr((string)$rep, 0, 500));
    $type = $msg['error']['type'] ?? '';
    $detail = is_array($msg) ? (string)($msg['error']['message'] ?? '') : '';
    if ($http === 401) $texteErr = "La clé API est refusée par Claude (vérifie CLAUDE_API_KEY).";
    elseif ($http === 429) $texteErr = "Claude est saturé ou le quota de la clé est atteint. Réessaie dans un moment.";
    elseif ($http === 400 && $detail !== '') $texteErr = "Claude a refusé la requête : " . $detail;
    else $texteErr = "Claude ne répond pas correctement (HTTP $http)" . ($detail !== '' ? " : $detail" : '.');
    erreur(502, $texteErr);
}
if (($msg['stop_reason'] ?? '') === 'refusal') erreur(422, "Claude n'a pas voulu décrire ces images.");

$json = null;
foreach ($msg['content'] ?? [] as $bloc) {
    if (($bloc['type'] ?? '') === 'text') { $json = json_decode($bloc['text'], true); break; }
}
if (!is_array($json)) erreur(502, "Réponse de Claude illisible" . (($msg['stop_reason'] ?? '') === 'max_tokens' ? ' (trop longue).' : '.'));

/* ---------- nettoyage ---------- */
$tags = [];
foreach ((array)($json['hashtags'] ?? []) as $t) {
    $t = mb_strtolower(preg_replace('/[^\p{L}\p{N}_]/u', '', (string)$t));
    if ($t !== '' && !in_array($t, $tags, true)) $tags[] = $t;
}
$mentions = [];
foreach ((array)($json['mentions'] ?? []) as $m) {
    $k = strtolower(ltrim(trim((string)$m), '@'));
    if (isset($comptes[$k]) && !in_array($comptes[$k]['nom'], $mentions, true)) $mentions[] = $comptes[$k]['nom'];
}

if (trim((string)($json['description'] ?? '')) === '' && !$tags) {
    error_log('carousel/legende: réponse vide ' . substr((string)$rep, 0, 500));
    erreur(502, 'Claude a répondu, mais sans texte. Réessaie.');
}

repondre(200, [
    'description' => trim((string)($json['description'] ?? '')),
    'hashtags' => array_slice($tags, 0, 30),
    'mentions' => $mentions,
    'modele' => $msg['model'] ?? $modele,
]);
