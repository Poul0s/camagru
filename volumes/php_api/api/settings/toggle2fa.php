<?php
	require '../../auth/log_user.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);

	require_once '../../utils/die_error.php';

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data)
		|| !isset($data['toggle']) || !is_bool($data['toggle']))
		die_error(400);

	if ($data['toggle']) {
		try {
			$stmt = $conn->prepare("SELECT 2fa_token FROM users WHERE id = ?;");
			$stmt->bind_param("i", $USERID);
			$stmt->execute();
			$res = $stmt->get_result();
			$stmt->close();
			if ($res->num_rows == 0) {
				$res->close();
				die_error(500);
			}
	
			$row = $res->fetch_row();
			$res->close();
			if ($row[0] != null)
				die_error(409, ["message" => "2FA Already actived"]);
	
			$strong_result = true;
			$recuperation_codes = [];
			$stmt = $conn->prepare("INSERT INTO 2fa_recup_code (userId, code) VALUES (?, ?);");
			for ($i = 0; $i < 10; $i++) {
				$code = null;
				do {
					$code = bin2hex(openssl_random_pseudo_bytes(intval(getenv("TOTP_RECUP_CODE_SIZE")) / 2, $strong_result));
				} while (in_array($code, $recuperation_codes));
				$stmt->bind_param("is", $USERID, $code);
				$stmt->execute();
				$recuperation_codes[] = $code;
			}
			$stmt->close();
			$stmt = $conn->prepare("UPDATE users SET 2fa_token = ? WHERE id = ?;");
			$secret = bin2hex(openssl_random_pseudo_bytes(16, $strong_result));
			$stmt->bind_param("si", $secret, $USERID);
			$stmt->execute();
			echo json_encode(["token" => $secret, "recuperation_codes" => $recuperation_codes]);
		} catch (mysqli_sql_exception $e) {
			error_log($e);
			die_error(500);
		}
	} else {
		die_error(500, ["message" => "TODO"]);
	}


	?>