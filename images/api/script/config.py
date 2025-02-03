verify_mail_data = {
	'object': 'Verify your Camagru account',
	'body': '''
			<html>
				<body>
					<div>
						<h1 style="text-align: center;">Hi {username}</h1>
						</br>
						<p>Please verify your Camagru account by clicking this <a href="{confirm_link}">link</a></p>
					</div>
				</body>
			</html>
			''',
	'mime_type': 'html'
}