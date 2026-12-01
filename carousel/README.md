# Carousel

Un petit outil pour préparer un carousel Instagram sans passer par une appli. On dépose ses photos, on cadre, on récupère des JPEG prêts à poster.

Tout tourne dans le navigateur. Les photos ne sont envoyées nulle part.

## Ce que ça fait

- Formats : 4:5 (1080 × 1350), 3:4 (1080 × 1440), 1:1 (1080 × 1080) et paysage 1.91:1 (1080 × 566).
- Une photo peut couvrir plusieurs slides. Une photo large est découpée en slides contiguës, ce qui donne l'effet panorama qui défile sans couture quand on swipe. L'outil propose un nombre de slides selon le ratio de la photo.
- Cadrage à la souris ou au doigt : glisser pour déplacer, molette ou pincement pour zoomer, flèches du clavier pour ajuster finement, double-clic pour recentrer.
- Dézoomer sous « Remplir » ajoute un fond de couleur (blanc par défaut), pratique pour garder une photo entière.
- Ordre des photos modifiable, aperçu de toutes les slides dans l'ordre du carousel, alerte au-delà de 20 slides.
- Export en `.zip` (`carousel-01.jpg`, `carousel-02.jpg`…, JPEG qualité 92). Sur mobile, un bouton « Partager » envoie directement les images à Instagram ou à la galerie.

## Technique

Un seul `index.html`, aucune dépendance (le zip est écrit à la main, sans compression puisque les JPEG le sont déjà). Les polices viennent de Google Fonts.
