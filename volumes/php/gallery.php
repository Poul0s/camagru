<?php include 'utils/checkConnected.php' ?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/gallery.css">
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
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