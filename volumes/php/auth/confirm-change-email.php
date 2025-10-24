<?php
	include '../utils/redirectNext.php';
	if (isset($_GET["token"])) {
		include '../utils/jwt.php';
		require 'SessionHandler.php';
		include '../utils/addPopupNotification.php';
		$tokenData = validate_token($_GET['token']);
		if ($tokenData === false || !isset($tokenData['type']) || $tokenData['type'] !== 'change-email' || !isset($tokenData['userId']) || !isset($tokenData['newEmail'])) {
			addPopupNotification("Error: token is invalid or expired.");
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
			header("Location: /auth/login.php");
			die();
		} else {
			require_once '../utils/dbConnection.php';

			try {
				$stmt = $conn->prepare('SELECT 1 FROM users WHERE email = ? AND id != ?;');
				$stmt->bind_param('si', $tokenData['newEmail'], $tokenData['userId']);
				$stmt->execute();
				$res = $stmt->get_result();
				
				if ($res->num_rows > 0) {
					$stmt->close();
					addPopupNotification("This email address is already in use.");
					header($_SERVER['SERVER_PROTOCOL'] . ' 409 Conflict', true, 409);
				} else {
					$stmt->close();
					$stmt = $conn->prepare('UPDATE users SET email = ?, email_confirmed = 1 WHERE id = ?;');
					$stmt->bind_param('si', $tokenData['newEmail'], $tokenData['userId']);
					$stmt->execute();
					$stmt->close();
					addPopupNotification("Successfully changed email address.", 1);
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