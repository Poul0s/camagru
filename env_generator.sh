#!/bin/bash
function generateRandomString {
	str="$(tr -dc 'A-Za-z0-9!"#$%&'\''()*+,-./:;<=>?@[\]^_`{|}~' </dev/urandom | head -c $1)"
	str=${str//\'/\\\'}
	echo $str;
}

echo "SITE_ADDRESS='psalame.42.fr'
MARIADB_ROOT_PASSWORD='$(generateRandomString 16)'
MARIADB_USER='server'
MARIADB_PASSWORD='$(generateRandomString 16)'
MARIADB_DATABASE='camagru'
MARIADB_ALLOW_ROOT=0

SERVER_SALT='$(generateRandomString 64)'

USERNAME_MAX_SIZE=32
EMAIL_MAX_SIZE=128
PASSWORD_MIN_SIZE=7
COMMENT_MAX_SIZE=1024

API_PAGES_SIZE=100

FILTERS_NB_MIN_LENGTH=4
FILTERS_NB=

SMTP_HOST=
SMTP_EMAIL=
SMTP_PASSWORD=
" > .env

#TODO SEPARATE VARIABLES IN MULTIPLE ENV: server salt or other credentials can wrong when not used in container
