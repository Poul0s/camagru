<?php
	// new path of /api/getFollowSuggestions : /api/getFollowSuggestions
	require '../auth/log_user.php';
	require_once '../utils/die_error.php';

	try {
		$stmt = $conn->prepare("SELECT username,
				users.id AS id,
				COUNT(r1.targetId) AS nb_followed_by_following
				FROM users
					JOIN relationship r1 ON r1.targetId = users.id
					JOIN relationship r2 ON r2.targetId = r1.userId
				WHERE r2.userId = ?
				AND r2.state = 0
				AND r1.state = 0
				AND users.id NOT IN (SELECT targetId FROM relationship WHERE userId = ?)
				AND users.id != ?
				AND users.remove_at is NULL
				GROUP BY username
				HAVING nb_followed_by_following > 0
				ORDER BY nb_followed_by_following DESC;");
		$stmt->bind_param("iii", $USERID, $USERID, $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		if ($result->num_rows == 0) {
			$stmt->close();
			$stmt = $conn->prepare("SELECT username, id
			FROM users
			WHERE id NOT IN (SELECT targetId FROM relationship WHERE userId = ?)
				AND id != ?
				AND remove_at is NULL
			ORDER BY (SELECT COUNT(*) FROM relationship WHERE targetId = users.id AND state = 0) DESC
			LIMIT 10;");
			$stmt->bind_param("ii", $USERID, $USERID);
			$stmt->execute();
			$result = $stmt->get_result();
		}
		echo json_encode(["suggestions" => $result->fetch_all(MYSQLI_ASSOC)]);
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		error_log($e);
		die_error(500);
	}
	?>