FROM mariadb:latest

RUN apt update && apt install -y gettext

COPY init_env.sh /docker-entrypoint-initdb.d/a_init_env.sh
RUN chmod +x /docker-entrypoint-initdb.d/a_init_env.sh

COPY camagru_db.sql /docker-entrypoint-initdb.d/camagru_db.sql
RUN chmod 666 /docker-entrypoint-initdb.d/camagru_db.sql