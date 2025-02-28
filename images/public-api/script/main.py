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
	# moved to php api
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
	# moved to php api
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
	# moved to php api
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
	# deleted
	if (authId == user_id):
		return json.dumps({'message': 'Cannot block yourself.', 'success': False}), 403
	return 'TODO', 500

@app.route('/api/users/<int:user_id>/followers/<int:page>')
@token_required
def getFollowers(authId, user_id, page):
	# moved to php api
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
	# moved to php api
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


# messages

@app.route('/api/messages/get_conversations/<int:page>')
@token_required
def getConversations(authId, page):
	result = []
	cursor = db.conn.cursor()
	cursor.execute("""SELECT conversation.id
				FROM conversation
				JOIN conversation_member member
				ON member.convId = conversation.id
				LEFT JOIN conversation_message msg
				ON msg.convId = conversation.id
				WHERE member.userId = %s
				GROUP BY conversation.id
				ORDER BY MAX(msg.id) DESC, conversation.id DESC
				LIMIT %s OFFSET %s;
		""", (authId, pages_size, pages_size * page))
	conversations = cursor.fetchall()
	if len(conversations) > 0:
		convIds = [str(conv[0]) for conv in conversations]
		convIdsStr = ','.join(convIds)
		cursor.execute(f"""SELECT member.convId,
				 member.userId,
				 users.username,
				 member.lastMsgRead
				 FROM conversation_member member
				 JOIN users
				 ON users.id = member.userId
				 WHERE convId IN ({convIdsStr})
				 ORDER BY FIELD(member.convId, {convIdsStr});
			""")
		conversationsMembers = cursor.fetchall()
		current_conv_data = None
		for member in conversationsMembers:
			if current_conv_data is not None and current_conv_data['convId'] != member[0]:
				result.append(current_conv_data)
				current_conv_data = None
			if current_conv_data == None:
				current_conv_data = {
					'convId': member[0],
					'members': []
				}
			current_conv_data['members'].append({'userId': member[1], 'username': member[2], 'lastMsgRead': member[3]})
		if current_conv_data is not None:
			result.append(current_conv_data)
	cursor.close()
	return json.dumps(result)

@app.route('/api/messages/get_notifs')
@token_required
def getNotifs(authId):
	return "TODO", 404

@app.route('/api/messages/conversation/<int:convNb>/messages/<int:page>')
@token_required
def getMessages(authId, convNb, page):
	cursor = db.conn.cursor()
	cursor.execute("""SELECT msg.id,
				msg.authorId,
				msg.content
				FROM conversation_message msg
				JOIN conversation_member member
				ON member.convId = msg.convId
				WHERE msg.convId = %s
				AND member.userId = msg.authorId
				GROUP BY msg.id
				ORDER BY msg.id DESC
				LIMIT %s OFFSET %s;
				""", (convNb, pages_size, page * pages_size))
	result = cursor.fetchall()
	cursor.close()
	# todo set last msg read
	return json.dumps([{
		'id': msg[0],
		'authorId': msg[1],
		'content': msg[2]
	} for msg in result])

def GetConvByUser(authId, targetId):
	cursor = db.conn.cursor()
	cursor.execute("""SELECT conv.id,
				auth.userId,
				auth.lastMsgRead,
				target.userId,
				target.lastMsgRead
				FROM conversation conv
				JOIN conversation_member auth
				ON auth.convId = conv.id
				JOIN conversation_member target
				ON target.convId = conv.id
				AND target.userId != auth.userId
				WHERE auth.userId = %s
				AND target.userId = %s
				""", (authId, targetId))
	result = cursor.fetchone()
	cursor.close()
	return result

@app.route('/api/messages/get_conv_by_user/<int:userId>')
@token_required
def getConvByUser(authId, userId):
	result = GetConvByUser(authId, userId)
	
	ret = None
	if result:
		ret = {
			'convId': result[0],
			'members': [
				{'userId': result[1], 'lastMsgRead': result[2]},
				{'userId': result[3], 'lastMsgRead': result[4]},
			]
		}
	else:
		ret = {'convId': None}
	return json.dumps(ret)

@app.route('/api/messages/create_conversation/<int:userId>')
@token_required
def createConversation(authId, userId):
	if authId == userId:
		return json.dumps({'message': 'Cannot start a conversation with yourself'}), 401
	cursor = db.conn.cursor()
	cursor.execute("SELECT 1 FROM users WHERE id = %s;", (userId,))
	exist = cursor.fetchone()
	if exist:
		conv = GetConvByUser(authId, userId)
		if conv:
			cursor.close()
			return json.dumps({'id': conv[0]})
		else:
			cursor.execute("INSERT INTO conversation () VALUES ();")
			db.conn.commit()
			conv_id = cursor.lastrowid
			if not conv_id:
				cursor.close()
				return json.dumps({'message': "Failed to create new conversation"}), 500
			cursor.execute("INSERT INTO conversation_member (convId, userId) VALUES (%s, %s), (%s, %s);", (conv_id, authId, conv_id, userId))
			db.conn.commit()
			cursor.close()
			return json.dumps({'id': conv_id})
	else:
		cursor.close()
		return json.dumps({'message':"User doesnt exist"}), 404

@app.route('/api/messages/conversation/<int:convNb>/post_message', methods=['POST'])
@token_required
def send_message(authId, convNb):
	content = request.json['content']
	if content == "":
		return json.dumps({'message': 'Message cannot be empty'}), 401
	if len(content) > 2048: # todo get real size
		return json.dumps({'message': 'Message too long'}), 401
	cursor = db.conn.cursor()
	cursor.execute("""SELECT 1
				FROM conversation
				JOIN conversation_member member
				ON member.convId = conversation.id
				WHERE conversation.id = %s
				AND member.userId = %s""", (convNb, authId))
	exist = cursor.fetchone()
	if exist:
		cursor.execute("""INSERT INTO conversation_message (convId, authorId, content)
				VALUES (%s, %s, %s)""", (convNb, authId, content))
		db.conn.commit()
		msg_id = cursor.lastrowid
		cursor.close()
		# todo websocket post msg
		return json.dumps({'id': msg_id})
	else:
		cursor.close()
		return json.dumps({'message': "Conversation does not exist"}), 404


if __name__ == "__main__":
	app.run(host='0.0.0.0', port=8080, debug=True)