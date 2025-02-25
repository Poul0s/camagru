<?php
	include '../utils/checkConnected.php';
	include './auth.php';

	loggedOut();
	// todo notif popup
	header("Location: /auth/login.php");
	die();
	?>