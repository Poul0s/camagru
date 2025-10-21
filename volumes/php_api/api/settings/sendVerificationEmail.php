<?php
	require_once '../../utils/die_error.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST")
		die_error(400, ['message' => 'Invalid request method']);

	require '../../auth/log_user.php';

	if ($USERACCOUNTCONFIRMED)
		die_error(401, ['message'=>'Account already confirmed.']);
	
	// if (apcu_enabled()) {
	// 	if (apcu_exists("VERIF_EMAIL_$USERID")) {
	// 		die_error(425, ['message' => 'You must wait 30 seconds before resent verification link email.']);
	// 	} else {
	// 		apcu_add("VERIF_EMAIL_$USERID", 1, 30);

			include '../../utils/jwt.php';
			include '../../utils/send_mail.php';

			$stmt = $conn->prepare('SELECT username, email FROM users WHERE id = ?;');
			$stmt->bind_param('i', $USERID);
			$stmt->execute();
			$result = $stmt->get_result();
			$row = $result->fetch_row();




			$tokenData = array(
				'type' => 'verify-email',
				'email' => $row[1]
			);
			$duration = 15;
			$token = generate_token($duration, $tokenData);

			$link = 'https://' . $_SERVER['HTTP_HOST'] . '/auth/verify-link.php?token=' . $token;
			$mail_data = array(
				'{username}' => htmlspecialchars($row[0]),
				'{confirm_link}' => $link,
				'{link_duration}' => $duration
			);
			$success = MailSender::SendMail($row[1], 'verify_mail', $mail_data);

			if ($success) {
				echo '{"success":true}';
			} else {
				die_error(500);
			}
		// }
	// } else {
	// 	error_log("APCU Not enabled.");
	// }


	?>