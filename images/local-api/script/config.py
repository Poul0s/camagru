verify_account_time = 15 # time in minutes
verify_mail_data = {
	'object': 'Verify your Camagru account',
	'body': '''
			<html>
				<body>
					<div>
						<h1 style="text-align: center;">Hi {username}</h1>
						</br>
						<p>Please verify your Camagru account by clicking this <a href="{confirm_link}">link</a>. This link will be valid only ''' + str(verify_account_time) + ''' minutes</p>
					</div>
				</body>
			</html>
			''',
	'mime_type': 'html'
}

reset_password_time = 15 # time in minutes
reset_password_mail_data = {
	'object': 'Camagry | Reset password form',
	'body': '''
		<html>
			<body>
				<div>
					<h1 style="text-align: center;">Hi {username}</h1>
					</br>
					<p>You asked for a password reinitialisation form. To reset your password, click <a href="{reset_link}">here</a>. This link will be valid only ''' + str(reset_password_time) + ''' minutes</p>
					</br>
					<p>If you are not the author of this action, please ignore this email.</p>
				</div>
			</body>
		</html>
	''',
	'mime_type': 'html'
}
