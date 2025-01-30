import random
import string
from datetime import datetime
from flask import Flask, request

app = Flask(__name__)

verification_tokens = {}

@app.route('/verify-mail', methods=['POST'])
def verify_mail():
	token = ''.join(random.SystemRandom().choice(string.ascii_uppercase + string.digits) for _ in range(256))
	verification_tokens[token] = {
		'email': request.json['email'],
		'init_at': datetime.now() # todo auto cleaner
	}

	# todo send email
	# https://www.youtube.com/watch?v=SalrBanIUmc

	app.logger.info("yo")
	app.logger.info(request.json['email'])
	return '[]'

if __name__ == '__main__':
	app.run(host='0.0.0.0', port=5000, debug=True)