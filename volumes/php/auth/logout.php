<?php
	include '../utils/checkConnected.php';

	session_unset();
	session_destroy();
	header("Location: /auth/login.php");
	die();
	?>