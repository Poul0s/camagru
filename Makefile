include .env

all: build up logs

build:
	docker compose build --parallel

up:
	mkdir -p ./volumes/mariadb
	mkdir -p ./volumes/user_content/posts_picture
	mkdir -p ./volumes/user_content/profile_picture
	chgrp ${USER_CONTENT_GROUP} ./volumes/user_content/posts_picture
	chmod g+w volumes/user_content/posts_picture
	chgrp ${USER_CONTENT_GROUP} ./volumes/user_content/profile_picture
	chmod g+w volumes/user_content/profile_picture
	docker compose up -d

down:
	docker compose down

logs:
	docker compose logs -f

shell-nginx:
	docker exec -it nginx bash

shell-php:
	docker exec -it php-server bash

shell-mariadb:
	docker exec -it mariadb bash

shell-api:
	docker exec -it api bash

shell-ws:
	docker exec -it websocket bash

clean:
	-docker stop $(shell docker ps -qa);
	-docker rm $(shell docker ps -qa);
	-docker rmi -f $(shell docker images -qa);
	-docker volume rm $(shell docker volume ls -q);
	-docker network rm $(shell docker network ls -q) 2>/dev/null

fclean: clean
	@echo -n "Are you sure to delete all data including db? (sudo may be required) [y/N] " && read ans && [ $${ans:-N} = y ]
	rm -rf volumes/mariadb || sudo rm -rf volumes/mariadb
	rm -rf volumes/user_content || sudo rm -rf volumes/user_content

.PHONY: all build up down logs clean shell-nginx
