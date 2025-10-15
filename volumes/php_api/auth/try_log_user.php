<?php
	header('Content-Type: application/json; charset=utf-8');
	require_once __DIR__.'/../utils/die_error.php';

	if (isset($_COOKIE['PHPSESSID'])) {
		$token = $_COOKIE['PHPSESSID'];
	
		require __DIR__.'/../utils/dbConnection.php';
		
		try {
			$stmt = $conn->prepare('SELECT sessions.userId, users.email_confirmed
										FROM sessions
										INNER JOIN users ON sessions.userId = users.id
										WHERE sessions.id = ?
										AND expires_at > NOW();');
			$stmt->bind_param('s', $token);
			$stmt->execute();
			$result = $stmt->get_result();
			if ($result->num_rows > 0) {
				$row = $result->fetch_row();
				$USERID = $row[0];
				$USERACCOUNTCONFIRMED = $row[1];
			}
			$stmt->close();
		} catch (mysqli_sql_exception $e) {
			error_log($e);
			die_error(500);
		}
	}
	?>