<?php
	// todo check if password changed or check if session is still in db (remove all sessions from db when password changed)
	session_start();
	if (!isset($_SESSION["userId"])) {
		header("Location: /auth/login.php?next=" . $_SERVER['REQUEST_URI']);
		die();
	}
?>