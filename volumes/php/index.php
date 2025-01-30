<?php include 'utils/checkConnected.php' ?>
<!DOCTYPE html>
<html>
	<head>
		<?php include('utils/header.php'); ?>
	</head>
	<body>
		<h1><?php 
			echo "connected";
			?></h1>
		<button onclick="window.location = '/auth/logout.php'">logout</button>
		<script src="/redirectWithNext.js"></script>
	</body>
</html>