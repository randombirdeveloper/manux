.PHONY: up down restart logs ps shell test migrate seed lint

up:
	docker-compose up -d

down:
	docker-compose down

restart: down up

logs:
	docker-compose logs -f

ps:
	docker-compose ps

shell:
	docker-compose exec app bash

test:
	docker-compose exec app vendor/bin/phpunit

migrate:
	docker-compose exec app bin/console migrate

seed:
	docker-compose exec app bin/console db:seed

lint:
	docker-compose exec app vendor/bin/phpstan analyse
