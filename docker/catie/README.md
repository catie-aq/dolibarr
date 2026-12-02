# Dolibarr CATIE (Gaaspard)

Ce fork porte **nos modifications de Dolibarr** et **l'image Docker** qui les livre. Gaaspard
(dépôt `catie-aq/gaaspard`) l'utilise : `image: ghcr.io/catie-aq/dolibarr:<version>-catie`.

## Branches

| Branche | Contenu |
|---|---|
| `catie/<version>` (ex. `catie/22.0.2`) | le **tag officiel** Dolibarr + nos commits `catie:` + `docker/catie/` |
| `develop`, `19.0`, `20.0.3`, `20.0.3-catie` | historique, ne plus y travailler |

Une branche `catie/<version>` reste **courte et lisible** : `git log <version>..catie/<version>`
liste toutes nos modifications du cœur, une par commit. Ce qui peut passer par un module
(hooks, CSS, menus, triggers, modèles PDF) va dans le module `gaaspard` du dépôt Gaaspard,
pas ici : chaque patch du cœur est un conflit possible à la mise à jour suivante.

## Suivre les versions de Dolibarr (publications seulement)

```bash
git remote add upstream https://github.com/Dolibarr/dolibarr.git
git config remote.upstream.tagOpt --no-tags
# les tags publiés seulement (x.y.z), pas les branches de développement :
git ls-remote --tags upstream | grep -oE 'refs/tags/[0-9]+\.[0-9]+\.[0-9]+$'
git fetch upstream tag 22.0.5
```

## Passer à une nouvelle version

```bash
git switch -c catie/22.0.5 catie/22.0.2
git rebase --onto 22.0.5 22.0.2        # rejoue nos commits sur le nouveau tag
php84 -l …                              # sur les fichiers en conflit
docker/catie/build.sh                   # image locale ghcr.io/catie-aq/dolibarr:22.0.5-catie
```

Puis, dans Gaaspard : changer le tag de l'image dans `docker-compose.yml` et
`docker-compose.test.yml`, tester, déployer. Au démarrage, l'entrypoint lance les migrations
de base (`install/upgrade.php`, `upgrade2.php`, `step5.php`) si la version de l'image dépasse
celle des données (`/var/www/documents/install.version`).

**Une version majeure à la fois.** `upgrade2.php` choisit les migrations de données d'après la
version d'arrivée : de 22 à 24 d'un coup, celles de la 23 seraient sautées (chemins des
congés, jetons d'API, journal inaltérable). L'entrypoint refuse un tel saut : passer par
l'image de la version intermédiaire (22 → 23.0.x → 24.0.x), dans la même fenêtre de
maintenance si l'on veut.

## L'image

`docker/catie/Dockerfile` reprend l'image [upshift/dolibarr](https://github.com/upshift-docker/dolibarr)
(Alpine, Apache, PHP 8.4, même `php.ini`, même entrypoint), avec deux différences :

- le code est celui de cette branche, posé dans `/var/www/html` : **pas de volume pour le
  code**, une nouvelle image remplace tout le code au redémarrage (l'image upshift le copiait
  dans un volume, et seulement à un changement de version) ;
- les modules tiers `sirene` et `advancedictionaries` sont livrés dans `custom/`
  (`docker/catie/modules/`).

Restent montés par Gaaspard : `conf/conf.php`, `/var/www/documents`, et ce qui évolue avec le
Rails (module `gaaspard`, dans `custom/gaaspard`).

`DOLI_ACTIVATE_MODULES="modGaaspard"` (variable d'environnement, ajout CATIE à l'entrypoint) :
au démarrage, active les modules listés **s'ils ne le sont pas encore** — base rechargée d'un
dump, premier déploiement. Un module déjà actif n'est pas touché ; un échec n'empêche pas
Apache de démarrer (message dans les logs).

```bash
docker/catie/build.sh           # construit <version>-catie et <version>-catie-<AAAAMMJJ>-<commit>
docker/catie/build.sh --push    # et publie sur ghcr.io
```

## Sécurité PHP

PHP vient des paquets `php84` d'Alpine : une construction prend toujours les derniers
correctifs (`--pull --no-cache`). La CI (`.github/workflows/catie-image.yml`) reconstruit
l'image **chaque lundi** depuis la branche par défaut du fork (à régler sur la branche
`catie/<version>` déployée) et republie `<version>-catie` ; un `docker compose pull dolibarr`
suivi d'un `up -d` en production suffit à l'appliquer. Les tags datés permettent de revenir
en arrière.

Changer de branche d'Alpine (`ALPINE_VERSION` dans le Dockerfile) quand la sienne n'est plus
maintenue : PHP 8.4 y reste disponible tant que Dolibarr ne le dépasse pas.
