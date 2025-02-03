<?php
	include 'utils/checkConnected.php';

	include 'utils/api.php';

	$params = array(
		'email'=> 'therealthunlos@gmail.com',
		'username'=> 'thunlos'
	);
	$res = fetchAPI('verify-mail', 'POST', $params);
	$data = json_encode($res, 1);
	
	error_log($data);
	?>