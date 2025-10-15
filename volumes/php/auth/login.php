<?php
	include '../utils/redirectNext.php';
	require_once './SessionHandler.php';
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

		require_once '../utils/dbConnection.php';
		$stmt = $conn->prepare("SELECT id, username, admin, 2fa_token, remove_at IS NOT NULL FROM users WHERE username = ? AND password = SHA2(?, 512) LIMIT 1;");
		$_POST["password"] = getenv("SERVER_SALT") . $_POST["password"];
		$stmt->bind_param("ss", $_POST["username"], $_POST["password"]);

		$stmt->execute();
		$res = $stmt->get_result();
		if ($res->num_rows > 0) {
			$row = $res->fetch_row();
			if ($row[4] == "1") {
				$PASSWORD_ERR = "Invalid username or password";
				// todo reactivation page
			} else {
				if ($row[3] != null) {
					$_SESSION["WAIT_TOTP_USERNAME"] = $row[1];
					$_SESSION["WAIT_TOTP_USERID"] = $row[0];
					$_SESSION["WAIT_TOTP_USERADMIN"] = $row[2];
					$_SESSION["WAIT_TOTP_START"] = time();
					$stmt->close();
					if (isset($_GET["next"]))
						header("Location: /auth/2fa.php?next=" . $_GET["next"]);
					else
						header("Location: /auth/2fa.php");
					die();
				}
	
				include 'auth.php';
				loggedIn($row[1], $row[0], $row[2]);
				$stmt->close();
				redirectNext();
				die();
			}
		} else {
			$PASSWORD_ERR = "Invalid username or password";
		}


		$stmt->close();
	}
	?>

<!DOCTYPE html>
<html>
	<head>
		<?php include('../components/head.php'); ?>
		<link rel="stylesheet" href="/styles/login.css">
	</head>
	<body>
		<?php include('../components/popupNotification.php'); ?>
		<div id="logo-container" class="container">
			<a id="logo" href="/"></a>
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
				<span class="link-sep">•</span>
				<a href="/auth/resetPassword.php" class="other-method">I have forgotten my password</a>
				<br/>
				<button type="submit">Login</button>
			</form>
		</div>


		<script src="/script/redirectWithNext.js"></script>
	</body>
</html>