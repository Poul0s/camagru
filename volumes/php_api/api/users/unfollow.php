<?php
	// new path of /api/users/<iser_id>/unfollow : /api/users/unfollow?user_id=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['user_id']) || !ctype_digit($_GET['user_id']))
	die_error(400);
	$target = intval($_GET['user_id']);
	if ($target === $USERID)
		die_error(403, ["message" => "Cannot unfollow yourself"]);


	try {
		$stmt = $conn->prepare("DELETE FROM relationship WHERE userId = ? AND targetId = ?;");
		$stmt->bind_param('ii', $USERID, $target);
		$stmt->execute();
		$stmt->close();
		echo json_encode([
			"success" => true
		]);
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>