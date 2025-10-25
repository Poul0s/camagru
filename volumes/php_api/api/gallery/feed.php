<?php

	require_once '../../utils/die_error.php';

	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
	die_error(400, ['message' => 'Invalid request method']);
	
	require '../../auth/log_user.php';

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data) || !isset($data['blacklist']) || !is_array($data['blacklist']))
		die_error(400);

	$blacklistIds = "";
	foreach ($data['blacklist'] as $id) {
		if (!is_int($id))
			die_error(400);
		$blacklistIds .= intval($id) . ",";
	}
	$blacklistIds = rtrim($blacklistIds, ",");

	try {
		$stmt = $conn->prepare(
			"SELECT 
			post.id AS id,
			post.authorId AS authorId,
			post.imagePath AS imagePath,
			post.description AS description,
			users.username AS authorUsername,
			(SELECT COUNT(*) FROM post_like WHERE post_like.postId = post.id) AS likesCount,
			EXISTS(SELECT 1 FROM post_like WHERE userId = ? AND postId = post.id LIMIT 1) AS liked,
			(SELECT COUNT(*) FROM post_comment WHERE post_comment.postId = post.id) AS commentsCount
			FROM post
			JOIN users ON post.authorId = users.id
			WHERE disabled = 0" .
			($blacklistIds === "" ? "" : "
			AND post.id NOT IN ($blacklistIds) ") . "
			AND EXISTS(SELECT 1 FROM relationship WHERE userId = ? AND targetId = post.authorId AND state = 0)
			AND NOT EXISTS(SELECT 1 FROM post_view WHERE userId = ? AND postId = post.id)
			ORDER BY id DESC LIMIT 5;"
		);
		$stmt->bind_param("iii", $USERID, $USERID, $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		echo json_encode($result->fetch_all(MYSQLI_ASSOC));
		$stmt->close();
	} catch (mysqli_sql_exception $e) {
		error_log($e->getMessage());
		die_error(500);
	}
	

	?>