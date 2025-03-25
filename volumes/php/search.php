<?php
	include 'utils/checkConnected.php';
?>

<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/search.css">
	</head>

	<body>
		<?php include('components/navBar/header.php'); ?>
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer">
			<div id="usersSearchList">
				<img src="/loading.gif" id="loadingUsersGif" />
			</div>
		</div>
		<script src="/script/search.js"></script>
	</body>
</html>