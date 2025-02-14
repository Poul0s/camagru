import json
import os
import sys
from flask import Flask, request
import db

app = Flask(__name__)

pages_size = int(os.getenv('API_PAGES_SIZE', 10))

def token_required(func):
	def wrapper(*args, **kwargs):
		if 'PHPSESSID' in request.cookies:
			session_id = request.cookies['PHPSESSID']
			db.conn.commit()
			cursor = db.conn.cursor()
			cursor.execute("SELECT userId FROM sessions WHERE sessionId = %s;", (session_id,))
			user = cursor.fetchone()
			cursor.close()
			if user:
				return func(user[0], *args, **kwargs)
		return json.dumps({"message": "Unauthorized"}), 401
	wrapper.__name__ = func.__name__
	return wrapper

@app.route('/api/users/<username>')
@token_required
def getUserGlobalInformation(authId, username):
	cursor = db.conn.cursor()
	cursor.execute("""SELECT id, username, 
				(SELECT COUNT(1) FROM relationship WHERE targetId = users.id) AS nb_followers, 
				(SELECT COUNT(1) FROM relationship WHERE userId = users.id) AS nb_following,
				EXISTS(SELECT 1 FROM relationship WHERE userId = %s AND targetId = users.id AND state = 0) AS following,
				(SELECT COUNT(1) FROM post WHERE authorId = users.id) AS nb_post 
				FROM users WHERE username = %s;""", (authId, username))
	user = cursor.fetchone()
	cursor.close()
	if user:
		return json.dumps({"userId": user[0], "username": user[1], "nb_followers": user[2], "nb_following": user[3], "following": user[4], "nb_post": user[5]})
	else:
		return json.dumps({"message": "User not found", "success": False}), 404
	
@app.route('/api/users/<int:user_id>/follow')
@token_required
def followUser(authId, user_id):
	if (authId == user_id):
		return json.dumps({'message': 'Cannot follow yourself.', 'success': False}), 403
	cursor = db.conn.cursor()
	cursor.execute("SELECT 1 FROM relationship WHERE userId = %s AND targetId = %s AND state = 1;", (user_id, authId))
	blocked = cursor.fetchone()
	if blocked:
		return 'Cannot follow this user.', 403
	cursor.execute("SELECT id, state FROM relationship WHERE userId = %s AND targetId = %s;", (authId, user_id))
	relation = cursor.fetchone()
	success = True
	if not relation:
		cursor.execute("INSERT INTO relationship (userId, targetId, state) VALUES (%s, %s, 0);", (authId, user_id))
		db.conn.commit()
		success = cursor.rowcount > 0
	elif relation[1] != 0:
		cursor.execute("UPDATE relationship SET state = 0 WHERE id = %s;", (relation[0],))
		db.conn.commit()
		success = cursor.rowcount > 0
	cursor.close()
	return json.dumps({'success': success})

# can be used to unblock
@app.route('/api/users/<int:user_id>/unfollow')
@token_required
def unfollowUser(authId, user_id):
	if (authId == user_id):
		return json.dumps({'message': 'Cannot unfollow yourself.', 'success': False}), 403
	cursor = db.conn.cursor()
	cursor.execute("DELETE FROM relationship WHERE userId = %s AND targetId = %s;", (authId, user_id))
	db.conn.commit()
	cursor.close()
	return json.dumps({'success': True})

@app.route('/api/users/<int:user_id>/block')
@token_required
def blockUser(authId, user_id):
	if (authId == user_id):
		return json.dumps({'message': 'Cannot block yourself.', 'success': False}), 403
	return 'TODO', 500

@app.route('/api/users/<int:user_id>/followers/<int:page>')
@token_required
def getFollowers(authId, user_id, page):
	cursor = db.conn.cursor()
	cursor.execute("""SELECT users.id, users.username
				FROM relationship
				JOIN users ON users.id = relationship.userId
				WHERE relationship.targetId = %s AND relationship.state = 0
				ORDER BY id DESC
				LIMIT %s OFFSET %s;""", (user_id, pages_size, pages_size * page))
	result = cursor.fetchall()
	cursor.close()
	return json.dumps({'followers': [{'id': follower[0], 'username': follower[1]} for follower in result]})

@app.route('/api/users/<int:user_id>/following/<int:page>')
@token_required
def getFollowing(authId, user_id, page):
	cursor = db.conn.cursor()
	cursor.execute("""SELECT users.id, users.username
				FROM relationship
				JOIN users ON users.id = relationship.targetId
				WHERE relationship.userId = %s AND relationship.state = 0
				ORDER BY id DESC
				LIMIT %s OFFSET %s;""", (user_id, pages_size, pages_size * page))
	result = cursor.fetchall()
	cursor.close()
	return json.dumps({'following': [{'id': following[0], 'username': following[1]} for following in result]})

@app.route('/api/getFollowSuggestions')
@token_required
def getFollowSuggestions(authId):
	cursor = db.conn.cursor()
	cursor.execute("""SELECT username,
				users.id,
				COUNT(r1.targetId) AS nb_followed_by_following
				FROM users
					JOIN relationship r1 ON r1.targetId = users.id
					JOIN relationship r2 ON r2.targetId = r1.userId
				WHERE r2.userId = %s
				AND r2.state = 0
				AND r1.state = 0
				AND users.id NOT IN (SELECT targetId FROM relationship WHERE userId = %s)
				AND users.id != %s
				GROUP BY username
				HAVING nb_followed_by_following > 0
				ORDER BY nb_followed_by_following DESC;""", (authId, authId, authId))
	result = cursor.fetchall()
	if len(result) == 0:
		cursor.execute("""
			SELECT username, id
			FROM users
			WHERE id NOT IN (SELECT targetId FROM relationship WHERE userId = %s)
				AND id != %s
			ORDER BY (SELECT COUNT(*) FROM relationship WHERE targetId = users.id AND state = 0) DESC
			LIMIT 10;""", (authId,authId))
		result = cursor.fetchall()
	cursor.close()
	return json.dumps({'suggestions': [{'username': sugg[0], 'id': sugg[1]} for sugg in result]})

@app.route('/api/search/<string:username>/<int:page>')
@token_required
def searchUser(authId, username, page):
	cursor = db.conn.cursor()
	cursor.execute(""" SELECT username,
				id,
				LEVENSHTEIN(%s, username) AS search_dist,
				EXISTS(SELECT 1 FROM relationship WHERE userId = %s AND targetId = users.id AND state = 0) AS following
				FROM users
				WHERE LEVENSHTEIN(%s, username) <= 0.7 * CHAR_LENGTH(username)
				ORDER BY following DESC, search_dist ASC
				LIMIT %s OFFSET %s;
		""", (username, authId, username, pages_size, pages_size * page))
	# todo order also by already following and common follow
	result = cursor.fetchall()
	cursor.close()
	return json.dumps([{'username': user[0], 'id': user[1], 'following': user[3]} for user in result])

if __name__ == "__main__":
	app.run(host='0.0.0.0', port=8080, debug=False)