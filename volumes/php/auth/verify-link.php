<?php
	include '../utils/redirectNext.php';

	if (isset($_GET["token"])) {
		include '../utils/jwt.php';
		require 'SessionHandler.php';
		include '../utils/addPopupNotification.php';
		$tokenData = validate_token($_GET['token']);
		if ($tokenData === false || !isset($tokenData['type']) || $tokenData['type'] !== 'verify-email') {
			addPopupNotification("Error: token is invalid or expired.");
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
			header("Location: /auth/login.php");
			die();
		} else {
			require_once '../utils/dbConnection.php';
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
						addPopupNotification("Email adress already confirmed.", 2);
					} else {
						$stmt = $conn->prepare('UPDATE users SET email_confirmed = 1 WHERE email = ?;');
						$stmt->bind_param('s', $tokenData['email']);
						$stmt->execute();
						$stmt->close();
						addPopupNotification("Successfully verified account.", 1);
					}
				} else {
					addPopupNotification("Error: Account inexistant.");
				}
			} catch (mysqli_sql_exception $e) {
				error_log($e);
				addPopupNotification("An unexpected error occured. Please retry or contact us if the issue persist.");
				header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal server error', true, 500);
			}
		}
	} else {
		addPopupNotification("Error: token is undefined.");
		header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
		header("Location: /auth/login.php");
		die();
	}
	redirectNext();
	die();
	?>