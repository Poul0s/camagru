<?php

	class MailSender {
		private const MAIL_CONF = array(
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
			"comment_notification" => array(
				"object" => "Camagru : You receive a new comment",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>You receive a new comment from {sender_username} on <a href='{post_link}'>this post</a>. It says : \"{comment_content}\"</p>
							</div>
						</body>
					</html>
				"
			),
			"delete_account_confirmation" => array(
				"object" => "Your camagru account will be deleted",
				"body" => "<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>We receive your account deletion request. Your account will be deleted in 30 days. If you didn't request this action, please click this <a href='{cancel_link}'>link</a> and change your credentials.</p>
							</div>
						</body>
					</html>"
			),
			"message_notification" => array(
				"object" => "Camagru : You receive a new message",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>You receive a new message from {sender_username}. It says : \"{message_content}\"</p>
							</div>
						</body>
					</html>
				"
			),
			"new_post_notification" => array(
				"object" => "Camagru : New post",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>{author_username} just posted a new picture! Check it out <a href='{post_link}'>here</a>.</p>
							</div>
						</body>
					</html>
				"
			)
		);

		public static function SendMail( $to, $mail_type, $mail_params) {
			$object = self::MAIL_CONF[$mail_type]["object"];
			$body = self::MAIL_CONF[$mail_type]["body"];

			$body = strtr($body, $mail_params);

			$headers  = "From: " . getenv("SMTP_EMAIL") . "\r\n";
			$headers .= "Reply-To: " . getenv("SMTP_EMAIL") . "\r\n";
			$headers .= "CC: " . $to . "\r\n";
			$headers .= "MIME-Version: 1.0\r\n";
			$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
			return mail($to, $object, $body, $headers);
		}
	}

	?>