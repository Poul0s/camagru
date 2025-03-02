<?php
	// new path of /api/messages/conversation/<convNb>/post_message : /api/messages/post_message {'content': , 'convId': }

	require_once '../../utils/die_error.php';
	
	if ($_SERVER['REQUEST_METHOD'] !== "POST")
		die_error(400, ['message' => 'Invalid request method']);
	
	require '../../auth/log_user.php';
	
	if (!isset($_POST['content'])
		|| !isset($_POST['convId']) || !ctype_digit($_POST['convId']))
		die_error(400);

	if (count($_POST['content']) == 0)
		die_error(401, ['message' => 'Message cannot be empty']);
	if (count($_POST['content']) > 2048) # todo get real size
		die_error(401, ['message' => 'Message too long']);
	
	try {
		$stmt = $conn->prepare("SELECT 1
					FROM conversation
					JOIN conversation_member member
					ON member.convId = conversation.id
					WHERE conversation.id = ?
					AND member.userId = ?");
		$stmt->bind_param("ii", $_POST["convId"], $USERID);
		$stmt->execute();
		$exist = $stmt->get_result()->num_rows !== 0;
		$stmt->close();
		if ($exist) {
			$stmt = $conn->prepare("INSERT INTO conversation_message (convId, authorId, content)
											VALUES (?, ?, ?)");
			$stmt->bind_param("iis", $_POST['convId'], $USERID, $_POST['content']);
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