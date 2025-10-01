<?php
	// /api/users/getUsername?userid=
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';

	if (!isset($_GET['userid'])) 
		die_error(400);

	try {
		$stmt = $conn->prepare("SELECT id, username FROM users WHERE id = ?;");
		$stmt->bind_param('i', $_GET['userid']);
		$stmt->execute();
		$result = $stmt->get_result();
		if ($result->num_rows > 0) {
			$row = $result->fetch_row();
			$stmt->close();
			echo json_encode([
				"userId" => $row[0],
				"username" => $row[1],
			]);
		} else {
			$stmt->close();
			die_error(404, ["message" => "User not found"]); // todo check result correctly
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500);
	}
	?>