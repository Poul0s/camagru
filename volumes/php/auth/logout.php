<?php
	include '../utils/checkConnected.php';
	include '../utils/addPopup.php';
	include './auth.php';

	loggedOut();
	addPopup("You are now logged out.", 2);
	header("Location: /auth/login.php");
	die();
	?>