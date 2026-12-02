#!/bin/bash
# Construit l'image Dolibarr CATIE depuis la racine du dépôt.
#   docker/catie/build.sh [--push]
# Tags : <version>-catie (celui des docker-compose) et <version>-catie-<AAAAMMJJ>-<commit>
# (pour revenir en arrière). --pull --no-cache : Alpine et PHP pris à jour à chaque fois.
set -euo pipefail
cd "$(dirname "$0")/../.."
IMAGE=${IMAGE:-ghcr.io/catie-aq/dolibarr}
VERSION=$(grep -oP "define\('DOL_VERSION', '\K[^']+" htdocs/filefunc.inc.php)
BUILD="$(date -u +%Y%m%d)-$(git rev-parse --short HEAD)"
docker build --pull --no-cache -f docker/catie/Dockerfile \
	--build-arg DOLI_VERSION="$VERSION" --build-arg CATIE_BUILD="$BUILD" \
	-t "$IMAGE:$VERSION-catie" -t "$IMAGE:$VERSION-catie-$BUILD" .
echo "Construit : $IMAGE:$VERSION-catie et $IMAGE:$VERSION-catie-$BUILD"
if [ "${1:-}" = "--push" ]; then
	docker push "$IMAGE:$VERSION-catie"
	docker push "$IMAGE:$VERSION-catie-$BUILD"
fi
