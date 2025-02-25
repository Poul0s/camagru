<?php include 'utils/checkConnected.php' ?>
<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/newPost.css">
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
		<div class="fitPageContainer">
			<div id="postImage">
				<canvas id="postImage-picLoader"></canvas>
				<video id="postImage-cam"></video>
				<img id="postImage-pic"></img>
				<div id="postImage-importPic" data-active="0">
					<label id="postImage-importPicBtn" for="postImage-importPicInput">Click to import image</label>
					<input type="file" id="postImage-importPicInput" accept="image/png, image/jpeg" />
				</div>
				<button id="postImage-takePic"></button>
			</div>
			<div id="addComponent">

			</div>

			<div id="imageList">

			</div>
			<button id="completeImage" disabled>Post</button>
		</div>
		<?php include('components/navBar/footer.php'); ?>
		<script src="/script/newPost.js"></script>
	</body>
</html>