RUN = docker compose run --rm

ifneq ($(OS),Windows_NT)
RUN += --user $(shell id -u):$(shell id -g)
endif

.DEFAULT_GOAL := help
.PHONY: help build install shell run cs cs-fix phpstan test coverage qa

help:
	@echo "build     Build the Docker image"
	@echo "install   Install the dependencies"
	@echo "shell     Open a shell in the container"
	@echo "run       Start a session with the machine"
	@echo "cs        Check the code style"
	@echo "cs-fix    Fix the code style"
	@echo "phpstan   Run the static analysis"
	@echo "test      Run the tests"
	@echo "coverage  Run the tests with a coverage report"
	@echo "qa        Run cs, phpstan and test"

build:
	docker compose build

install:
	$(RUN) app composer install

shell:
	$(RUN) app sh

run:
	$(RUN) app php bin/console vending-machine

cs:
	$(RUN) app vendor/bin/php-cs-fixer check --diff

cs-fix:
	$(RUN) app vendor/bin/php-cs-fixer fix

phpstan:
	$(RUN) app vendor/bin/phpstan analyse --no-progress

test:
	$(RUN) app vendor/bin/phpunit

coverage:
	$(RUN) app vendor/bin/phpunit --coverage-text

qa: cs phpstan test
