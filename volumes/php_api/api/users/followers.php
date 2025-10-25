<?php
	// new path of /api/users/<user_id>/followers/<page> : /api/users/followers?user_id=?page=

	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['user_id']) || !ctype_digit($_GET['user_id'])
		|| !isset($_GET['page']) || !ctype_digit($_GET['page']))
		die_error(400);

	$target = intval($_GET['user_id']);
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');
	if ($page_size === false)
		$page_size = 10;
	else
		$page_size = intval($page_size);


	// todo return if current user is following

	try {
		$stmt = $conn->prepare("SELECT 
				users.id AS id,
				users.username AS username,
				remove_at is not NULL AS disabled,
				EXISTS(SELECT 1 FROM relationship r WHERE r.userId = ? AND r.targetId = users.id AND r.state = 0) AS following
				FROM relationship
				JOIN users ON users.id = relationship.userId
				WHERE relationship.targetId = ? AND relationship.state = 0
				ORDER BY id DESC
				LIMIT ? OFFSET ?;");
		$offset = $page * $page_size;
		$stmt->bind_param('iiii', $USERID, $target, $page_size, $offset);
		$stmt->execute();
		$result = $stmt->get_result();
		$result_arr = $result->fetch_all(MYSQLI_ASSOC);
		$stmt->close();
		echo json_encode($result_arr);
	} catch (mysqli_sql_exception $e) {
		error_log($e->getMessage());
		die_error(500);
	}
	?>