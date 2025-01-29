<?php
	include 'utils/redirectNext.php';
	session_start();
	if (isset($_SESSION["userId"])) {
		redirectNext();
		die();
	}
?>

<?php
	if ($_SERVER['REQUEST_METHOD'] == "POST") {
		if (!isset($_POST["username"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}
		if (!isset($_POST["password"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}

		include 'utils/dbConnection.php';
		$stmt = $conn->prepare("SELECT id, username FROM users WHERE username = ? AND password = SHA2(?, 512) LIMIT 1;");
		$_POST["password"] = getenv("SERVER_SALT") . $_POST["password"];
		$stmt->bind_param("ss", $_POST["username"], $_POST["password"]);

		$stmt->execute();
		$res = $stmt->get_result();
		if ($res->num_rows > 0) {
			$row = $res->fetch_row();
			$_SESSION["userId"] = $row[0];
			$_SESSION["username"] = $row[1];
			session_regenerate_id();
			redirectNext();
			die();
		} else {
			$PASSWORD_ERR = "Invalid username or password";
		}


		$stmt->close();
		$conn->close();

	}
	?>

<!DOCTYPE html>
<html>
	<head>
	</head>
	<body>
		<form method="post">
			<input name="username" type="text" placeholder="type username"/>
			<p><?php
				if (isset($USERNAME_ERR)) {
					echo $USERNAME_ERR;
				}
			?></p>
			<input name="password" type="password" placeholder="type pwd"/>
			<p><?php
				if (isset($PASSWORD_ERR)) {
					echo $PASSWORD_ERR;
				}
			?></p>
			<a href="/register.php">Register</a>
			<button type="submit">Submit</button>
		</form>
	</body>
</html>