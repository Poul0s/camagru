<?php
	require_once '../utils/die_error.php';
	
	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);
	
	require '../auth/log_user.php';

	if (!$USERACCOUNTCONFIRMED) {
		die_error(401, ['message' => 'You must verify your email before start posting.']);
	}

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);


	if (!is_array($data) || !isset($data['picture'])
		|| !isset($data['description']) || !is_string($data['description']))
		die_error(400);

	if (strlen($data['description']) > getenv('COMMENT_MAX_SIZE'))
		die_error(400, ["message" => "Description too long"]);

	include '../utils/imagecreatefromdataurl.php';
	

	$picture = imagecreatefromdataurl($data['picture']);
	if ($picture === false)
		die_error(400, ["message" => "Bad image format"]);
	$imageSize = imagesx($picture);

	if ($imageSize !== imagesy($picture) || $imageSize > 4000) {
		$imageSize = 2000;
		$baseImage = imagecreatetruecolor($imageSize, $imageSize);
		if ($baseImage === false)
			die_error(500, ["message" => "Failed to create image"]);
		require '../utils/imagecopycover.php';
		imagecopycover($baseImage, $picture, $imageSize, $imageSize, imagesx($picture), imagesy($picture));
		imagedestroy($picture);
	} else {
		$baseImage = $picture;
	}
	if (isset($data['background'])) {
		$backgroundImage = imagecreatefrompng("/media/static/filters/" . $data['background'] . ".png");
		if ($backgroundImage === false)
			die_error(400, ["message" => "Bad background image format"]);
		imagecopyresized($baseImage, $backgroundImage, 0, 0, 0, 0, $imageSize, $imageSize, imagesx($backgroundImage), imagesy($backgroundImage));
	}

	if (isset($data['addedFilters'])) {
		if (!is_array($data['addedFilters']))
			die_error(400);
		foreach ($data['addedFilters'] as $key => $value) {
			if (!is_array($value) || !isset($value['img'])
				|| !isset($value['x']) || (gettype($value['x']) !== "double" && gettype($value['x']) !== "integer")
				|| !isset($value['y']) || (gettype($value['y']) !== "double" && gettype($value['y']) !== "integer")
				|| !isset($value['sizex']) || (gettype($value['sizex']) !== "double" && gettype($value['sizex']) !== "integer") || $value['sizex'] < 0 || $value['sizex'] > 1
				|| !isset($value['sizey']) || (gettype($value['sizey']) !== "double" && gettype($value['sizey']) !== "integer") || $value['sizey'] < 0 || $value['sizey'] > 1)
				die_error(400, ["message" => "Missing or wrong filter property values"]);

			$filter = imagecreatefrompng("/media/static/filters/" . $value['img'] . ".png");
			if ($filter === false)
				die_error(400, ["message" => "Bad filter image format"]);
			imagecopyresized($baseImage, $filter, $imageSize * $value['x'], $imageSize * $value['y'], 0, 0, $imageSize * $value['sizex'], $imageSize * $value['sizey'], imagesx($filter), imagesy($filter));
		}
	}

	function generateRandomFilename($path = "", $ext = "txt") {
		$ret = null;
		do {
			$bytes = random_bytes(16); // hex size -> 32
			$ret = bin2hex($bytes) . ".$ext";
		} while (file_exists($path . $ret));
		return $ret;
	}

	$path = "/media/user-content/posts_picture/";
	$filename = generateRandomFilename($path, "png");
	$success = imagepng($baseImage, $path . $filename);
	if (!$success)
		die_error(500, ["message" => "Failed to save picture"]);
	
	try {
		$stmt = $conn->prepare("INSERT INTO post (authorId, imagePath, description) VALUES (?, ?, ?)");
		$stmt->bind_param("iss", $USERID, $filename, $data['description']);
		$stmt->execute();
		$id = $stmt->insert_id;
		$stmt->close();
		echo json_encode(["id" => $id]);
	} catch (mysqli_sql_exception $e) {
		unlink($path . $filename);
		die_error(500);
	}

	fastcgi_finish_request(); // release client
	// Notify followers
	try {
		$stmt = $conn->prepare("SELECT relationship.userId, users.username, users.email FROM relationship JOIN users ON users.id = relationship.userId WHERE relationship.targetId = ? AND relationship.state = 0 AND users.allow_post_email = 1;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$followersNotif = $result->fetch_all();
		$stmt->close();
		require '../utils/send_mail.php';
		$mailData = array(
			"{username}" => "",
			"{author_username}" => htmlspecialchars($USERUSERNAME),
			"{post_link}" => 'https://' . $_SERVER['HTTP_HOST'] . '/profil.php?username=' . htmlspecialchars($USERUSERNAME) . '&postId=' . $id
		);

		foreach ($followersNotif as $follower) {
			$mailData["{username}"] = htmlspecialchars($follower[1]);
			MailSender::SendMail($follower[2], 'new_post_notification', $mailData);
		}
	} catch (mysqli_sql_exception $e) {
		fwrite(STDOUT, "Failed to notify followers: " . $e->getMessage() . "\n");
		die();
	}



	?>