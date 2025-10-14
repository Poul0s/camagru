<?php
	function addPopupNotification($message, $type = 0) {
		if (!session_id()) {
			require_once __DIR__.'/../auth/SessionHandler.php';
			session_start();
		}
		if (!isset($_SESSION['popup'])) {
			$_SESSION['popup'] = [];
		}
		$_SESSION['popup'][] = [$message, $type];
	}
	?>