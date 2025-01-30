<?php
	include '../utils/redirectNext.php';
	session_start();
	if (isset($_SESSION["userId"])) {
		redirectNext();
		die();
	}


	if ($_SERVER['REQUEST_METHOD'] == "POST") {
		if (!isset($_POST["username"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}
		if (!isset($_POST["password"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}

		include '../utils/dbConnection.php';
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
			$stmt->close();
			$conn->close();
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
		<?php include('../utils/header.php'); ?>
		<link rel="stylesheet" href="/styles/login.css">
	</head>
	<body>
		<div id="logo-container" class="container">
			<div id="logo"></div>
		</div>
		<div id="form-container" class="container">
			<form method="post" class="centerize">
				<h1 id="form-title">Sign In</h1>
				<input name="username" type="text" placeholder="Enter username"/>
				<p class="input-err"><?php
					if (isset($USERNAME_ERR)) {
						echo $USERNAME_ERR;
					}
				?></p>
				<div class="input-sep"></div>
				<input name="password" type="password" autocomplete="current-password" placeholder="Enter password"/>
				<p class="input-err"><?php
					if (isset($PASSWORD_ERR)) {
						echo $PASSWORD_ERR;
					}
				?></p>
				<div class="input-sep"></div>
				<a href="/auth/register.php" class="other-method">Register</a>
				<br/>
				<button type="submit">Login</button>
			</form>
		</div>


		<script src="/redirectWithNext.js"></script>
	</body>
</html>