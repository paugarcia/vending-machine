RUN = docker compose run --rm

ifneq ($(OS),Windows_NT)
RUN += --user $(shell id -u):$(shell id -g)
endif

.DEFAULT_GOAL := help
.PHONY: help build install shell

help:
	@echo "build     Build the Docker image"
	@echo "install   Install the dependencies"
	@echo "shell     Open a shell in the container"

build:
	docker compose build

install:
	$(RUN) app composer install

shell:
	$(RUN) app sh
