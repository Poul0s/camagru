<?php
	include 'utils/checkConnected.php';
	?>

<html>
	<head>
		<?php include('utils/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/profil.css">
		<script src="/script/profil.js"></script>
	</head>
	<body>
		<?php include('navBar/header.php'); ?>
		<div class="fitPageContainer">
			<div id="profilContainer">
				<div id="profil-header">
					<img id="prh-picture" src="/defaultPP.jpg" />
					<div id="prh-global-info">
						<div id="prh-gi-actions">
							<span id="prh-gi-username"></span>
							<button class="prh-gi-actionButton">Follow</button>
							<button class="prh-gi-actionButton">Contact</button>
						</div>
						<div id="prh-gi-infos">

						</div>
					</div>
				</div>
			</div>
		</div>


		<p id="nb_followers"></p>
		<p id="nb_following"></p>
	</body>
</html>