<?php
	include '../utils/redirectNext.php';
	session_start();
	include '../utils/addPopupNotification.php';

	function removeTotpSessionVariables() {
		unset($_SESSION["WAIT_TOTP_USERNAME"]);
		unset($_SESSION["WAIT_TOTP_USERID"]);
		unset($_SESSION["WAIT_TOTP_USERADMIN"]);
		unset($_SESSION["WAIT_TOTP_START"]);
	}

	function exitErr($error) {
		removeTotpSessionVariables();
		addPopupNotification($error);
		if (isset($_GET["next"]))
			header("Location: /auth/login.php?next=" . $_GET["next"]);
		else
			header("Location: /auth/login.php");
		die();
	}

	if (!isset($_SESSION["WAIT_TOTP_START"]) || time() - $_SESSION["WAIT_TOTP_START"] > 15 * 60)
		exitErr("Session expired");

	if ($_SERVER['REQUEST_METHOD'] == "POST") {
		if (!isset($_POST["2fa"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		} else {
			include '../utils/dbConnection.php';
			include 'auth.php';
			if (is_numeric($_POST["2fa"]) && strlen($_POST["2fa"]) == 6) {
				$stmt = $conn->prepare("SELECT 2fa_token FROM users WHERE id = ?;");
				$stmt->bind_param("i", $_SESSION["WAIT_TOTP_USERID"]);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res->num_rows === 0) {
					$stmt->close();
					$conn->close();
					exitErr("Inexistant account.");
				}
				$row = $res->fetch_row();
				include '../utils/check_totp.php';
				if ($row[0] == null || checkTotp($row[0], $_POST['2fa'])) {
					loggedIn($_SESSION["WAIT_TOTP_USERNAME"], $_SESSION["WAIT_TOTP_USERID"], $_SESSION["WAIT_TOTP_USERADMIN"]);
					removeTotpSessionVariables();
					redirectNext();
				} else {
					$CODE_ERR = "Incorrect code";
				}
				$stmt->close();
				$conn->close();
				$res->close();
			} else {
				$stmt = $conn->prepare("DELETE FROM 2fa_recup_code WHERE userId = ? AND code = ? LIMIT 1;");
				$stmt->bind_param("is", $_SESSION["WAIT_TOTP_USERID"], $_POST['2fa']);
				$stmt->execute();
				if ($stmt->affected_rows != 0) {
					loggedIn($_SESSION["WAIT_TOTP_USERNAME"], $_SESSION["WAIT_TOTP_USERID"], $_SESSION["WAIT_TOTP_USERADMIN"]);
					removeTotpSessionVariables();
					redirectNext();
				} else
					$CODE_ERR = "Incorrect code";
				$stmt->close();
				$conn->close();
			}
		}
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
				<h1 id="form-title">Two Factor Authentication</h1>
				<input name="2fa" type="text" placeholder="Enter your six number code or recuperation code"/>
				<p class="input-err"><?php
					if (isset($CODE_ERR)) {
						echo $CODE_ERR;
					}
				?></p>
				<br/>
				<button type="submit">Login</button>
			</form>
		</div>
		<script src="/script/redirectWithNext.js"></script>
	</body>
</html>