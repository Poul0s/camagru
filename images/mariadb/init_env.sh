PARSED_DB="$(envsubst < /docker-entrypoint-initdb.d/camagru_db.sql)"

echo "$PARSED_DB" > /docker-entrypoint-initdb.d/camagru_db.sql

cat /docker-entrypoint-initdb.d/camagru_db.sql