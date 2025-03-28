<?php
	// new path of /api/messages/conversation/<convNb>/post_message : /api/messages/post_message {'content': , 'convId': }

	require_once '../../utils/die_error.php';
	
	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);
	
	require '../../auth/log_user.php';

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data) || !isset($data['content'])
		|| !isset($data['convId']) || !(gettype($data['convId']) === "integer"))
		die_error(400);

	if (strlen($data['content']) == 0)
		die_error(401, ['message' => 'Message cannot be empty']);
	if (strlen($data['content']) > 2048) # todo get real size (set in env)
		die_error(401, ['message' => 'Message too long']);
	
	try {
		$stmt = $conn->prepare("SELECT 1
					FROM conversation
					JOIN conversation_member member
					ON member.convId = conversation.id
					WHERE conversation.id = ?
					AND member.userId = ?");
		$stmt->bind_param("ii", $data["convId"], $USERID);
		$stmt->execute();
		$exist = $stmt->get_result()->num_rows !== 0;
		$stmt->close();
		if ($exist) {
			$stmt = $conn->prepare("INSERT INTO conversation_message (convId, authorId, content)
											VALUES (?, ?, ?)");
			$stmt->bind_param("iis", $data['convId'], $USERID, $data['content']);
			$stmt->execute();
			$id = $stmt->insert_id;
			$stmt->close();
			echo json_encode(['id' => $id]);
		} else {
			die_error(404, ["message" => "Conversation does not exist"]);
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>