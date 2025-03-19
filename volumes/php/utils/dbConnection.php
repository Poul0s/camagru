<?php
	if ( ! isset($conn) || $conn->connect_error || ! $conn->ping()) {
		$db_host = "mariadb";
		$db_username = getenv("MARIADB_USER");
		$db_password = getenv("MARIADB_PASSWORD");
	
	
		$conn = new mysqli($db_host, $db_username, $db_password);
		$conn->select_db(getenv("MARIADB_DATABASE"));
	
		if ($conn->connect_error) {
			// todo error page
			error_log(message: $conn->connect_error);
			header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal Server Error', true, 500);
			die();
		}
	} 
?>