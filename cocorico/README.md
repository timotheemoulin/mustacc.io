# Cocorico

Un memory pour les tout-petits (dès 3 ans). Une carte fait le son, l'autre montre l'image, il faut retrouver les paires.

## Comment on joue

- Les cartes avec un haut-parleur font un bruit, les cartes bleues cachent une image. On retourne une de chaque.
- Si ça va ensemble, le son se rejoue et les deux cartes disparaissent. Sinon elles se referment, sans bruit d'erreur ni score.
- Une carte son ne montre jamais l'image, seulement un haut-parleur.
- L'enfant peut taper partout, le jeu suit le mouvement et ne se bloque pas.

## Réglages (pour les parents)

- Paires : 2, 3, 4 ou 6. Par défaut 3.
- Images visibles : seules les cartes son sont cachées. C'est le mode le plus facile pour commencer.

Les réglages sont gardés sur l'appareil. Le jeu s'installe sur l'écran d'accueil et marche hors ligne après la première visite.

## Thèmes

Animaux, véhicules, instruments, à la maison, ou tout mélangé. 8 cartes par thème, 32 en tout.

Pour changer un son ou une image, remplacer `sons/<nom>.mp3` ou `images/<nom>.svg` en gardant le nom, puis augmenter `VERSION` dans `sw.js`. Pour ajouter une carte, déposer les deux fichiers et ajouter une ligne dans `THEMES` (`index.html`) et dans `CARTES` (`sw.js`).

## Crédits

Enregistrements Freesound, repris via [ESC-50](https://github.com/karolpiczak/ESC-50), puis coupés, filtrés et mis au même volume (sifflet ajouté sur le train). CC BY : [Attribution 3.0](https://creativecommons.org/licenses/by/3.0/).

| Carte | Source | Auteur | Licence |
|---|---|---|---|
| chien | [Toupie1.mp3](https://freesound.org/people/Pierre%20Grandjean/sounds/203128/) | Pierre Grandjean | CC0 |
| chat | [cat meow](https://freesound.org/people/tuberatanka/sounds/110011/) | tuberatanka | CC0 |
| vache | [Cow mooing in south of France (Limousin)](https://freesound.org/people/felix.blume/sounds/163727/) | felix.blume | CC0 |
| cochon | [Pig Grunts Snorts Breathing Hackney City Farm.wav](https://freesound.org/people/tompallant/sounds/257858/) | tompallant | CC0 |
| mouton | [110419-000 sheep bleating.wav](https://freesound.org/people/reinsamba/sounds/119161/) | reinsamba | CC BY |
| coq | [Rooster - Crow 2 - 96kHz.wav](https://freesound.org/people/JarredGibb/sounds/233160/) | JarredGibb | CC0 |
| grenouille | [Water frogs.wav](https://freesound.org/people/reinsamba/sounds/17970/) | reinsamba | CC BY |
| oiseau | [Wren and other birds.wav](https://freesound.org/people/inchadney/sounds/54918/) | inchadney | CC BY |
| train | [Steam Train L To R.WAV](https://freesound.org/people/Benboncan/sounds/119125/) | Benboncan | CC BY |
| avion | [Jet Plane 6 (cleanest recording)](https://freesound.org/people/cliftonmcarlson/sounds/251962/) | cliftonmcarlson | CC BY |
| helicoptere | [helicopter.wav](https://freesound.org/people/soundingoffagain/sounds/150979/) | soundingoffagain | CC0 |
| voiture | [horn.wav](https://freesound.org/people/guitarguy1985/sounds/54086/) | guitarguy1985 | CC0 |
| pompiers | [police siren perpignan.wav](https://freesound.org/people/thfc140491/sounds/90014/) | thfc140491 | CC BY |
| moto | [Triumph start and idle.wav](https://freesound.org/people/lonemonk/sounds/107228/) | lonemonk | CC BY |
| bebe | [01 baby crying hard.wav](https://freesound.org/people/PickleJones/sounds/151085/) | PickleJones | CC0 |
| reveil | [old alarm clock ringing](https://freesound.org/people/tuberatanka/sounds/102435/) | tuberatanka | CC0 |
| toilettes | [JM HOME&OFFICE Toilet Flush 01.wav](https://freesound.org/people/Julien%20Matthey/sounds/112356/) | Julien Matthey | CC0 |
| atchoum | [hatsjoe.wav](https://freesound.org/people/WIM/sounds/26143/) | WIM | CC BY |
| porte | [Wood Knocks 2.aif](https://freesound.org/people/RutgerMuller/sounds/103999/) | RutgerMuller | CC0 |
| ronflement | [snore.flac](https://freesound.org/people/Erdie/sounds/47923/) | Erdie | CC BY |
| orage | [Thunder.wav](https://freesound.org/people/chrscrwfrd18/sounds/156993/) | chrscrwfrd18 | CC0 |
| cloche | [church bell.mp3](https://freesound.org/people/3bagbrew/sounds/59565/) | 3bagbrew | CC BY |

Les instruments jouent de petites mélodies avec la banque de sons FluidR3 GM (CC BY 3.0), via [midi-js-soundfonts](https://github.com/gleitz/midi-js-soundfonts). La sonnette du vélo et la corne du bateau sont synthétisées.

Images : [Noto Emoji](https://github.com/googlefonts/noto-emoji) de Google (Apache 2.0). Police : [Grandstander](https://github.com/Etcetera-Type-Co/Grandstander) (SIL OFL 1.1).
