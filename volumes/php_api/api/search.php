<?php
	// new path of /api/search/<username>/<page> : /api/search?username=&page=
	require '../auth/log_user.php';
	require_once '../utils/die_error.php';


	if (!isset($_GET['username'])
		|| !isset($_GET['page']) || !ctype_digit($_GET['page']))
		die_error(400);
	
	$username = $_GET['username'];
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');
	if ($page_size === false)
		$page_size = 10;
	else
		$page_size = intval($page_size);

	try {
		$stmt = $conn->prepare("SELECT username,
				id,
				LEVENSHTEIN(?, username) AS search_dist,
				EXISTS(SELECT 1 FROM relationship WHERE userId = ? AND targetId = users.id AND state = 0) AS following
				FROM users
				WHERE remove_at is NULL AND LEVENSHTEIN(?, username) <= 0.7 * CHAR_LENGTH(username)
				ORDER BY following DESC, search_dist ASC
				LIMIT ? OFFSET ?;
		");
		$offset = $page * $page_size;
		$stmt->bind_param("sisii", $username, $USERID, $username, $page_size, $offset);
		$stmt->execute();
		# todo order also by already following and common follow
		$result = $stmt->get_result();
		echo json_encode($result->fetch_all(MYSQLI_ASSOC));
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		error_log("". $e->getMessage());
		die_error(500);
	}
	?>