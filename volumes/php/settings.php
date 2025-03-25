<?php
	include 'utils/checkConnected.php';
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
				<div class="settings-category">
					<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Confidentiality</span></div>
					<div class="settings-category-content-container">
						<div class="settings-category-content">
							<div class="settings-btn"><span>Private mode</span></div>
							<div class="settings-btn"><span>Blocked accounts</span></div>
						</div>
					</div>
				</div>
				<div class="settings-category">
					<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Security</span></div>
					<div class="settings-category-content-container">
						<div class="settings-category-content">
							<div class="settings-btn settings-btn-toggle" id="stg-2fa">
								<span>2 Factor Authentication</span>
								<div class="settings-toggle-container">
									<div class="settings-toggle-bullet"></div>
								</div>
							</div>
							<div class="settings-category">
								<div class="settings-btn settings-category-btn"><img class="settings-category-fold-icon" src="/svg/triangle.svg"/><span>Manage passkey</span></div>
								<div class="settings-category-content-container">
									<div class="settings-category-content">
										<div class="settings-btn"><span>Add passkey</span></div>
										<!-- todo list existing passkeys -->
									</div>
								</div>
							</div>
							<div class="settings-btn"><span>Change password</span></div>
							<div class="settings-btn"><span>Change email</span></div>
							<div class="settings-btn settings-btn-red"><span>Disconnect</span></div>
							<div class="settings-btn settings-btn-red"><span>Delete account</span></div>
						</div>
					</div>
				</div>
				<div class="settings-btn"><span>Download user informations</span></div>
			</div>
		</div>
		<script src="/script/settings.js"></script>
	</body>
</html>