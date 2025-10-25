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
			),

			"download_information_failed" => array(
				"object" => "Camagru : Download information failed",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>We are sorry but your request to download your information has failed due to an internal error. Please try again later. If the problem persists, contact our support.</p>
							</div>
						</body>
					</html>
				"
			),

			"download_information" => array(
				"object" => "Camagru : Your information is ready to download",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>Your request to download your information is finish. You will find all your data in the attached file.</p>
							</div>
						</body>
					</html>
				"
			),

			"change_email" => array(
				"object" => "Camagru : Confirm your new email address",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>Please confirm your new email address by clicking this <a href='{confirm_link}'>link</a>. This link will be valid only {link_duration} minutes</p>
							</div>
						</body>
					</html>
				"
			),

			"alert_email_update" => array(
				"object" => "Camagru : Your email address is being changed",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>We received a request to change the email address associated with your Camagru account to {new_email}. If you made this request, please ignore this email. If you didn't make this request, please contact our support immediately and consider changing your password.</p>
							</div>
						</body>
					</html>
				"
			),

			"new_follower_notification" => array(
				"object" => "Camagru : You have a new follower",
				"body" => "
					<html>
						<body>
							<div>
								<h1 style='text-align: center;'>Hi {username}</h1>
								</br>
								<p>{follower_username} has started following you. Check out their profile <a href='{follower_profile_link}'>here</a>.</p>
							</div>
						</body>
					</html>
				"
			),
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

		public static function SendMailAttachment( $to, $mail_type, $mail_params, $attachment_path) {
			$object = self::MAIL_CONF[$mail_type]["object"];
			$body = self::MAIL_CONF[$mail_type]["body"];

			$body = strtr($body, $mail_params);

			$separator = md5(time());
			$eol = "\r\n";

			$headers  = "From: " . getenv("SMTP_EMAIL") . "\r\n";
			$headers .= "Reply-To: " . getenv("SMTP_EMAIL") . "\r\n";
			$headers .= "MIME-Version: 1.0\r\n";
			$headers .= "Content-Type: multipart/mixed; boundary=\"" . $separator . "\"\r\n";

			// message
			$message = "--" . $separator . $eol;
			$message .= "Content-Type: text/html; charset=\"UTF-8\"" . $eol;
			$message .= "Content-Transfer-Encoding: 7bit" . $eol . $eol;
			$message .= $body . $eol;

			// attachment
			$file_content = file_get_contents($attachment_path);
			$filename = basename($attachment_path);
			$message .= "--" . $separator . $eol;
			$message .= "Content-Type: application/octet-stream; name=\"" . $filename . "\"" . $eol;
			$message .= "Content-Transfer-Encoding: base64" . $eol;
			$message .= "Content-Disposition: attachment; filename=\"" . $filename . "\"" . $eol . $eol;
			$message .= chunk_split(base64_encode($file_content)) . $eol;
			$message .= "--" . $separator . "--";

			return mail($to, $object, $message, $headers);
		}
	}

	?>