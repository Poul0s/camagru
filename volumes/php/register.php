<?php
	include 'utils/redirectNext.php';
	session_start();
	if (isset($_SESSION["userId"])) {
		redirectNext();
		die();
	}
	?>

<?php
	$usernameError = '';
	$emailError = '';
	$passwordError = '';

	$usernameMaxSize = getenv('USERNAME_MAX_SIZE');
	$emailMaxSize = getenv('EMAIL_MAX_SIZE');
	$passwordMinSize = getenv('PASSWORD_MIN_SIZE');

	$usernameRegex = "/^[A-Za-z0-9]{1,{$usernameMaxSize}}$/m";
	$emailRegex = "/^((?!\.)[\w\-_.]*[^.])(@\w+)(\.\w+(\.\w+)?[^.\W])$/im";
	$passwordRegex = "/^(?=[A-Za-z0-9!-\/:-@]*\d)(?=[A-Za-z0-9!-\/:-@]*[!-\/:-@])(?=[A-Za-z0-9!-\/:-@]*[a-z])(?=[A-Za-z0-9!-\/:-@]*[A-Z])(?=[A-Za-z0-9!-\/:-@]*[a-zA-Z])[A-Za-z0-9!-\/:-@]{{$passwordMinSize},}$/m";
	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		include 'utils/dbConnection.php';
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
			// todo db register, edit $usernameError if failed to reg
		}
	}
	?>


<!DOCTYPE html>
<html>
	<head>

	</head>
	<body>
		<form method="post" name="registerForm" onsubmit="return validateForm()">
			<input name="username" type="text" placeholder="type username"/>
			<p id="username-error"><?php echo $usernameError ?></p>
			<input name="email" type="text" placeholder="type email"/>
			<p id="email-error"><?php echo $emailError ?></p>
			<input name="password" type="password" placeholder="type pwd"/>
			<p id="password-error"><?php echo $passwordError ?></p>
			<input name="password_confirm" type="password" placeholder="confirm pwd"/>
			<p id="password_confirm-error"></p>
			<button type="submit">Submit</button>
		</form>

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
	</body>
</html>