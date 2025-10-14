<?php
	require_once __DIR__.'/../auth/SessionHandler.php';
	session_start();
	if (!isset($_SESSION["userId"])) {
		header("Location: /auth/login.php?next=" . $_SERVER['REQUEST_URI']);
		die();
	}
?>