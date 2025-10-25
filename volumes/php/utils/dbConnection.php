<?php
	if ( ! isset($conn) || $conn->connect_error || ! $conn->ping()) {
		$db_host = "mariadb";
		$db_username = getenv("MARIADB_USER");
		$db_password = getenv("MARIADB_PASSWORD");
	
	
		$conn = new mysqli($db_host, $db_username, $db_password);
		$conn->select_db(getenv("MARIADB_DATABASE"));
	
		if ($conn->connect_error) {
			echo "<img src='https://media3.giphy.com/media/v1.Y2lkPTc5MGI3NjExM3l5ejVubzZxYXcwYnk4YjJ0Nmk4M3I0dXNid3p5b281bmdvZ3hhbiZlcD12MV9pbnRlcm5hbF9naWZfYnlfaWQmY3Q9Zw/7kyWoqTue3po4/giphy.gif'/>";
			echo "<br/>";
			echo "Critical server error. Please try again later.";
			header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal Server Error', true, 500);
			die();
		}
	} 
?>