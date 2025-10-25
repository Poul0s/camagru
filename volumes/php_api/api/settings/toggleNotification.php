<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';
	require_once '../../utils/dbConnection.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data)
		|| !isset($data['toggle']) || !is_bool($data['toggle']
		|| !isset($data['type']) || !(gettype($data['type']) === "string")))
		die_error(400);

	
	try {
		$column = "";
		switch ($data['type']) {
			case 'comment':
				$column = "allow_comment_email";
				break;
			case 'message':
				$column = "allow_message_email";
				break;
			case 'post':
				$column = "allow_post_email";
				break;
			case 'newfollower':
				$column = "allow_newfollower_email";
				break;
			default:
				die_error(400);
		}
		$stmt = $conn->prepare("UPDATE users SET " . $column . " = ? WHERE id = ?;");
		$allow = $data['toggle'] ? 1 : 0;
		$stmt->bind_param("ii", $allow, $USERID);
		$stmt->execute();
		$stmt->close();
		echo '{"success":true}';
	} catch (mysqli_sql_exception $err) {
		die_error(500);
	}

	?>