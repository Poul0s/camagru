<?php

	// new path of /api/messages/conversation/<convNb>/messages/<page> : /api/messages/get_messages?convId=&page=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';
	
	if (!isset($_GET['convId']) || !ctype_digit($_GET['convId']) 
		|| !isset($_GET['page']) || !ctype_digit($_GET['page']))
		die_error(400);
	
	$convId = intval($_GET['convId']);
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');

	try {
		$stmt = $conn->prepare("SELECT msg.id AS id,
				msg.authorId AS authorId,
				msg.content AS content
				FROM conversation_message msg
				JOIN conversation_member member
				ON member.convId = msg.convId
				WHERE msg.convId = ?
				AND member.userId = msg.authorId" 
				. (isset($_GET['maxMsgId']) && ctype_digit($_GET['maxMsgId']) ? " AND msg.id < ?" : "") . "
				GROUP BY msg.id
				ORDER BY msg.id DESC
				LIMIT ? OFFSET ?;");
		$offset = $page * $page_size;
		if (isset($_GET['maxMsgId']) && ctype_digit($_GET['maxMsgId'])) {
			$maxMsgId = intval($_GET['maxMsgId']);
			$stmt->bind_param("iiii", $convId, $maxMsgId, $page_size, $offset);
		} else {
			$stmt->bind_param("iii", $convId, $page_size, $offset);
		}
		$stmt->execute();
		$result = $stmt->get_result();
		echo json_encode($result->fetch_all(MYSQLI_ASSOC));
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>