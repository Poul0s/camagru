<?php
	// new path of /api/messages/create_conversation/<userId> : /api/messages/create_conversation?userId=

	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';


	if (!isset($_GET['userId']) || !ctype_digit($_GET['userId']))
		die_error(400);

	$target = intval($_GET['userId']);

	if ($target === $USERID)
		die_error(401, ['message' => 'Cannot start a conversation with yourself']);

	$stmt = $conn->prepare('SELECT 1 FROM users WHERE id = ? AND remove_at is NULL;');
	$stmt->bind_param('i', $target);
	$stmt->execute();
	$exist = $stmt->get_result()->num_rows;
	$stmt->close();
	if ($exist === 0)
		die_error(404, ['message'=> 'User doesnt exist']);

	require 'f_GetConvByUser.php';

	$conv = GetConvByUser($USERID, $target);
	$convId = null;

	if ($conv === null) {
		try {
			$stmt = $conn->prepare('INSERT INTO conversation () VALUES ();');
			$stmt->execute();
			$convId = $stmt->insert_id;
			$stmt->close();
			$stmt = $conn->prepare('INSERT INTO conversation_member (convId, userId) VALUES (?, ?), (?, ?);');
			$stmt->bind_param('iiii', $convId, $USERID, $convId, $target);
			$stmt->execute();
			$stmt->close();
		} catch (mysqli_sql_exception $e) {
			die_error(500);
		}
	} else {
		$convId = $conv[0];
	}

	echo json_encode(['id' => $convId]);
	?>