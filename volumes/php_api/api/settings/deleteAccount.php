<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);


	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data) || !isset($data['password']) || !is_string($data['password']))
		die_error(400, ['message' => "Invalid request content"]);
	
	try {
		$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ? AND password = SHA2(?, 512);");
		$pwd = getenv("SERVER_SALT") . $data["password"];
		$stmt->bind_param("is", $USERID, $pwd);
		$stmt->execute();
		$result = $stmt->get_result();
		$row = $result->fetch_row();
		$stmt->close();
		$success = false;
		if ($row !== null) {
			if (isset($data['token']) && !empty($data['token'])) {
				include '../../utils/check_totp.php';
				$CODE_ERR = null;
				$success = checkUserTotpCode($USERID, $data['token'], $CODE_ERR);
			} else {
				$success = true;
			}
		}
		$result->close();

		if ($success) {
			$username = $row[0];
			$email = $row[1];
			// todo send mail
			require '../../utils/send_mail.php';
			require '../../utils/jwt.php';
			// {username}, {confirm_link}
			$tokenData = array(
				'type' => 'cancel-delete-account',
				'userid' => $USERID
			);
			$duration = 60 * 24 * 31;
			$token = generate_token($duration, $tokenData);
			$cancel_link = 'https://' . $_SERVER['HTTP_HOST'] . '/auth/cancel-delete-account.php?token=' . $token;
			$mail_data = array(
				'{username}' => htmlspecialchars($username),
				'{cancel_link}' => $cancel_link
			);
			$mailSent = MailSender::SendMail($email, 'delete_account_confirmation', $mail_data);

			$stmt = $conn->prepare("CALL DeleteAccount(?)");
			$stmt->bind_param("i", $USERID);
			$stmt->execute();
			$stmt->close();

			echo '{"success":true, "mailSent":' . ($mailSent ? 'true' : 'false') . ', "cancelLink":"' . $cancel_link . '"}';
		} else {
			$conn->close();
			die_error(403, ["message" => "Wrong credential"]);
		}
	} catch (mysqli_sql_exception $e) {
		error_log($e);
		die_error(500);
	}
	?>