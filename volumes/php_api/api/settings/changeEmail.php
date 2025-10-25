<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data)
		|| !isset($data['newEmail']) || !is_string($data['newEmail'])
		|| !isset($data['password']) || !is_string($data['password']))
		die_error(400, ['message' => 'Invalid request data']);

	$emailMaxSize = getenv('EMAIL_MAX_SIZE');
	$emailRegex = "/^((?!\.)[\w\-_.]*[^.])(@\w+)(\.\w+(\.\w+)?[^.\W])$/im";

	if (!preg_match($emailRegex, $data['newEmail']) || strlen($data['newEmail']) > $emailMaxSize)
		die_error(400, ['message' => 'Invalid email']);

	try {
		$stmt = $conn->prepare("SELECT 2fa_token is NULL, email FROM users WHERE id = ? AND password = SHA2(?, 512)");
		$pwd = getenv('SERVER_SALT') . $data['password'];
		$stmt->bind_param("is", $USERID, $pwd);
		$stmt->execute();
		$result = $stmt->get_result();
		$row = $result->fetch_row();
		$result->close();
		$stmt->close();

		if ($row == NULL)
			die_error(401, ['message' => 'Invalid password']);

		if ($row[0] != 1) {
			if (!isset($data['token']))
				die_error(401, ['message' => 'Missing TOTP code or recuperation token']);
			require '../../utils/check_totp.php';
			$CODE_ERR = null;
			$success = checkUserTotpCode($USERID, $data['token'], $CODE_ERR);
			if (!$success)
				die_error(401, ['message' => 'Invalid TOTP code or recuperation token']);
		}

		if ($row[1] == $data['newEmail']) {
			die_error(400, ['message' => 'New email cannot be the same as current email']);
		}

		include '../../utils/send_mail.php';
		$mail_data = array(
			'{username}' => htmlspecialchars($USERUSERNAME),
			'{new_email}' => htmlspecialchars($data['newEmail'])
		);
		$success = MailSender::SendMail($row[1], 'alert_email_update', $mail_data);
		if (!$success) {
			fwrite(STDOUT, "Failed to send alert email update to " . $row[1] . "\n");
		}
			
		include '../../utils/jwt.php';
		$tokenData = array(
			'type' => 'change-email',
			'newEmail' => $data['newEmail'],
			'userId' => $USERID
		);
		$duration = 15;
		$token = generate_token($duration, $tokenData);

		$link = 'https://' . $_SERVER['HTTP_HOST'] . '/auth/confirm-change-email.php?token=' . $token;
		$mail_data = array(
			'{username}' => htmlspecialchars($USERUSERNAME),
			'{link_duration}' => $duration,
			'{confirm_link}' => $link
		);
		$success = MailSender::SendMail($data['newEmail'], 'change_email', $mail_data);
		if (!$success)
			die_error(500, ['message' => 'Failed to send confirmation email']);
		echo '{"success": true}';
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}

	?>