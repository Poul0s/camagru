<?php

	$mail_conf = array(
		"verify_mail" => array(
			"object" => "Verify your Camagru Account",
			"body" => "
				<html>
					<body>
						<div>
							<h1 style='text-align: center;'>Hi {username}</h1>
							</br>
							<p>Please verify your Camagru account by clicking this <a href='{confirm_link}'>link</a>. This link will be valid only {link_duration} minutes</p>
						</div>
					</body>
				</html>
			"
		),
		"reset_password_mail" => array(
			"object" => "Camagru | Reset password form",
			"body" => "
			<html>
				<body>
					<div>
						<h1 style='text-align: center;'>Hi {username}</h1>
						</br>
						<p>You asked for a password reinitialisation form. To reset your password, click <a href='{reset_link}'>here</a>. This link will be valid only {link_duration} minutes</p>
						</br>
						<p>If you are not the author of this action, please ignore this email.</p>
					</div>
				</body>
			</html>
			"
		)
	);

	function send_mail( $to, $mail_type, $mail_params) {
		global $mail_conf;
		$object = $mail_conf[$mail_type]["object"];
		$body = $mail_conf[$mail_type]["body"];

		$body = strtr($body, $mail_params);

		$headers  = "From: " . getenv("SMTP_EMAIL") . "\r\n";
		$headers .= "Reply-To: " . getenv("SMTP_EMAIL") . "\r\n";
		$headers .= "CC: " . $to . "\r\n";
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/html; charset=UTF-8\r\n";


		return mail($to, $object, $body, $headers);
	}

	?>