<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data)
		|| !isset($data['oldPassword']) || !is_string($data['oldPassword'])
		|| !isset($data['newPassword']) || !is_string($data['newPassword']))
		die_error(400);

	if ($data['oldPassword'] === $data['newPassword'])
		die_error(400, ['message' => 'New password cannot be the same as old password']);


	$passwordMinSize = getenv('PASSWORD_MIN_SIZE');
	$passwordMaxSize = getenv('PASSWORD_MAX_SIZE');
	$passwordRegex = "/^(?=[A-Za-z0-9!-\/:-@]*\d)(?=[A-Za-z0-9!-\/:-@]*[!-\/:-@])(?=[A-Za-z0-9!-\/:-@]*[a-z])(?=[A-Za-z0-9!-\/:-@]*[A-Z])(?=[A-Za-z0-9!-\/:-@]*[a-zA-Z])[A-Za-z0-9!-\/:-@]{{$passwordMinSize},{$passwordMaxSize}}$/m";
	
	if (!preg_match($passwordRegex, $data['newPassword']))
		die_error(400, ['message' => 'Invalid new password length or characters']);

	try {
		$stmt = $conn->prepare("SELECT 2fa_token is NULL FROM users WHERE id = ? AND password = SHA2(?, 512)");
		$pwd = getenv('SERVER_SALT') . $data['oldPassword'];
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

		$stmt = $conn->prepare("UPDATE users SET password = SHA2(?, 512) WHERE id = ?");
		$pwd = getenv('SERVER_SALT') . $data['newPassword'];
		$stmt->bind_param('si', $pwd, $USERID);
		$stmt->execute();
		$stmt->close();

		
		$stmt = $conn->prepare("DELETE FROM sessions WHERE userId = ? AND id != ?;");
		$stmt->bind_param('is', $USERID, $_COOKIE['PHPSESSID']);
		$stmt->execute();
		$stmt->close();

		$conn->commit();
		$conn->close();
		echo '{"success": true}';
	} catch (mysqli_sql_exception $e) {
		error_log($e);
		if ($conn->in_transaction())
			$conn->rollback();
		die_error(500);
	}

	?>