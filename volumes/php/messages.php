<?php include 'utils/checkConnected.php' ?>
<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php') ?>
		<link rel="stylesheet" href="/styles/header.css">
		<link rel="stylesheet" href="/styles/footer.css">
		<link rel="stylesheet" href="/styles/messages.css">
	</head>
	<body>
		<?php include('components/navBar/header.php'); ?>
		<?php include('components/popupNotification.php'); ?>
		<div class="fitPageContainer flex flex-row">
			<div id="conversation-list" class="flex-grow flex flex-column" data-loading="1">
				<img src="/loading.gif" id="loadingConversationsGif" />
			</div>
			<div id="conversation" class="flex-grow flex flex-column">
				<div id="conversation-header" class="flex flex-row">
					<img src="/defaultPP.jpg" id="msg-cH-pp"/>
					<span id="msg-cH-usernames" class="flex-grow text-ellipsis"></span>
				</div>
				<div id="conversation-msgs" class="flex-grow flex flex-column">
					<div id="msg-cM-ender"></div>
					<img src="/loading.gif" id="loadingConversationMsgGif" />
				</div>
				<div id="conversation-footer" class="flex flex-row">
					<textarea id="msg-cF-input" class="flex-grow"></textarea>
					<button id="msg-cF-send">send</button>
				</div>
			</div>
		</div>
		<script src="/script/messages.js"></script>
	</body>
</html>