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
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer">
			<div id="postImage">
				<canvas id="postImage-picLoader"></canvas>
				<video id="postImage-cam"></video>
				<img id="postImage-pic"></img>
				<div id="postImage-filters"></div>
				<div id="postImage-importPic" data-active="0">
					<label id="postImage-importPicBtn" for="postImage-importPicInput">Click to import image</label>
					<input type="file" id="postImage-importPicInput" accept="image/png, image/jpeg" />
				</div>
				<button id="postImage-takePic" disabled></button>
			</div>
			<div id="addFilter">
				<?php
					$filter_nb = getenv('FILTERS_NB');
					$filter_pic_min_length = getenv('FILTERS_NB_MIN_LENGTH');
					for ($i = 1; $i <= $filter_nb; $i++) {
						$picName = substr(str_repeat('0', $filter_pic_min_length) . $i, -(max($filter_pic_min_length, strlen($i))));
						echo "<img src='/filters/" . $picName . ".png' class='filterPicture' data-img-id='" . $picName . "' draggable='true' />";
					}
				?>
			</div>

			<div id="imageList">
				 <!-- <img class="imageList-item" src="/profile_picture/1.png" /> -->
				<img src="/loading.gif" id="loadingImageListGif" />
			</div>
			<textarea id="imageDescription"></textarea>
			<button id="completeImage" disabled>Post</button>
			<div id="loadingOverlay">
				<img src="/loading.gif" id="loadingOverlayGif" />
			</div>
		</div>
		<?php include('components/navBar/footer.php'); ?>
		<script src="/script/newPost.js"></script>
	</body>
</html>