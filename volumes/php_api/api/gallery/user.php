<?php
	// /api/gallery/user?user_id=<user_id>&page=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['page']) || !ctype_digit($_GET['page'])
		|| !isset($_GET['user_id']) || !ctype_digit($_GET['user_id']))
		die_error(400);
	
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');
	$user_id = intval($_GET['user_id']);

	try {
		$stmt = $conn->prepare("SELECT id, imagePath
								FROM post
								WHERE disabled = 0 AND authorId = ?
								ORDER BY id DESC
								LIMIT ? OFFSET ?;");
		$offset = $page * $page_size;
		$stmt->bind_param("iii", $user_id, $page_size, $offset);
		$stmt->execute();
		$result = $stmt->get_result();
		echo json_encode($result->fetch_all(MYSQLI_ASSOC));
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		error_log($e->getMessage());
		die_error(500);
	}

	?>