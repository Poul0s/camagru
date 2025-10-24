#!/bin/bash
function generateRandomString {
	str="$(tr -dc 'A-Za-z0-9!"#$%&'\''()*+,-./:;<=>?@[\]^_`{|}~' </dev/urandom | head -c $1)"
	str=${str//\'/\\\'}
	echo $str;
}

echo "
HTTP_PORT='80'
HTTPS_PORT='443'

MARIADB_ROOT_PASSWORD='$(generateRandomString 16)'
MARIADB_USER='server'
MARIADB_PASSWORD='$(generateRandomString 16)'
MARIADB_DATABASE='camagru'
MARIADB_ALLOW_ROOT=0

USER_CONTENT_GROUP='student'
USER_CONTENT_GID='1001'

SERVER_SALT='$(generateRandomString 64)'

USERNAME_MAX_SIZE=32
EMAIL_MAX_SIZE=128
PASSWORD_MIN_SIZE=7
PASSWORD_MAX_SIZE=256
TOTP_RECUP_CODE_SIZE=32
COMMENT_MAX_SIZE=1024

API_PAGES_SIZE=15

FILTERS_NB_MIN_LENGTH=4
FILTERS_NB=$(ls volumes/static/filters | wc -l)

SMTP_HOST=
SMTP_EMAIL=
SMTP_PASSWORD=
" > .env
#TODO SEPARATE VARIABLES IN MULTIPLE ENV: server salt or other credentials can wrong when not used in container
