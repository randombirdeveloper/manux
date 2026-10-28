.PHONY: help test migrate seed dev check build theme-compile builder-export cs cs-check phpstan test-js strip-comments-check sql-audit inline-assets-check unlocalized-text-check localize-urls-check migration-audit quality-report package

help:
	@echo "Available commands:"
	@echo "  make test           - Run full PHP unit test suite"
	@echo "  make migrate        - Run database migrations"
	@echo "  make seed           - Run database seeder"
	@echo "  make dev            - Start local development server"
	@echo "  make package        - Build standalone shared hosting zip archive"
	@echo "  make check          - Run linting and static checks"
	@echo "  make cs             - Fix PHP code style with php-cs-fixer"
	@echo "  make cs-check       - Check PHP code style with php-cs-fixer"
	@echo "  make theme-compile  - Compile active theme production CSS"
	@echo "  make quality-report - Run unified quality checks and generate report"

test:
	php -d zend.assertions=1 vendor/bin/phpunit

migrate:
	php bin/console db:migrate

seed:
	php bin/console db:seed

dev:
	php -S 0.0.0.0:8000 -t public/

check: test phpstan test-js cs-check strip-comments-check sql-audit inline-assets-check unlocalized-text-check localize-urls-check migration-audit

phpstan:
	vendor/bin/phpstan analyse --memory-limit=1G --no-progress

test-js:
	npm run test:unit

cs:
	vendor/bin/php-cs-fixer fix

cs-check:
	vendor/bin/php-cs-fixer check

strip-comments-check:
	php bin/strip-comments.php --check

sql-audit:
	php bin/sql-audit.php --check

migration-audit:
	php bin/audit-migration-prefixes.php

quality-report:
	php bin/quality-report.php

inline-assets-check:
	php bin/audit-inline-assets.php --check

unlocalized-text-check:
	php bin/audit-unlocalized-text.php --strict

localize-urls-check:
	php bin/localize-urls.php --app-only --web-only

theme-compile:
	php bin/console theme:compile

package:
	php -d extension=iconv -d extension=intl scripts/build-release.php --shared-hosting

