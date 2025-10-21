<?php
	include '../utils/redirectNext.php';

	if (isset($_GET["token"])) {
		include '../utils/jwt.php';
		require 'SessionHandler.php';
		include '../utils/addPopupNotification.php';
		$tokenData = validate_token($_GET['token']);
		if ($tokenData === false || !isset($tokenData['type']) || $tokenData['type'] !== 'cancel-delete-account') {
			addPopupNotification("Error: token is invalid or expired.");
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
			header("Location: /auth/login.php");
			die();
		} else {
			require_once '../utils/dbConnection.php';
			try {
				$stmt = $conn->prepare('SELECT remove_at FROM users WHERE id = ? AND (remove_at is NULL OR remove_at > NOW()) LIMIT 1;');
				$stmt->bind_param('i', $tokenData['userid']);
				$stmt->execute();
				$res = $stmt->get_result();

				if ($res->num_rows > 0) {
					$row = $res->fetch_row();
					$stmt->close();
					$deleted = $row[0];
					if ($deleted === null) {
						addPopupNotification("Account deletion process already deactived.", 2);
						header("Location: /auth/login.php");
						die();
					} else {

						$conn->begin_transaction();
						$stmt = $conn->prepare('UPDATE users SET remove_at = NULL WHERE id = ?;');
						$stmt->bind_param('i', $tokenData['userid']);
						$stmt->execute();
						$stmt->close();
						$stmt = $conn->prepare('UPDATE post SET disabled = 0 WHERE authorId = ?;');
						$stmt->bind_param('i', $tokenData['userid']);
						$stmt->execute();
						$stmt->close();
						$conn->commit();
						addPopupNotification("Successfully canceled account deletion process.", 1);
						header("Location: /auth/login.php");
						die();
					}
				} else {
					addPopupNotification("Error: Account inexistant.");
					header("Location: /auth/login.php");
					die();
				}
			} catch (mysqli_sql_exception $e) {
				error_log($e);
				if ($conn->in_transaction())
					$conn->rollback();
				addPopupNotification("An unexpected error occured. Please retry or contact us if the issue persist.");
				header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal server error', true, 500);
				header("Location: /auth/login.php");
				die();
			}
		}
	} else {
		addPopupNotification("Error: token is undefined.");
		header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
		header("Location: /auth/login.php");
		die();
	}
	?>