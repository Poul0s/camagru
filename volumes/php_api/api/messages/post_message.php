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

	if ($data['content'] === '')
		die_error(401, ['message' => 'Message cannot be empty']);
	if (strlen($data['content']) > getenv('MESSAGE_MAX_SIZE'))
		die_error(401, ['message' => 'Message too long']);
	
	try {
		$stmt = $conn->prepare("SELECT member.userId, users.email, users.allow_message_email, users.username
									   FROM conversation_member member
									   JOIN users ON member.userId = users.id
									   WHERE convId = ? AND users.remove_at IS NULL;");
		$stmt->bind_param("i", $data["convId"]);
		$stmt->execute();
		
		$members = array();
		$result = $stmt->get_result();
		$result = $result->fetch_all();
		$members = array_map(fn($row) => $row[0], $result);
		$authorUsername = null;
		foreach ($result as $row) {
			if ($row[0] === $USERID) {
				$authorUsername = $row[3];
				break;
			}
		}

		$stmt->close();
		if ($authorUsername !== null) {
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
				error_log("Failed to connect to WebSocket: $errstr ($errno)\n");
			} else {
				$msg = json_encode($data);
				$length = strlen($msg);
				
				fwrite($socket, pack('J', $length) . $msg);
				$online_clients = [];

				$s_data = fread($socket, 8);
				if ($s_data) {

					$lengthBytes = array_values(unpack('C*', $s_data));
					$length = 0;
					for ($i = 0; $i < 8; $i++)
						$length = ($length << 8) + $lengthBytes[$i];
	
					$s_data = fread($socket, $length);
					if ($s_data) {
						$online_clients = json_decode($s_data, false);
					}
				}
				fclose($socket);

				foreach ($result as $memberData) {
					if ($memberData[0] != $USERID && !in_array($memberData[0], $online_clients)
						&& $memberData[2]) {
						// send email
						require_once '../../utils/send_mail.php';
						$to = $memberData[1];
						$mail_data = array(
							"{username}" => htmlspecialchars($memberData[3]),
							"{sender_username}" => htmlspecialchars($authorUsername),
							"{message_content}" => htmlspecialchars($data['content'])
						);
						MailSender::SendMail($to, "message_notification", $mail_data);
					}
				}
			}
		} else {
			die_error(404, ["message" => "Conversation does not exist"]);
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>