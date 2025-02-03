from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
import json
import os
import random
import smtplib
import string
from datetime import datetime
from flask import Flask, request
import config

site_addr = os.getenv('SITE_ADDRESS')

app = Flask(__name__)

verification_tokens = {}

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
	token = ''.join(random.SystemRandom().choice(string.ascii_uppercase + string.digits) for _ in range(128))
	verification_tokens[token] = {
		'email': request.json['email'],
		'init_at': datetime.now() # todo auto cleaner
	}
	object = config.verify_mail_data['object']
	body = config.verify_mail_data['body'].format(
		username = request.json['username'],
		confirm_link = 'https://' + site_addr + '/verify-link?token=' + token)

	success = send_mail(request.json['email'], object, body, config.verify_mail_data['mime_type'])

	return json.dumps({
		'success': success
	})

if __name__ == '__main__':
	app.run(host='0.0.0.0', port=5000, debug=True)