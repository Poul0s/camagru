<?php
	require_once '../../utils/die_error.php';
	
	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);
	
	require '../../auth/log_user.php';

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data) || !isset($data['picture']))
		die_error(400);

	include '../../utils/imagecreatefromdataurl.php';

	$picture = imagecreatefromdataurl($data['picture']);

	if ($picture === false)
		die_error(400, ["message" => "Bad image format"]);
	
	$imageSizeX = imagesx($picture);
	$imageSizeY = imagesy($picture);

	if ($imageSizeX !== $imageSizeY || $imageSizeX > 4000) {
		$newPicture = imagecreatetruecolor(2000, 2000);
		if ($newPicture === false)
			die_error(500, ["message" => "Failed to create image"]);
		imagecopyresized($newPicture, $picture, 0, 0, 0, 0, 2000, 2000, $imageSizeX, $imageSizeY);
		$picture = $newPicture;
	}

	$path = "/media/user-content/profile_picture/$USERID.png";
	$success = imagepng($picture, $path);
	if (!$success)
		die_error(500, ["message" => "Failed to save picture"]);
	chmod($path, 0664);

	echo json_encode(["success" => true]);

	?>