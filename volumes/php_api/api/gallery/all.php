<?php
	// /api/gallery/all?page=
	if (isset($_COOKIE['PHPSESSID'])) {
		require '../../auth/log_user.php';
	}
	require_once '../../utils/die_error.php';
	require_once '../../utils/dbConnection.php';

	if (!isset($_GET['page']) || !ctype_digit($_GET['page']))
		die_error(400);
	
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');

	try {
		$stmt = $conn->prepare("SELECT id, imagePath
								FROM post
								ORDER BY id DESC
								LIMIT ? OFFSET ?;");
		$offset = $page * $page_size;
		$stmt->bind_param("ii", $page_size, $offset);
		$stmt->execute();
		$result = $stmt->get_result();
		echo json_encode($result->fetch_all(MYSQLI_ASSOC));
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}

	?>