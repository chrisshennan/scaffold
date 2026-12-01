DOCKER_COMPOSE_COMMAND=docker compose run --rm php

APP_NAME := $(notdir $(CURDIR))
HTTP_PORT := $(shell grep '^HTTP_PORT=' .env | cut -d '=' -f2)

# Optional local overrides and personal targets. Not committed (gitignored) and ignored if missing.
-include Makefile.local

.PHONY: help
help: ## Show this help message
	@awk -F ':.*## ' '/^##@/ {printf "\n\033[1m%s\033[0m\n", substr($$0, 5); next} /^[a-zA-Z_-]+:.*## / {printf "  \033[36m%-26s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

##@ Setup

.PHONY: initialize
#initialize: first-run git-initialize composer-install tailwind-build start reset-dev-database reset-test-database initialize-complete
initialize: first-run composer-install tailwind-build start reset-dev-database reset-test-database initialize-complete ## Set up a new project: sync files, install dependencies, build assets, start containers and reset the databases

.PHONY: first-run
first-run:
	bash ./bundles/Scaffold/CoreBundle/manifest/first-run.sh

.PHONY: git-initialize
git-initialize:
	@echo -n "What is your git repository origin for this new project?: "; \
	read REPO; \
	git remote remove origin; \
	git remote add origin $$REPO;
	sed -i "s/APP_NAME=.*/APP_NAME=$(APP_NAME)/g" .env;

.PHONY: initialize-complete
initialize-complete:
	@echo ""
	@echo "##############################"
	@echo "# SCAFFOLD SETUP COMPLETE 🎉 #"
	@echo "##############################"
	@echo ""
	@echo "Your scaffold setup in now complete. You can access your site via http://scaffold.localhost:$(HTTP_PORT)\n"
	@echo "When you are ready, you can push your code to your repository via\n"
	@echo "git push origin main\n"
	@echo "To hints, tips, updates & developments, sign up to my newsletter via https://chrisshennan.com/newsletter\n"
	@echo "Happy building!"
	@echo "Chris Shennan (https://chrisshennan.com)\n"

##@ Docker

.PHONY: start
start: ## Start the Docker containers
	docker compose up -d

.PHONY: start-rebuild
start-rebuild: ## Rebuild the images and recreate the containers
	docker compose up -d --build --force-recreate

.PHONY: stop
stop: ## Stop the Docker containers
	docker compose down

##@ Dependencies

.PHONY: composer-install
composer-install: ## Install the vendor packages
	$(DOCKER_COMPOSE_COMMAND) bash -c "composer install"

.PHONY: composer-update
composer-update: ## Update the vendor packages
	$(DOCKER_COMPOSE_COMMAND) bash -c "composer update"

.PHONY: cache-clear
cache-clear: ## Clear the Symfony cache
	$(DOCKER_COMPOSE_COMMAND) bash -c "./bin/console cache:clear"

##@ Quality

.PHONY: tests
tests: ## Run the PHPUnit test suite
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=test ./bin/console cache:warmup"
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=test ./vendor/bin/phpunit"

.PHONY: validate
validate: ## Check the Doctrine entities match the database schema
	$(DOCKER_COMPOSE_COMMAND) bash -c "./bin/console doctrine:schema:validate"

.PHONY: php-cs-fixer-dry-run
php-cs-fixer-dry-run: ## Show code style problems without changing any files
	$(DOCKER_COMPOSE_COMMAND) bash -c "./vendor/bin/php-cs-fixer fix --dry-run -v"

.PHONY: php-cs-fixer-apply
php-cs-fixer-apply: ## Fix code style problems
	$(DOCKER_COMPOSE_COMMAND) bash -c "./vendor/bin/php-cs-fixer fix"

.PHONY: phpstan
phpstan: ## Run static analysis
	$(DOCKER_COMPOSE_COMMAND) bash -c "./vendor/bin/phpstan --memory-limit=1G"

.PHONY: phpstan-generate-baseline
phpstan-generate-baseline: ## Regenerate the PHPStan baseline (do not use it to hide new problems)
	$(DOCKER_COMPOSE_COMMAND) bash -c "./vendor/bin/phpstan --memory-limit=1G --generate-baseline"

.PHONY: rector-dry-run
rector-dry-run: ## Show Rector refactorings without applying them
	$(DOCKER_COMPOSE_COMMAND) bash -c "./vendor/bin/rector -n"

.PHONY: rector-apply
rector-apply: ## Apply Rector refactorings
	$(DOCKER_COMPOSE_COMMAND) bash -c "./vendor/bin/rector"

##@ Assets

.PHONY: tailwind-build
tailwind-build: ## Build the Tailwind CSS assets
	$(DOCKER_COMPOSE_COMMAND) bash -c "./bin/console tailwind:build"

.PHONY: tailwind-watch
tailwind-watch: ## Rebuild the Tailwind CSS assets whenever the templates change
	$(DOCKER_COMPOSE_COMMAND) bash -c "./bin/console tailwind:build --watch"

##@ Database

.PHONY: reset-dev-database
reset-dev-database: ## Drop, create, migrate and load fixtures into the development database
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=dev ./bin/console doctrine:database:drop --if-exists --force"
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=dev ./bin/console doctrine:database:create"
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=dev ./bin/console doctrine:migrations:migrate --no-interaction"
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=dev ./bin/console doctrine:fixtures:load --no-interaction"

.PHONY: reset-test-database
reset-test-database: ## Drop, create and migrate the test database
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=test ./bin/console doctrine:database:drop --if-exists --force"
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=test ./bin/console doctrine:database:create"
	$(DOCKER_COMPOSE_COMMAND) bash -c "APP_ENV=test ./bin/console doctrine:migrations:migrate --no-interaction"
