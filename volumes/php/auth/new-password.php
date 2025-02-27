<?php
	session_start();
	if (isset($_SESSION["userId"])) {
		redirectNext();
		die();
	}

	if (!isset($_GET['token'])) {
		// todo error popup no token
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
			include '../utils/api.php';

			$params = array(
				'token' => $_GET['token'],
			);

			$res = fetchAPI('reset-password-check-token', 'POST', $params);
			// todo check res or data null
			$data = json_decode($res, 1);
			if ($data['success'] == true) {
				include '../utils/dbConnection.php';
				$stmt = $conn->prepare('UPDATE users SET password = SHA2(?, 512) WHERE id = ?;');
				$_POST["password"] = getenv("SERVER_SALT") . $_POST["password"];
				$stmt->bind_param('si', $_POST['password'], $data['userId']);

				try {
					$stmt->execute();
					$stmt->close();
					$conn->close();
					// todo popup success
				} catch (mysqli_sql_exception $e) {
					$stmt->close();
					$conn->close();
				}
			} else {
				// todo popup err
			}
			header("Location: /auth/login.php");
			die();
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
		<div id="logo-container" class="container">
			<div id="logo"></div>
		</div>

		<div id="form-container" class="container">
			<form method="post" name="resetPasswordForm" class="centerize" onsubmit="return validateForm()">
				<h1 id="form-title">Reset your password</h1>
				<input name="password" type="password" placeholder="Enter new password"/>
				<p id="password-error" class="input-err"><?php echo $passwordError ?></p>
				<div class="input-sep"></div>
				<input name="password_confirm" type="password" placeholder="Confirm password"/>
				<p id="password_confirm-error" class="input-err"></p>
				<div class="input-sep"></div>
				<button type="submit">Register</button>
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