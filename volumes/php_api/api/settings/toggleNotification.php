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
		|| !isset($data['type']) || !($data['type'] === 'comment' || $data['type'] === 'message')))
		die_error(400);

	
	try {
		$stmt = $conn->prepare("UPDATE users SET " . ($data['type'] === 'comment' ? "allow_comment_email" : "allow_message_email") . " = ? WHERE id = ?;");
		$allow = $data['toggle'] ? 1 : 0;
		$stmt->bind_param("ii", $allow, $USERID);
		$stmt->execute();
		$stmt->close();
		echo '{"success":true}';
	} catch (mysqli_sql_exception $err) {
		error_log($err);
		die_error(500);
	}

	?>