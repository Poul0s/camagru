<?php
	// new path of /api/users/<iser_id>/follow : /api/users/follow?user_id=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['user_id']) || !ctype_digit($_GET['user_id']))
		die_error(400);
	$target = intval($_GET['user_id']);
	if ($target === $USERID)
		die_error(403, ["message" => "Cannot follow yourself"]);


	try {
		$stmt = $conn->prepare("SELECT 1 FROM relationship WHERE userId = ? AND targetId = ? AND state = 1;");
		$stmt->bind_param('ii', $target, $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		if ($result->num_rows > 0) {
			$stmt->close();
			die_error(403, ['message' => 'Cannot follow this user']);
		} else {
			$relation = null;
			
			$stmt = $conn->prepare("SELECT id, state FROM relationship WHERE userId = ? AND targetId = ?;");
			$stmt->bind_param('ii', $USERID, $target);
			$stmt->execute();
			$result = $stmt->get_result();
			if ($result->num_rows > 0)
				$relation = $result->fetch_row();
			$stmt->close();

			$success = true;
			if ($relation === null) {
				$stmt = $conn->prepare("INSERT INTO relationship (userId, targetId, state) VALUES (?, ?, 0);");
				$stmt->bind_param('ii', $USERID, $target);
				$stmt->execute();
				$success = $stmt->affected_rows > 0;
				$stmt->close();
			} else if ($relation[1] !== 0) {
				$stmt = $conn->prepare("UPDATE relationship SET state = 0 WHERE id = ?;");
				$stmt->bind_param('i', $relation[0]);
				$stmt->execute();
				$success = $stmt->affected_rows > 0;
				$stmt->close();
			}
			echo json_encode([
				"success" => $success
			]);
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>