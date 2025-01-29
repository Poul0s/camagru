#!/bin/bash

while ! mysql -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -h mariadb -e "SELECT 1;" &>/dev/null; do
	echo "waiting for mariadb"
	sleep 1
done

mysql -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -h mariadb -e "
USE $MARIADB_DATABASE;
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR($USERNAME_MAX_SIZE) NOT NULL UNIQUE KEY,
  email VARCHAR($EMAIL_MAX_SIZE) NOT NULL UNIQUE KEY,
  password TEXT(512) NOT NULL
);
"

$@