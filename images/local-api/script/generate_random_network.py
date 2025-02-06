#!/bin/python3
import os
import db
import sys
import random


if len(sys.argv) == 1 or not sys.argv[1].isdigit():
	print("missing or invalid arg 1 (nb of user)")
	sys.exit(1)

nb_users = int(sys.argv[1])

words = ['sink','fan','owe','pick','path','soar','fund','quit','year','beat','node','site','jet','bean','risk','mist','dash','tire','swim','hear','fine','kill','snap','lily','hero','roll','beef','meet','can','my','sour','skin','easy','pit','cook','halt','door','slow','draw','mill','cell','mold','lake','beam','head','fire','buy','lung','want','try']

users = []


def generate_username():
	username = "dummy"
	for _ in range(2):
		username += random.choice(words).capitalize()
	username += str(random.randint(1000, 9999))
	return username

for _ in range(nb_users):
	username = None
	while username is None or username in users:
		username = generate_username()
	print("Generated ", username)
	users.append(username)

cursor = db.conn.cursor()
cursor.executemany("INSERT INTO users (username, email, password) VALUES (%s, %s, SHA2(%s, 512));", [(user, user + '@camagru.wxyz', os.getenv('SERVER_SALT') + "Testing123!") for user in users])

cursor.execute("SELECT id, username FROM users WHERE username IN (%s);" % ','.join(['%s'] * len(users)), users)
users = cursor.fetchall()

query = "INSERT INTO relationship (userId, targetId, state) VALUES (%s, %s, 0);"
queryList = []

for user in users:
	nb_follower = random.randint(0, len(users) - 1)
	followers = []
	for _ in range(nb_follower):
		follower = None
		while follower is None or follower in followers or follower == user:
			follower = random.choice(users)
		followers.append(follower)
		queryList.append((follower[0], user[0]))
		print(follower[1], "is now following", user[1])

# SELECT users.*, (SELECT COUNT(1) FROM relationship WHERE targetId = users.id) AS nb_followers FROM users ORDER BY nb_followers DESC; 

cursor.executemany(query, queryList)

cursor.close()
db.conn.commit()
db.conn.close()