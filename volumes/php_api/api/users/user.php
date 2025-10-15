<?php
	// new path of /api/users/<username> : /api/users/user?username=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['username'])) 
		die_error(400);

	try {
		$stmt = $conn->prepare("SELECT id, username, remove_at IS NOT NULL,
				(SELECT COUNT(1) FROM relationship WHERE targetId = users.id) AS nb_followers, 
				(SELECT COUNT(1) FROM relationship WHERE userId = users.id) AS nb_following,
				EXISTS(SELECT 1 FROM relationship WHERE userId = ? AND targetId = users.id AND state = 0) AS following,
				(SELECT COUNT(1) FROM post WHERE authorId = users.id) AS nb_post 
				FROM users WHERE username = ?;");
		$stmt->bind_param('is', $USERID, $_GET['username']);
		$stmt->execute();
		$result = $stmt->get_result();
		if ($result->num_rows > 0) {
			$row = $result->fetch_row();
			$stmt->close();
			echo json_encode([
				"userId" => $row[0],
				"username" => $row[1],
				"disabled" => $row[2],
				"nb_followers" => $row[3],
				"nb_following" => $row[4],
				"following" => $row[5],
				"nb_post" => $row[6],
			]);
		} else {
			$stmt->close();
			die_error(404, ["message" => "User not found"]); // todo check result correctly
		}
	} catch (mysqli_sql_exception $e) {
		error_log($e);
		die_error(500);
	}
	?>