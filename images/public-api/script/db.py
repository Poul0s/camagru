import sys
import mariadb
import os

db_exception = mariadb.Error

try:
	conn = mariadb.connect(
		host='mariadb',
		user=os.getenv('MARIADB_USER'),
		password=os.getenv('MARIADB_PASSWORD'),
		database=os.getenv('MARIADB_DATABASE')
	)
	conn.auto_reconnect = True
except mariadb.Error as e:
	print(e, file=sys.stderr)
	sys.exit(1)
