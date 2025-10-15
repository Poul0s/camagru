<?php
	// new path of /api/messages/get_conversations/<page> : /api/messages/get_conversations?page=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';


	if (!isset($_GET['page']) || !ctype_digit($_GET['page']))
		die_error(400);
	
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');
	if ($page_size === false)
		$page_size = 10;
	else
		$page_size = intval($page_size);


	try {
		$result = [];

		$stmt = $conn->prepare("SELECT conversation.id AS id
				FROM conversation
				JOIN conversation_member member
				ON member.convId = conversation.id
				LEFT JOIN conversation_message msg
				ON msg.convId = conversation.id
				WHERE member.userId = ?
				GROUP BY conversation.id
				ORDER BY MAX(msg.id) DESC, conversation.id DESC
				LIMIT ? OFFSET ?;");
		$offset = $page * $page_size;
		$stmt->bind_param("iii", $USERID, $page_size, $offset);
		$stmt->execute();
		$res = $stmt->get_result();
		if ($res->num_rows > 0) {
			$conversations = $res->fetch_all(MYSQLI_ASSOC);
			$stmt->close();
			$convIds = array_column($conversations, 'id');
			$convIdsStr = implode(',', $convIds);
			$stmt = $conn->prepare("SELECT member.convId AS convId,
				 member.userId AS userId,
				 users.username AS username,
				 member.lastMsgRead AS lastMsgRead,
				 users.remove_at IS NOT NULL AS disabled
				 FROM conversation_member member
				 JOIN users
				 ON users.id = member.userId
				 WHERE convId IN ($convIdsStr)
				 ORDER BY FIELD(member.convId, $convIdsStr);");
			$stmt->execute();
			$res = $stmt->get_result();
			$conversationsMembers = $res->fetch_all(MYSQLI_ASSOC);
			
			$current_conv_data = null;
			foreach ($conversationsMembers as $member) {
				if ($current_conv_data !== null && $current_conv_data['convId'] != $member['convId']) {
					$result[] = $current_conv_data;
					$current_conv_data = null;
				}
				if ($current_conv_data === null) {
					$current_conv_data = [
						'convId' => $member['convId'],
						'members' => []
					];
				}
				$current_conv_data['members'][] = [
					"userId" => $member["userId"],
					"username" => $member["username"],
					"lastMsgRead" => $member["lastMsgRead"],
					"disabled" => $member["disabled"],
				];
			}
			if ($current_conv_data !== null) {
				$result[] = $current_conv_data;
			}
		}
		$stmt->close();
		echo json_encode($result);
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>