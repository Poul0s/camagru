
all: build up logs

build:
	docker compose build --parallel

up:
	mkdir -p ./volumes/mariadb
	docker compose up -d

down:
	docker compose down

logs:
	docker compose logs -f

shell-nginx:
	docker exec -it nginx bash

shell-php:
	docker exec -it php-server bash

shell-api:
	docker exec -it api bash

clean:
	-docker stop $(shell docker ps -qa);
	-docker rm $(shell docker ps -qa);
	-docker rmi -f $(shell docker images -qa);
	-docker volume rm $(shell docker volume ls -q);
	-docker network rm $(shell docker network ls -q) 2>/dev/null

.PHONY: all build up down logs clean shell-nginx
