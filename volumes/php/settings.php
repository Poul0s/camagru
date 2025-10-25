<?php
	include 'utils/checkConnected.php';
	require_once 'utils/dbConnection.php';

	$stmt = $conn->prepare("SELECT 2fa_token, email_confirmed, allow_comment_email, allow_message_email, allow_post_email, allow_newfollower_email FROM users WHERE id = ?;");
	$stmt->bind_param('i', $_SESSION["userId"]);
	$stmt->execute();
	$result = $stmt->get_result();
	if ($result->num_rows == 0) {
		$result->close();
		$stmt->close();
	}
	$row = $result->fetch_row();
	$result->close();
	$stmt->close();

	$TOTPEnabled = $row[0] == null ? "0" : "1";
	$EmailConfirmed = $row[1] ? "1" : "0";
	$AllowCommentNotification = $row[2] ? "1" : "0";
	$AllowMessageNotification = $row[3] ? "1" : "0";
	$AllowPostNotification = $row[4] ? "1" : "0";
	$AllowNewFollowerNotification = $row[5] ? "1" : "0";

	?>

<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/settings.css">
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
		<?php include('components/popup.php'); ?>
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer">
			<div id="settings-container">
				<!-- <div class="settings-category">
					<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Confidentiality</span></div>
					<div class="settings-category-content-container">
						<div class="settings-category-content">
							<div class="settings-btn"><span>Private mode</span></div>
							<div class="settings-btn"><span>Blocked accounts</span></div>
						</div>
					</div>
				</div> -->
				<div class="settings-category">
					<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Security</span></div>
					<div class="settings-category-content-container">
						<div class="settings-category-content">
							<div class="settings-btn settings-btn-toggle" id="stg-2fa" <?php echo "data-toggle='$TOTPEnabled'"; ?> >
								<span>2 Factor Authentication</span>
								<div class="settings-toggle-container">
									<div class="settings-toggle-bullet"></div>
								</div>
							</div>
							<!-- <div class="settings-category">
								<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Manage passkey</span></div>
								<div class="settings-category-content-container">
									<div class="settings-category-content">
										<div class="settings-btn"><span>Add passkey</span></div>
										list existing passkeys
									</div>
								</div>
							</div> -->
							<div class="settings-btn" id="stg-changepwd"><span>Change password</span></div>
							<div class="settings-btn" id="stg-changemail"><span>Change email</span></div>
							<?php
								if (!$EmailConfirmed) {
									echo '<div class="settings-btn" id="stg-sent-verif-email"><span>Resent verification email</span></div>';
								}
							?>
							<div class="settings-btn settings-btn-red" onclick="window.location = '/auth/logout.php';"><span>Disconnect</span></div>
							<div class="settings-btn settings-btn-red" id="stg-delete-acc"><span>Delete account</span></div>
						</div>
					</div>
				</div>
				<div class="settings-category">
					<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Notifications</span></div>
					<div class="settings-category-content-container">
						<div class="settings-category-content">
							<div class="settings-btn settings-btn-toggle" id="stg-set-comment-notif" <?php echo "data-toggle='$AllowCommentNotification'"; ?> >
								<span>Post comment</span>
								<div class="settings-toggle-container">
									<div class="settings-toggle-bullet"></div>
								</div>
							</div>
							<div class="settings-btn settings-btn-toggle" id="stg-set-msg-notif" <?php echo "data-toggle='$AllowMessageNotification'"; ?> >
								<span>New message</span>
								<div class="settings-toggle-container">
									<div class="settings-toggle-bullet"></div>
								</div>
							</div>
							<div class="settings-btn settings-btn-toggle" id="stg-set-post-notif" <?php echo "data-toggle='$AllowPostNotification'"; ?> >
								<span>New post</span>
								<div class="settings-toggle-container">
									<div class="settings-toggle-bullet"></div>
								</div>
							</div>
							<div class="settings-btn settings-btn-toggle" id="stg-set-newfollower-notif" <?php echo "data-toggle='$AllowNewFollowerNotification'"; ?> >
								<span>New follower</span>
								<div class="settings-toggle-container">
									<div class="settings-toggle-bullet"></div>
								</div>
							</div>
						</div>
					</div>
				<div class="settings-btn" id="stg-set-pp"><span>Change profile picture</span></div>
				<div class="settings-btn" id="stg-set-username"><span>Change username</span></div>
				<div class="settings-btn" id="stg-download-user-info"><span>Download user informations</span></div>
			</div>
		</div>
		<script src="/script/settings.js"></script>
	</body>
</html>