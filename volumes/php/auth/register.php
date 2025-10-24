<?php
	include '../utils/redirectNext.php';
	require_once './SessionHandler.php';
	session_start();
	if (isset($_SESSION["userId"])) {
		redirectNext();
		die();
	}


	$usernameError = '';
	$emailError = '';
	$passwordError = '';

	$usernameMaxSize = getenv('USERNAME_MAX_SIZE');
	$emailMaxSize = getenv('EMAIL_MAX_SIZE');
	$passwordMinSize = getenv('PASSWORD_MIN_SIZE');
	$passwordMaxSize = getenv('PASSWORD_MAX_SIZE');

	$usernameRegex = "/^[A-Za-z0-9]{1,{$usernameMaxSize}}$/m";
	$emailRegex = "/^((?!\.)[\w\-_.]*[^.])(@\w+)(\.\w+(\.\w+)?[^.\W])$/im";
	$passwordRegex = "/^(?=[A-Za-z0-9!-\/:-@]*\d)(?=[A-Za-z0-9!-\/:-@]*[!-\/:-@])(?=[A-Za-z0-9!-\/:-@]*[a-z])(?=[A-Za-z0-9!-\/:-@]*[A-Z])(?=[A-Za-z0-9!-\/:-@]*[a-zA-Z])[A-Za-z0-9!-\/:-@]{{$passwordMinSize},{$passwordMaxSize}}$/m";
	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		require_once '../utils/dbConnection.php';
		if (!isset($_POST["username"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}
		if (!isset($_POST["email"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}
		if (!isset($_POST["password"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}


		if (!preg_match($usernameRegex, $_POST['username'])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			$usernameError = 'Invalid username.';
		} else if (!preg_match($emailRegex, $_POST['email']) || strlen($_POST['email']) > $emailMaxSize) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			$emailError = 'Invalid email.';
		} else if (!preg_match($passwordRegex, $_POST['password'])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			$passwordError = 'Invalid password.';
		} else {
			$stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, SHA2(?, 512));');
			$_POST["password"] = getenv("SERVER_SALT") . $_POST["password"];
			$stmt->bind_param('sss', $_POST['username'], $_POST['email'], $_POST['password']);
			include '../utils/addPopupNotification.php';

			try {
				$stmt->execute();
				include 'auth.php';
				loggedIn($_POST['username'], $stmt->insert_id, false);
				$stmt->close();

				include '../utils/jwt.php';
				include '../utils/send_mail.php';

				$tokenData = array(
					'type' => 'verify-email',
					'email' => $_POST['email']
				);
				$duration = 15;
				$token = generate_token($duration, $tokenData);

				$link = 'https://' . $_SERVER['HTTP_HOST'] . '/auth/verify-link.php?token=' . $token;
				$mail_data = array(
					'{username}' => htmlspecialchars($_POST['username']),
					'{confirm_link}' => $link,
					'{link_duration}' => $duration
				);
				$success = send_mail($_POST['email'], 'verify_mail', $mail_data);

				if ($success) {
					addPopupNotification("Account created with success. A confirmation mail as been sent to your email adress.", 1);
				} else {
					addPopupNotification("Account created with success.", 1);
					addPopupNotification("Failed to send confirmation email.", 0);
				}
				redirectNext();
				die();
			} catch (mysqli_sql_exception $e) {
				$stmt->close();

				$stmt = $conn->prepare('SELECT 1 FROM users WHERE email = ?;');
				$stmt->bind_param('s', $_POST['email']);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res->num_rows)
					$emailError = 'email already used.';
				else
					$usernameError = 'username already used.';
				
					$stmt->close();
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
			<form method="post" name="registerForm" class="centerize" onsubmit="return validateForm()">
				<h1 id="form-title">Sign Up</h1>
				<input name="username" type="text" placeholder="Enter username"/>
				<p id="username-error" class="input-err"><?php echo $usernameError ?></p>
				<div class="input-sep"></div>
				<input name="email" type="email" placeholder="Enter email"/>
				<p id="email-error" class="input-err"><?php echo $emailError ?></p>
				<div class="input-sep"></div>
				<input name="password" type="password" placeholder="Enter password"/>
				<p id="password-error" class="input-err"><?php echo $passwordError ?></p>
				<div class="input-sep"></div>
				<input name="password_confirm" type="password" placeholder="Confirm password"/>
				<p id="password_confirm-error" class="input-err"></p>
				<div class="input-sep"></div>
				<a href="/auth/login.php" class="other-method">Already have an account ?</a>
				<button type="submit">Register</button>
			</form>
		</div>


		<script>
			const UsernameMaxLength = <?php echo $usernameMaxSize;?>;
			const EmailMaxLength = <?php echo $emailMaxSize;?>;
			const PasswordMinLength = <?php echo $passwordMinSize;?>;

			const usernameRegex = <?php echo $usernameRegex ?>;
			const emailRegex = <?php echo $emailRegex ?>;
			const passwordRegex = <?php echo $passwordRegex ?>;

			function validateForm() {
				let form = document.forms["registerForm"];
				let res = true;

				let username = form["username"].value;
				let usernameError = null;
				if (username.length == 0)
					usernameError = "Username can not be empty.";
				else if (username.length > UsernameMaxLength)
					usernameError = `Username length can not exceed ${UsernameMaxLength} characters.`;
				else if (!usernameRegex.test(username))
					usernameError = 'Username can only contains alphanumeric characters.';
				document.getElementById("username-error").innerText = usernameError || "";
				if (usernameError)
					res = false;

				let email = form["email"].value;
				let emailError = null;
				if (!emailRegex.test(email))
					emailError = "Invalid email";
				else if (email.length > EmailMaxLength)
					emailError = `Email length can not exceed ${EmailMaxLength} characters.`;
				document.getElementById("email-error").innerText = emailError || "";
				if (emailError)
					res = false;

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
		<script src="/script/redirectWithNext.js"></script>
	</body>
</html>