<?php
	include 'utils/checkConnected.php';
	?>

<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/profil.css">
		<script src="/script/profil.js"></script>
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
		<?php include('components/popup.php'); ?>
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer">
			<div id="profilContainer">
				<div id="profil-header">
					<img id="prh-picture" src="/defaultPP.jpg" />
					<div id="prh-global-info">
						<span id="prh-gi-username" class="text-ellipsis"></span>
						<div id="prh-gi-infos">
							<span class="prh-gi-info" id="nb_post">-1</span>
							<span class="prh-gi-info" id="nb_followers">-1</span>
							<span class="prh-gi-info" id="nb_following">-1</span>
						</div>
					</div>
				</div>
				<div id="profil-actions">
						<!-- <div id="prh-gi-actions">
							<button class="prh-gi-actionButton" id="follow-button" data-follow-text="Follow" data-unfollow-text="Unfollow">Follow</button>
							<a class="prh-gi-actionButton" id="contact-button">Contact</a>
						</div> -->
					<button class="profil-actionButton" id="follow-button" data-follow-text="Follow" data-unfollow-text="Unfollow">Follow</button>
					<a class="profil-actionButton" id="contact-button">Contact</a>
				</div>
			</div>
		</div>
	</body>
</html>