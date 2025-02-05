<?php

if (isset($_GET["token"])) {
		include '../utils/api.php';
		$token = $_GET['token'];
		$params = array(
			'token' => $_GET["token"]
		);
		$res = fetchAPI('confirm-mail', 'POST', $params);
		$data = json_decode($res, 1);
		// todo check res or data null
		if ($data['errorCode']) {
			// todo popup error
		} else {
			// todo popup success
		}
		include '../utils/redirectNext.php';
		redirectNext();
	} else {
		header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad request', true, 400);
	}
	die();
	?>