<?php
	include '../utils/checkConnected.php';
	include '../utils/addPopupNotification.php';
	include './auth.php';

	loggedOut();
	addPopupNotification("You are now logged out.", 2);
	header("Location: /auth/login.php");
	die();
	?>