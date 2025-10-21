<?php
	include '../utils/redirectNext.php';
	require_once './SessionHandler.php';
	session_start();
	if (isset($_SESSION['userId'])) {
		redirectNext();
		die();
	}

	$emailError = '';
	$emailMaxSize = getenv('EMAIL_MAX_SIZE');
	$emailRegex = "/^((?!\.)[\w\-_.]*[^.])(@\w+)(\.\w+(\.\w+)?[^.\W])$/im";


	if ($_SERVER['REQUEST_METHOD'] == "POST") {
		
		if (!isset($_POST["email"])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			die();
		}

		if (!preg_match($emailRegex, $_POST['email'])) {
			header($_SERVER['SERVER_PROTOCOL'] . ' 400 Invalid form', true, 400);
			$emailError = 'Invalid email.';
		} else {
			require_once '../utils/dbConnection.php';
			include '../utils/addPopupNotification.php';

			try {
				$stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ? AND remove_at is NULL LIMIT 1;");
				$stmt->bind_param("s", $_POST['email']);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res->num_rows > 0) {
					$row = $res->fetch_row();
					$userId = $row[0];
					$username = $row[1];
					$duration = 15;

					$tokenData = array(
						'type' => 'reset_password',
						'userId' => $userId
					);

					include '../utils/jwt.php';
					$token = generate_token($duration, $tokenData);
					include '../utils/send_mail.php';
					$link = 'https://' . $_SERVER['HTTP_HOST'] . '/auth/new-password.php?token=' . $token;
					$mail_data = array(
						'{username}' => htmlspecialchars($username),
						'{reset_link}' => $link,
						'{link_duration}' => $duration
					);
					send_mail($_POST['email'], 'reset_password_mail', $mail_data);
					addPopupNotification("Reset password mail successfully sent.", 1);
				} else {
					addPopupNotification("Error: failed to find account");
				}
				$stmt->close();
			} catch (mysqli_sql_exception $e) {
				addPopupNotification("An unexpected error occured. Please retry or contact us if the issue persist.");
				error_log($e);
			}
			redirectNext();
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
		<?php include('../components/popupNotification.php'); ?>
		<div id="logo-container" class="container">
			<a id="logo" href="/"></a>
		</div>
		<div id="form-container" class="container">
			<form method="post" name="resetPasswordForm" class="centerize" onsubmit="return validateForm()">
				<h1 id="form-title">Reset password</h1>
				<input name="email" type="email" placeholder="Enter email"/>
				<p id="email-error" class="input-err"><?php echo $emailError ?></p>
				<div class="input-sep"></div>
				<a href="/auth/login.php" class="other-method">Remember your password ?</a>
				<span class="link-sep">•</span>
				<a href="/auth/register.php" class="other-method">Register</a>
				<br/>
				<button type="submit">Reset password</button>
			</form>
		</div>

		<script>
			const EmailMaxLength = <?php echo $emailMaxSize;?>;
			const emailRegex = <?php echo $emailRegex ?>;

			function validateForm() {
				let form = document.forms["resetPasswordForm"];

				let email = form["email"].value;
				let emailError = null;
				if (!emailRegex.test(email))
					emailError = "Invalid email";
				else if (email.length > EmailMaxLength)
					emailError = `Email length can not exceed ${EmailMaxLength} characters.`;
				document.getElementById("email-error").innerText = emailError || "";
				
				return emailError == null;
			}
		</script>

		<script src="/script/redirectWithNext.js"></script>
	</body>
</html>