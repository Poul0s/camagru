from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
import json
import os
import random
import smtplib
import string
from datetime import datetime
import sys
from flask import Flask, request
import config
import db
import time
import threading

site_addr = os.getenv('SITE_ADDRESS')

app = Flask(__name__)

verif_token_mutex = threading.Lock()
verification_tokens = {} # todo maybe change to jwt
verification_tokens_queue = []
def verif_token_queue_watcher():
	while True:
		verif_token_mutex.acquire()
		if len(verification_tokens_queue) == 0:
			verif_token_mutex.release()
			time.sleep(config.verify_account_time * 60)
		else:
			curr_token = verification_tokens_queue[0]
			if curr_token in verification_tokens:
				sleep_time = (config.verify_account_time * 60) - (datetime.now() - verification_tokens[curr_token]['init_at']).total_seconds()
				if sleep_time > 0:
					verif_token_mutex.release()
					time.sleep(sleep_time)
					verif_token_mutex.acquire()

				if curr_token in verification_tokens:
					del verification_tokens[curr_token]
			verification_tokens_queue.pop(0)
			verif_token_mutex.release()
verif_token_thread = threading.Thread(target=verif_token_queue_watcher)
verif_token_thread.start()

def generateToken():
	token = None
	while token is None:
		token = ''.join(random.SystemRandom().choice(string.ascii_uppercase + string.digits) for _ in range(128))
		if token in verification_tokens:
			token = None
	return token

smtp_email = os.getenv('SMTP_EMAIL')
smtp_password = os.getenv('SMTP_PASSWORD')
def send_mail(to, object, body, mime_type='plain'):
	# https://www.youtube.com/watch?v=SalrBanIUmc
	mail = MIMEMultipart()
	mail['From'] = smtp_email
	mail['To'] = to
	mail['Subject'] = object
	mail.attach(MIMEText(body, mime_type))

	try:
		with smtplib.SMTP('smtp.gmail.com', 587) as server:
			server.starttls()
			server.login(smtp_email, smtp_password)
			server.sendmail(smtp_email, to, mail.as_string())
			return True
	except:
		return False


@app.route('/verify-mail', methods=['POST'])
def verify_mail():
	token = generateToken()
	verif_token_mutex.acquire()
	verification_tokens[token] = {
		'email': request.json['email'],
		'init_at': datetime.now(),
		'type': 'verify-email'
	}
	verification_tokens_queue.append(token)
	verif_token_mutex.release()
	object = config.verify_mail_data['object']
	body = config.verify_mail_data['body'].format(
		username = request.json['username'],
		confirm_link = 'https://' + site_addr + '/auth/verify-link.php?token=' + token)

	success = send_mail(request.json['email'], object, body, config.verify_mail_data['mime_type'])

	return json.dumps({
		'success': success
	})

@app.route('/confirm-mail', methods=['POST'])
def confirm_mail():
	errorCode = 3 # 0: success, 1: invalid request, 2: token expired or invalid, 3: internal error, 4: already confirmed
	if 'token' not in request.json:
		errorCode = 1
	else:
		token = request.json['token']
		verif_token_mutex.acquire()
		if token not in verification_tokens or verification_tokens[token]['type'] != 'verify-email':
			verif_token_mutex.release()
			errorCode = 2
		else:
			verify_data_at = verification_tokens[token]['init_at']
			email = verification_tokens[token]['email']
			diff = (datetime.now() - verify_data_at).total_seconds() / 60
			verif_token_mutex.release()
			if diff > config.verify_account_time:
				errorCode = 2
			else:
				try:
					cursor = db.conn.cursor()
					cursor.execute('SELECT email_confirmed FROM users WHERE email = ? LIMIT 1;', (email,))
					row = cursor.fetchone()
					if row is None:
						errorCode = 1
					elif row[0]:
						errorCode = 4
					else:
						cursor.close()
						cursor = db.conn.cursor()
						cursor.execute('UPDATE users SET email_confirmed = 1 WHERE email = ?;', (email,))
						cursor.close()
						db.conn.commit()
						verif_token_mutex.acquire()
						if token in verification_tokens:
							del verification_tokens[token]
						verif_token_mutex.release()
						errorCode = 0
				except db.db_exception as e:
					print(e, file=sys.stderr)
					errorCode = 3

	return json.dumps({
		'errorCode': errorCode,
	})

@app.route('/reset-password', methods=['POST'])
def resetPassword():
	if 'email' not in request.json:
		return json.dumps({
			'success': False,
			'message': 'Missing email.'
		})
	else:
		token = generateToken()

		try:
			cursor = db.conn.cursor()
			cursor.execute('SELECT id, username FROM users WHERE email = ? LIMIT 1;', (request.json['email'],))
			row = cursor.fetchone()
			if row is None:
				return json.dumps({
					'success': True
				})
			else:
				userId = row[0]
				username = row[1]
				verif_token_mutex.acquire()
				verification_tokens[token] = {
					'userId': userId,
					'init_at': datetime.now(),
					'type': 'reset-password'
				}
				verification_tokens_queue.append(token)
				verif_token_mutex.release()
				object = config.reset_password_mail_data['object']
				body = config.reset_password_mail_data['body'].format(
					username = username,
					reset_link = 'https://' + site_addr + '/auth/new-password.php?token=' + token
					)

				success = send_mail(request.json['email'], object, body, config.reset_password_mail_data['mime_type'])

				return json.dumps({
					'success': success,
					'message': 'Failed to send email'
				})
		except db.db_exception as e:
			return json.dumps({
				'success': False,
				'message': 'Failed to get user account.'
			})

@app.route('/reset-password-check-token', methods=['POST'])
def resetPasswordCheckToken():
	errorCode = 3 # 0: success, 1: invalid request, 2: token expired or invalid, 3: internal error
	if 'token' not in request.json:
		errorCode = 1
	else:
		token = request.json['token']
		verif_token_mutex.acquire()
		if token not in verification_tokens or verification_tokens[token]['type'] != 'reset-password':
			verif_token_mutex.release()
			errorCode = 2
		else:
			userId = verification_tokens[token]['userId']
			verif_token_mutex.release()
			return json.dumps({
				'success': True,
				'userId': userId
			})
	return json.dumps({
		'success': False,
		'errorCode': errorCode
	})
	#must return success and (userId or errorCode)

if __name__ == '__main__':
	app.run(host='0.0.0.0', port=5000, debug=False)