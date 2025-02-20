FROM debian:bookworm

RUN apt update -y && apt full-upgrade -y && apt install mariadb-client python3 python3-flask wget libmariadb-dev gcc python3-dev -y
COPY script/ /srv/

RUN wget https://bootstrap.pypa.io/get-pip.py
RUN python3 get-pip.py --b

RUN pip3 install mariadb --b
RUN pip3 install gunicorn --b

RUN chmod -R 755 /srv/

EXPOSE 8080

WORKDIR /srv/

ENTRYPOINT ["/srv/init.sh"]

# CMD ["python3", "main.py"]

CMD ["gunicorn", "--bind", "0.0.0.0:8080", "main:app"]