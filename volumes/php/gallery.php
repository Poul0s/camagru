<?php 
	require_once './auth/SessionHandler.php';
	session_start();
	?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/gallery.css">
	</head>
	<body>
		<?php 
			if (isset($_SESSION["userId"]))
				include('components/navBar/header.php');
			else
				include('components/navBar/disconnectedHeader.php');

		?>
		<?php include('components/popup.php'); ?>
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer" data-loading="0">
			<div id="posts-grid">
				<!-- <div class="post"><div class="image"><img src="/profile_picture/1.png" loading="lazy"/></div></div> -->
			</div>
			<img src="/loading.gif" id="loadingGalleryGif" />
		</div>
		<script src="/script/gallery.js"></script>
	</body>
</html>