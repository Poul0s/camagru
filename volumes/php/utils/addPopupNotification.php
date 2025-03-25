<?php
	function addPopupNotification($message, $type = 0) {
		if (!session_id()) {
			session_start();
		}
		if (!isset($_SESSION['popup'])) {
			$_SESSION['popup'] = [];
		}
		$_SESSION['popup'][] = [$message, $type];
	}
	?>