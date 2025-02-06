<?php
	include '../utils/checkConnected.php';
	include './auth.php';

	loggedOut();
	header("Location: /auth/login.php");
	die();
	?>