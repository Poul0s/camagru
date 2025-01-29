FROM debian:bookworm

RUN apt update -y && apt full-upgrade -y && apt install mariadb-client python3 -y
COPY script/ /srv/

RUN chmod -R 755 /srv/

EXPOSE 8080

WORKDIR /srv/

ENTRYPOINT ["/srv/init.sh"]

CMD ["python3", "-u", "main.py"]