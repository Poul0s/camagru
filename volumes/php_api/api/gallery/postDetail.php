<?php
	
	// /api/gallery/postDetail?postId=
	require '../../auth/try_log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['postId']) || !ctype_digit($_GET['postId']))
		die_error(400);

	$postId = intval($_GET['postId']);

	try {
		$query = "SELECT post.id AS postId,
									post.imagePath AS imagePath,
									post.authorId AS authorId,
									post.description AS description,
									users.username AS authorUsername,
									(SELECT COUNT(1) FROM post_like WHERE postId = post.id) AS nbLikes,
									users.remove_at IS NOT NULL AS authorDisabled";
		if (isset($USERID)) {
			$query .= ", EXISTS(SELECT 1 FROM relationship WHERE userId = ? AND targetId = users.id AND state = 0) AS followingAuthor";
			$query .= ", EXISTS(SELECT 1 FROM post_like WHERE userId = ? AND postId = post.id) AS liked";

		}
		$query .= " FROM post
								LEFT JOIN users
								ON users.id = post.authorId
								WHERE post.id = ?;";
		$stmt = $conn->prepare($query);
		if (isset($USERID))
			$stmt->bind_param("iii", $USERID, $USERID, $postId);
		else
			$stmt->bind_param("i", $postId);
		$stmt->execute();
		$result = $stmt->get_result();
		$postData = $result->fetch_assoc();
		$stmt->close();
		if (!$postData)
			die_error(404);

		echo json_encode($postData);
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>