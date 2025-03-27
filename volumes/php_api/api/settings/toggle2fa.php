<?php

	function b32_patcher($input) {
		$char_equivalent = array(
			"0" => "A", "1" => "B", "2" => "C", "3" => "D", "4" => "E", "5" => "F", "6" => "G", "7" => "H",
			"8" => "I", "9" => "J", "A" => "K", "B" => "L", "C" => "M", "D" => "N", "E" => "O", "F" => "P",
			"G" => "Q", "H" => "R", "I" => "S", "J" => "T", "K" => "U", "L" => "V", "M" => "W", "N" => "X",
			"O" => "Y", "P" => "Z", "Q" => "2", "R" => "3", "S" => "4", "T" => "5", "U" => "6", "V" => "7"
		);

		$len = strlen($input);
		$input = strtoupper($input);
		$ret = "";
		for ($i = 0; $i < $len; $i++) {
			$ret .= $char_equivalent[$input[$i]];
		}
		return $ret;
	}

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
			$secret = bin2hex(openssl_random_pseudo_bytes(8, $strong_result));
			$secret = b32_patcher($secret);
			$stmt->bind_param("si", $secret, $USERID);
			$stmt->execute();
			echo json_encode(["token" => $secret, "recuperation_codes" => $recuperation_codes]);
		} catch (mysqli_sql_exception $e) {
			error_log($e);
			die_error(500);
		}
	} else {
		if (!isset($data['token']))
			die_error(400);

		try {
			$success = false;
			if (is_numeric($data['token']) && strlen($data['token']) == 6) {
				$stmt = $conn->prepare("SELECT 2fa_token FROM users WHERE id = ?;");
				$stmt->bind_param("i", $USERID);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res->num_rows === 0) {
					die_error(404, ["message" => "Inexistant account."]);
					$stmt->close();
					$conn->close();
				}
				$row = $res->fetch_row();
				include '../../utils/check_totp.php';
				if ($row[0] == null || checkTotp($row[0], $data['token']))
					$success = true;
				$stmt->close();
				$res->close();
			} else {
				$stmt = $conn->prepare("DELETE FROM 2fa_recup_code WHERE userId = ? AND code = ? LIMIT 1;");
				$stmt->bind_param("is", $USERID, $data['token']);
				$stmt->execute();
				if ($stmt->affected_rows != 0)
					$success = true;
				else
					$CODE_ERR = "Incorrect code";
				$stmt->close();
			}

			if ($success) {
				$stmt = $conn->prepare("UPDATE users SET 2fa_token = NULL WHERE id = ?;");
				$stmt->bind_param("i", $USERID);
				$stmt->execute();
				$stmt->close();
				$stmt = $conn->prepare("DELETE FROM 2fa_recup_code WHERE userId = ?;");
				$stmt->bind_param("i", $USERID);
				$stmt->execute();
				$stmt->close();
				$conn->close();
				echo json_encode(["success" => true]);
			} else {
				$conn->close();
				die_error(403, ["message" => "Wrong credential"]);
			}
		} catch (mysqli_sql_exception $e) {
			error_log($e);
			die_error(500);
		}
	}


	?>