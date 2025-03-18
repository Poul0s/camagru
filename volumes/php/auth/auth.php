<?php
	function loggedIn( $username, $userId, $admin ) {
		if (!session_id()) {
			session_start();
		}

		$_SESSION["userId"] = $userId;
		$_SESSION["username"] = $username;
		$_SESSION["admin"] = $admin;
		// todo add date for:
			/// api: remove from db after 30 days
			/// php: regenerate and readd db if 30 days passed
		session_regenerate_id();
		include '../utils/dbConnection.php';
		$stmt = $conn->prepare("INSERT INTO sessions (userId, sessionId) VALUES (?, ?);");
		$sessionId = session_id();
		$stmt->bind_param("ss", $userId, $sessionId);
		$stmt->execute();
		$stmt->close();
	}

	function loggedOut() {
		if (!session_id())
			return false;

		include '../utils/dbConnection.php';
		$stmt = $conn->prepare("DELETE FROM sessions WHERE sessionId = ?;");
		$sessionId = session_id();
		$stmt->bind_param("s", $sessionId);
		$stmt->execute();
		$stmt->close();
		$conn->close();

		session_unset();
		session_destroy();
	}
	?>