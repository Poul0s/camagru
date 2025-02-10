<?php include 'utils/checkConnected.php' ?>
<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/index.css">
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
		<div class="fitPageContainer">
			<div id="posts" class="gen-scroll">
			</div>
			<div id="friendSuggestionsBox">
				<span class="fsb-title">Follow suggestions</span>
				<ul id="fsb-list" class="gen-scroll">
					
				</ul>
			</div>
		</div>
		<?php include('components/navBar/footer.php'); ?>
		<!-- <button onclick="window.location = '/auth/logout.php'">logout</button> -->
		<script src="/script/index.js"></script>
	</body>
</html>
