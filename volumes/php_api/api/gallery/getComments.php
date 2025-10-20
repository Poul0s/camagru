<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	
	if (!isset($_GET['postId']) || !ctype_digit($_GET['postId']) 
		|| !isset($_GET['page']) || !ctype_digit($_GET['page']))
		die_error(400);

	$postId = intval($_GET['postId']);
	$page = intval($_GET['page']);
	$page_size = getenv('API_PAGES_SIZE');

	try {
		$stmt = $conn->prepare("SELECT comment.id AS id,
				comment.authorId AS authorId,
				comment.content AS content,
				user.username AS authorUsername
				FROM post_comment comment
				JOIN users user
				ON user.id = comment.authorId
				WHERE comment.postId = ?
				ORDER BY comment.id ASC
				LIMIT ? OFFSET ?;");
		$offset = $page * $page_size;
		$stmt->bind_param("iii", $postId, $page_size, $offset);
		$stmt->execute();
		$result = $stmt->get_result();
		# todo set last msg read
		echo json_encode($result->fetch_all(MYSQLI_ASSOC));
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
			// {id, authorId, authorUsername, content}
	die(404);
	?>