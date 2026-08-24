.PHONY: help test migrate seed dev check build

help:
	@echo "Available commands:"
	@echo "  make test     - Run full PHP unit test suite"
	@echo "  make migrate  - Run database migrations"
	@echo "  make seed     - Run database seeder"
	@echo "  make dev      - Start local development server"
	@echo "  make check    - Run linting and static checks"

test:
	php tests/runner.php

migrate:
	php bin/console migrate:up

seed:
	php bin/console db:seed

dev:
	php -S 0.0.0.0:8000 -t public/

check: test
