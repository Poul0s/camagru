<?php
	header('Content-Type: application/json; charset=utf-8');
	require_once __DIR__.'/../utils/die_error.php';

	if (!isset($_COOKIE['PHPSESSID'])) {
		die_error(401);
	}
	$token = $_COOKIE['PHPSESSID'];

	require __DIR__.'/../utils/dbConnection.php';
	
	try {
		$stmt = $conn->prepare('SELECT sessions.userId, users.email_confirmed, users.username
									FROM sessions
									INNER JOIN users ON sessions.userId = users.id
									WHERE sessions.id = ? AND users.remove_at IS NULL;');
		$stmt->bind_param('s', $token);
		$stmt->execute();
		$result = $stmt->get_result();
		if ($result->num_rows > 0) {
			$row = $result->fetch_row();
			$stmt->close();
			$USERID = $row[0];
			$USERACCOUNTCONFIRMED = $row[1];
			$USERUSERNAME = $row[2];
		} else {
			$stmt->close();
			die_error(401);
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>