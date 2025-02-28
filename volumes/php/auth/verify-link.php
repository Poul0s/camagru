<?php
	include '../utils/redirectNext.php';

	if (isset($_GET["token"])) {
		include '../utils/jwt.php';
		$tokenData = validate_token($_GET['token']);
		if ($tokenData === false || !isset($tokenData['type']) || $tokenData['type'] !== 'verify-email') {
			// todo error popup and redirect to login
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
		} else {
			include '../utils/dbConnection.php';
			try {
				$stmt = $conn->prepare('SELECT email_confirmed FROM users WHERE email = ? LIMIT 1;');
				$stmt->bind_param('s', $tokenData['email']);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res->num_rows > 0) {
					$row = $res->fetch_row();
					$stmt->close();
					$confirmed = $row[0];
					if ($confirmed) {
						// todo popup already confirmed
					} else {
						$stmt = $conn->prepare('UPDATE users SET email_confirmed = 1 WHERE email = ?;');
						$stmt->bind_param('s', $tokenData['email']);
						$stmt->execute();
						$stmt->close();
						// todo popup success
					}
				} else {
					// todo popup error
				}
			} catch (mysqli_sql_exception $e) {
				// todo popup error
				header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal server error', true, 500);
			}
			$conn->close();
		}
	} else {
		// todo error popup and redirect to login
		header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
	}
	redirectNext();
	die();
	?>