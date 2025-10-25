<?php
	// new path of /api/users/<iser_id>/follow : /api/users/follow?user_id=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['user_id']) || !ctype_digit($_GET['user_id']))
		die_error(400);
	$target = intval($_GET['user_id']);
	if ($target === $USERID)
		die_error(403, ["message" => "Cannot follow yourself"]);


	try {
		$stmt = $conn->prepare("SELECT 1 FROM relationship WHERE userId = ? AND targetId = ? AND state = 1;");
		$stmt->bind_param('ii', $target, $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		if ($result->num_rows > 0) {
			$stmt->close();
			die_error(403, ['message' => 'Cannot follow this user']);
		} else {
			$relation = null;
			
			$stmt = $conn->prepare("SELECT id, state FROM relationship WHERE userId = ? AND targetId = ?;");
			$stmt->bind_param('ii', $USERID, $target);
			$stmt->execute();
			$result = $stmt->get_result();
			if ($result->num_rows > 0)
				$relation = $result->fetch_row();
			$stmt->close();

			$success = true;
			if ($relation === null) {
				$stmt = $conn->prepare("INSERT INTO relationship (userId, targetId, state) VALUES (?, ?, 0);");
				$stmt->bind_param('ii', $USERID, $target);
				$stmt->execute();
				$success = $stmt->affected_rows > 0;
				$stmt->close();
			} else if ($relation[1] !== 0) {
				$stmt = $conn->prepare("UPDATE relationship SET state = 0 WHERE id = ?;");
				$stmt->bind_param('i', $relation[0]);
				$stmt->execute();
				$success = $stmt->affected_rows > 0;
				$stmt->close();
			}
			echo json_encode([
				"success" => $success
			]);

			
			if ($success) {
				fastcgi_finish_request();
				require_once '../../utils/send_mail.php';

				$stmt = $conn->prepare("SELECT username, email, allow_newfollower_email FROM users WHERE id = ?;");
				$stmt->bind_param('i', $target);
				$stmt->execute();
				$result = $stmt->get_result();
				if ($result->num_rows > 0) {
					$target_user = $result->fetch_row();
					$stmt->close();

					if ($target_user[2]) {

						$mail_params = array(
							"{username}" => htmlspecialchars($target_user[0]),
							"{follower_username}" => htmlspecialchars($USERUSERNAME),
							"{follower_profile_link}" => 'https://' . $_SERVER['HTTP_HOST'] . "/profil.php?username=" . htmlspecialchars($USERUSERNAME)
						);

						MailSender::SendMail($target_user[1], "new_follower_notification", $mail_params);
					}

				} else {
					$stmt->close();
				}
			}
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>