FROM debian:bookworm

RUN DEBIAN_FRONTEND=noninteractive apt update -y && apt full-upgrade -y && apt install -y wget php8.2-cli php8.2-common

COPY sources/ /var/websocket

EXPOSE 8080

CMD ["/usr/bin/php8.2", "/var/websocket/server.php"]