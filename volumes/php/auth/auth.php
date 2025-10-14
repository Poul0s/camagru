<?php
	function loggedIn( $username, $userId, $admin ) {
		if (!session_id()) {
			require_once './SessionHandler.php';
			session_start();
		}

		session_regenerate_id(true);
		
		$_SESSION["userId"] = $userId;
		$_SESSION["username"] = $username;
		$_SESSION["admin"] = $admin;
	}

	function loggedOut() {
		if (!session_id())
			return false;

		session_unset();
		session_destroy();
	}
	?>