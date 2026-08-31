#!/usr/bin/env bash
set -euo pipefail
docker exec -i forum_app php bin/console db:migrate
docker exec -i forum_app php bin/console db:seed
docker exec -i forum_app php bin/console db:schema-inspect
