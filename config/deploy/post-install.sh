#!/bin/bash
set -e

echo "Pulling latest images..."
docker compose pull

echo "Stopping existing containers..."
docker compose down

echo "Starting new containers..."
docker compose up -d

echo "Waiting for php container to be ready..."
sleep 5

echo "Running post-install tasks inside container..."
docker compose exec -T php bash -s << 'EOF'
./bin/console cache:clear
./bin/console doctrine:migrations:migrate --no-interaction
HTTPDUSER=$(ps axo user,comm | grep -E '[a]pache|[h]ttpd|[_]www|[w]ww-data|[n]ginx' | grep -v root | head -1 | cut -d\  -f1)
setfacl -R -m u:"$HTTPDUSER":rwX -m u:$(whoami):rwX var/cache var/log public/uploads/ storage/
setfacl -dR -m u:"$HTTPDUSER":rwX -m u:$(whoami):rwX var/cache var/log public/uploads/ storage/
EOF

echo "Pruning old images for this project..."
docker image prune -af --filter "label=project=$(basename $PWD)"

echo "Deployment complete."
