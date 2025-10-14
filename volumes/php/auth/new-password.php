<?php
	require_once './SessionHandler.php';
	session_start();
	include '../utils/redirectNext.php';
	if (isset($_SESSION["userId"])) {
		redirectNext();
		die();
	}
	include '../utils/addPopupNotification.php'; 
	
	if (!isset($_GET['token'])) {
		addPopupNotification("Error: token undefined");
		header("Location: /auth/login.php");
		die();
	}

	$passwordError = '';
	$passwordMinSize = getenv('PASSWORD_MIN_SIZE');
	$passwordRegex = "/^(?=[A-Za-z0-9!-\/:-@]*\d)(?=[A-Za-z0-9!-\/:-@]*[!-\/:-@])(?=[A-Za-z0-9!-\/:-@]*[a-z])(?=[A-Za-z0-9!-\/:-@]*[A-Z])(?=[A-Za-z0-9!-\/:-@]*[a-zA-Z])[A-Za-z0-9!-\/:-@]{{$passwordMinSize},}$/m";

	if ($_SERVER['REQUEST_METHOD'] == "POST") {
		if (!isset($_POST["password"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}

		if (!preg_match($passwordRegex, $_POST['password'])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			$passwordError = 'Invalid password.';
		} else {
			include '../utils/jwt.php';
			$tokenData = validate_token($_GET['token']);
			if ($tokenData === false || !isset($tokenData['type']) || $tokenData['type'] != 'reset_password') {
				addPopupNotification("Error: token is invalid or expired.");
				header("Location: /auth/resetPassword.php");
				die();
			} else {
				require_once '../utils/dbConnection.php';
				$stmt = $conn->prepare('UPDATE users SET password = SHA2(?, 512) WHERE id = ?;');
				$_POST["password"] = getenv("SERVER_SALT") . $_POST["password"];
				$stmt->bind_param('si', $_POST['password'], $tokenData['userId']);

				try {
					$stmt->execute();
					$stmt->close();
					addPopupNotification("Password successfully reset.", 1);
					header("Location: /auth/login.php");
					die();
				} catch (mysqli_sql_exception $e) {
					$stmt->close();
					error_log($e);
					addPopupNotification("An unexpected error occured. Please retry or contact us if the issue persist.");
				}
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
			<form method="post" name="resetPasswordForm" class="centerize" onsubmit="return validateForm()">
				<h1 id="form-title">Reset password</h1>
				<input name="password" type="password" placeholder="Enter new password"/>
				<p id="password-error" class="input-err"><?php echo $passwordError ?></p>
				<div class="input-sep"></div>
				<input name="password_confirm" type="password" placeholder="Confirm password"/>
				<p id="password_confirm-error" class="input-err"></p>
				<div class="input-sep"></div>
				<button type="submit">Reset password</button>
			</form>
		</div>

		<script>
			const PasswordMinLength = <?php echo $passwordMinSize;?>;
			const passwordRegex = <?php echo $passwordRegex ?>;

			function validateForm() {
				let form = document.forms["resetPasswordForm"];
				let res = true;

				let password = form["password"].value;
				let passwordError = null;
				if (password.length < PasswordMinLength)
					passwordError = "Password must contain at least " + PasswordMinLength + " characters.";
				else if (!passwordRegex.test(password))
					passwordError = "Password must contains minuscule, majuscule, number and special characters.";
				document.getElementById("password-error").innerText = passwordError || "";
				if (passwordError)
					res = false;

				let passwordConfirmError = null;
				if (password != form["password_confirm"].value) {
					passwordConfirmError = "Passwords doesnt match."
					res = false;
				}
				document.getElementById("password_confirm-error").innerText = passwordConfirmError || "";
				
				return res;
			}
		</script>

	</body>
</html>