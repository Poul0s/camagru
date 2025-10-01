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
		$stmt = $conn->prepare("SELECT userId
									   FROM conversation_member
									   WHERE convId = ?;");
		$stmt->bind_param("i", $data["convId"]);
		$stmt->execute();
		
		$members = array();
		$result = $stmt->get_result();
		$result = $result->fetch_all();
		$members = array_map(fn($row) => $row[0], $result);

		$exist = in_array($USERID, $members);
		$stmt->close();
		if ($exist) {
			$stmt = $conn->prepare("INSERT INTO conversation_message (convId, authorId, content)
											VALUES (?, ?, ?)");
			$stmt->bind_param("iis", $data['convId'], $USERID, $data['content']);
			$stmt->execute();
			$id = $stmt->insert_id;
			$stmt->close();
			echo json_encode(['id' => $id]);

			fastcgi_finish_request(); // release client

			$data = [
				"event" => "message",
				"from" => $USERID,
				"convId" => $data["convId"],
				"members" => $members,
				"content" => $data["content"]
			];

			$socket = stream_socket_client("tcp://websocket:8081", $errno, $errstr, 5);
			if (!$socket) {
				error_log("Erreur connection socket: $errstr ($errno)");
			} else {
				$msg = json_encode($data);
				$length = strlen($msg);
			
				fwrite($socket, pack('J', $length) . $msg);
				fclose($socket);
			}
		} else {
			die_error(404, ["message" => "Conversation does not exist"]);
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>