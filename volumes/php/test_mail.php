<?php
	die("");

	
	include 'utils/send_mail.php';

	$params = array(
		'{username}' => 'user',
		'{reset_link}' => 'google.com',
		'{link_duration}' => '15'
	);

	send_mail('therealthunlos@gmail.com', 'reset_password_mail', $params);

	echo 'test';
	?>