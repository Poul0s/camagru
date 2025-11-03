<?php

	$db_host = "mariadb";
	$db_username = getenv("MARIADB_USER");
	$db_password = getenv("MARIADB_PASSWORD");

	$nb_attempt = 0;
	$max_attempt = 5;
	$delay = 3;

	while ($nb_attempt < $max_attempt) {
		$nb_attempt++;

		try {
			$conn = new mysqli($db_host, $db_username, $db_password);
			break;
		} catch (mysqli_sql_exception $e) {
			// echo "Attempt $nb_attempt: connection to DB failed. Retrying in $delay seconds...\n";
			sleep($delay);
		}
	}

	if (!isset($conn) || $conn->connect_error)
		die();
		// die("Failed to clean accounts : connection to DB failed.");

	$conn->select_db(getenv("MARIADB_DATABASE"));

	// echo "Start cleaning removed accounts\n";

	$stmt = $conn->prepare("SELECT id FROM users WHERE remove_at <= NOW()");
	$stmt->execute();
	$result = $stmt->get_result();
	$accs = $result->fetch_all();
	
	$result->close();
	$stmt->close();

	foreach ($accs as $acc) {
		$userId = $acc[0];

		// fetch all posts and remove post image
		$stmt = $conn->prepare("SELECT imagePath FROM post WHERE authorId = ?;");
		$stmt->bind_param("i", $userId);
		$stmt->execute();
		$result = $stmt->get_result();
		$posts = $result->fetch_all();
		$result->close();
		$stmt->close();
		foreach ($posts as $post) {
			$root = "/media/user-content/posts_picture/";
			$path = $root . $post[0];
			unlink($path);
			// echo "Post image " . $path . " removed.\n";
		}

		unlink("/media/user-content/profile_picture/" . $userId . ".png");
		// echo unlink("/media/user-content/profile_picture/" . $userId . ".png") ? "Profile picture for user " . $userId . " removed.\n" : "No profile picture for user " . $userId . ".\n";

		$stmt = $conn->prepare("DELETE FROM users WHERE id = ?;");
		$stmt->bind_param("i", $userId);
		$stmt->execute();
		$stmt->close();
		// echo "Acc " . $userId . " removed.\n";
	}
	// echo "Removed " . count($accs) . " accounts.\n";

	?>