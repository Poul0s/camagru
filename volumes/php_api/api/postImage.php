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


	if (!isset($data['picture'])
		|| !isset($data['description']) || !is_string($data['description']))
		die_error(400);


	$picture = imagecreatefromstring($data['picture']);
	if ($picture === false)
		die_error(400, ["message" => "Bad image format"]);
	$imageSize = imagesx($picture);

	if ($imageSize !== imagesy($picture) || $imageSize > 4000) {
		$imageSize = 2000;
		$baseImage = imagecreatetruecolor($imageSize, $imageSize);
		if ($baseImage === false)
			die_error(500, ["message" => "Failed to create image"]);
		imagecopyresized($baseImage, $picture, 0, 0, 0, 0, $imageSize, $imageSize, imagesx($picture), imagesy($picture));
	} else {
		$baseImage = $picture;
	}
	if (isset($data['background'])) {
		$backgroundImage = imagecreatefrompng("/media/static/filters/" . $data['background']);
		if ($backgroundImage === false)
			die_error(400, ["message" => "Bad background image format"]);
		imagecopyresized($baseImage, $backgroundImage, 0, 0, 0, 0, $imageSize, $imageSize, imagesx($backgroundImage), imagesy($backgroundImage));
	}

	if (isset($data['addedFilters'])) {
		if (!is_array("/media/static/filters/" . $data['addedFilters']))
			die_error(400);
		foreach ($data['addedFilters'] as $key => $value) {
			if (!isset($value['img'])
				|| !isset($value['x']) || (gettype($value['x']) !== "float" && gettype($value['x']) !== "integer")
				|| !isset($value['y']) || (gettype($value['y']) !== "float" && gettype($value['y']) !== "integer")
				|| !isset($value['sizex']) || (gettype($value['sizex']) !== "float" && gettype($value['sizex']) !== "integer") || $value['sizex'] < 0 || $value['sizex'] > 1
				|| !isset($value['sizey']) || (gettype($value['sizey']) !== "float" && gettype($value['sizey']) !== "integer") || $value['sizey'] < 0 || $value['sizey'] > 1)
				die_error(400, ["message" => "Missing or wrong filter property values"]);

			$filter = imagecreatefrompng($value['img']);
			if ($filter === false)
				die_error(400, ["message" => "Bad filter image format"]);
			imagecopyresized($baseImage, $filter, $imageSize * $value['x'], $imageSize * $value['y'], 0, 0, $imageSize * $value['sizex'], $imageSize * $value['sizey'], imagesx($filter), imagesy($filter));
		}
	}

	// todo save img and store bdd


	

	die_error(500, ["message" => "WIP"]);
	?>