# Developer shortcuts for Linux, macOS and CI.
# On Windows, run the commands from the README's "Daily commands" table directly.

COMPOSE ?= docker compose

.DEFAULT_GOAL := help

.PHONY: help setup up down logs ps shell migrate test test-backend test-frontend test-agent lint

help: ## List the available targets
	@awk 'BEGIN { FS = ":.*## " } /^[a-z-]+:.*## / { printf "  %-14s %s\n", $$1, $$2 }' $(MAKEFILE_LIST)

setup: ## Create .env with generated secrets, then build and start the stack
	bash scripts/setup.sh
	$(COMPOSE) up -d --build

up: ## Start the stack
	$(COMPOSE) up -d

down: ## Stop the stack (data volumes are kept)
	$(COMPOSE) down

logs: ## Follow the logs of all services
	$(COMPOSE) logs -f

ps: ## Show service status
	$(COMPOSE) ps

shell: ## Open a shell in the backend container
	$(COMPOSE) exec backend sh

migrate: ## Run database migrations
	$(COMPOSE) exec backend php artisan migrate

test: test-backend test-frontend test-agent ## Run every test suite

test-backend: ## Run the backend test suites
	$(COMPOSE) exec backend php artisan test

test-frontend: ## Run the frontend unit tests
	$(COMPOSE) exec frontend npm run test:unit -- --run

test-agent: ## Run the scanner agent tests (requires Go)
	cd services/scanner-agent && go test ./...

lint: ## Run code style checks, linters and type checks
	$(COMPOSE) exec backend ./vendor/bin/pint --test
	$(COMPOSE) exec frontend npm run lint
	$(COMPOSE) exec frontend npm run format:check
	$(COMPOSE) exec frontend npm run type-check
	cd services/scanner-agent && go vet ./...
