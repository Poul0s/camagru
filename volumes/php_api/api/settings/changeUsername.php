<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data)
		|| !isset($data['newUsername']) || !is_string($data['newUsername'])
		|| !isset($data['password']) || !is_string($data['password']))
		die_error(400);

	$usernameMaxSize = getenv('USERNAME_MAX_SIZE');
	$usernameRegex = "/^[A-Za-z0-9]{1,{$usernameMaxSize}}$/m";

	if (!preg_match($usernameRegex, $data['newUsername']))
		die_error(400, ['message' => 'Invalid username']);

	try {
		$stmt = $conn->prepare('SELECT 1 FROM users WHERE username = ? AND id != ? LIMIT 1;');
		$stmt->bind_param('si', $data['newUsername'], $USERID);
		$stmt->execute();
		$res = $stmt->get_result();
		$result->close();
		$stmt->close();

		if ($res->num_rows > 0)
			die_error(400, ['message' => 'Username already taken']);

		$stmt = $conn->prepare("SELECT 2fa_token is NULL FROM users WHERE id = ? AND password = SHA2(?, 512);");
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

		$conn->begin_transaction();
		$stmt = $conn->prepare('UPDATE users SET username = ? WHERE id = ?;');
		$stmt->bind_param('si', $data['newUsername'], $USERID);
		$stmt->execute();
		
		if ($stmt->affected_rows === 0) {
			$stmt->close();
			$conn->rollback();
			die_error(500, ['message' => 'Failed to change username']);
		}
		$stmt->close();

		$stmt = $conn->prepare("UPDATE sessions SET dirty = 1 WHERE userId = ?;");
		$stmt->bind_param('i', $USERID);
		$stmt->execute();
		$stmt->close();

		$conn->commit();
		$conn->close();

		echo json_encode(['message' => 'Username changed successfully']);
	} catch (mysqli_sql_exception $e) {
		if ($conn->in_transaction)
			$conn->rollback();
		error_log($e);
		die_error(500, ['message' => 'Internal server error']);
	}