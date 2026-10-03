.PHONY: help test migrate seed dev check build theme-compile builder-export

help:
	@echo "Available commands:"
	@echo "  make test           - Run full PHP unit test suite"
	@echo "  make migrate        - Run database migrations"
	@echo "  make seed           - Run database seeder"
	@echo "  make dev            - Start local development server"
	@echo "  make check          - Run linting and static checks"
	@echo "  make theme-compile  - Compile active theme production CSS"

test:
	php -d zend.assertions=1 vendor/bin/phpunit

migrate:
	php bin/console db:migrate

seed:
	php bin/console db:seed

dev:
	php -S 0.0.0.0:8000 -t public/

check: test phpstan test-js

phpstan:
	vendor/bin/phpstan analyse --memory-limit=1G --no-progress

test-js:
	npm run test:unit

theme-compile:
	php bin/console theme:compile
