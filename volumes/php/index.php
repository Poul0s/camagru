<?php 
	require_once './auth/SessionHandler.php';
	session_start();
	if (!isset($_SESSION["userId"])) {
		header("Location: /gallery.php");
		die();
	}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<?php include('components/head.php'); ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/index.css">
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
		<?php include('components/popup.php'); ?>
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer">
			<div id="posts" class="gen-scroll">
				<div class="post template-post" style="display: none;">
					<div class="post-header">
						<a class="post-userinfo">
							<img class="post-pp" src="/profile_picture/1.png" />
							<span class="post-username text-ellipsis">username</span>
						</a>
					</div>
					<img class="post-image" src="/profile_picture/1.png" />
					<div class="post-actions">
						<svg data-like="0" class="postActions-btn postActions-like" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 26">
							<path fill="currentColor" d="M17.869 3.889c-2.096 0-3.887 1.494-4.871 2.524c-.984-1.03-2.771-2.524-4.866-2.524C4.521 3.889 2 6.406 2 10.009c0 3.97 3.131 6.536 6.16 9.018c1.43 1.173 2.91 2.385 4.045 3.729c.191.225.471.355.765.355h.058c.295 0 .574-.131.764-.355c1.137-1.344 2.616-2.557 4.047-3.729C20.867 16.546 24 13.98 24 10.009c0-3.603-2.521-6.12-6.131-6.12z"/>
						</svg>
						<span class="postActions-counter postActions-nbLikes">0</span>
						<svg class="postActions-btn postActions-comments" xmlns="http://www.w3.org/2000/svg" width="800px" height="800px" viewBox="-3 -3 36 36" version="1.1" fill="#000000">
							<g transform="translate(-204.000000, -255.000000)"><path d="M228,267 C226.896,267 226,267.896 226,269 C226,270.104 226.896,271 228,271 C229.104,271 230,270.104 230,269 C230,267.896 229.104,267 228,267 L228,267 Z M220,281 C218.832,281 217.704,280.864 216.62,280.633 L211.912,283.463 L211.975,278.824 C208.366,276.654 206,273.066 206,269 C206,262.373 212.268,257 220,257 C227.732,257 234,262.373 234,269 C234,275.628 227.732,281 220,281 L220,281 Z M220,255 C211.164,255 204,261.269 204,269 C204,273.419 206.345,277.354 210,279.919 L210,287 L217.009,282.747 C217.979,282.907 218.977,283 220,283 C228.836,283 236,276.732 236,269 C236,261.269 228.836,255 220,255 L220,255 Z M212,267 C210.896,267 210,267.896 210,269 C210,270.104 210.896,271 212,271 C213.104,271 214,270.104 214,269 C214,267.896 213.104,267 212,267 L212,267 Z M220,267 C218.896,267 218,267.896 218,269 C218,270.104 218.896,271 220,271 C221.104,271 222,270.104 222,269 C222,267.896 221.104,267 220,267 L220,267 Z"> </path>
							</g>
						</svg>
						<span class="postActions-counter postActions-nbComments">0</span>
					</div>
					<span class="post-description">Lorem ipsum dolor sit amet, consectetur adipiscing elit.</span>
				</div>
				<img src="/loading.gif" class="post-loading" />
				<span class="post-end hidden">You have seen all recent posts of your friends</span>
			</div>
			<div id="friendSuggestionsBox">
				<span class="fsb-title">Follow suggestions</span>
				<ul id="fsb-list" class="gen-scroll"></ul>
			</div>
		</div>
		<?php include('components/navBar/footer.php'); ?>
		<script src="/script/index.js"></script>
	</body>
</html>
