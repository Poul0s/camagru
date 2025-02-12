#!/bin/bash

while ! mysql -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -h mariadb -e "SELECT 1;" &>/dev/null; do
	echo "waiting for mariadb"
	sleep 1
done

$@