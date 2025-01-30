<?php
	// todo check if password changed
	session_start();
	if (!isset($_SESSION["userId"])) {
		header("Location: /auth/login.php?next=" . $_SERVER['REQUEST_URI']);
		die();
	}
?>