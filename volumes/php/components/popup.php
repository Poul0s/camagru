<div class="popup-container">
	<div class="popup floatingList">
		<span class="floatingList-title popup-title">{title}</span>
		<div class="popup-sep"></div>
		<input type="text" class="floatingList-search" placeholder="Search" />
		<div class="floatingList-elements" data-loading="0">
			<img src="/loading.gif" class="floatingList-loadingGif" />
		</div>
	</div>
	<div class="popup emptyPopup"></div>
	<div class="popup inputPopup">
		<span class="popupInput-title popup-title">{title}</span>
		<div class="popup-sep"></div>
		<div class="inputPopup-elements"></div>
	</div>
	<div class="popup postPopup">
		<div class="postPopup-header">
			<div class="postPopup-authorInfo">
				<a class="postPopup-authorPP"></a>
				<a class="postPopup-authorUsername"></a>
			</div>
			<span class="postPopup-followAuthor" data-following="0"></span>
		</div>
		<div class="popup-sep"></div>
		<div class="postPopup-content">
			<div class="postPopup-post">
					<img class="postPopup-postImage" />
					<div class="postPopup-postFooter">
						<svg data-like="1" class="postPopup-postActions postPopup-like" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 26">
							<path fill="currentColor" d="M17.869 3.889c-2.096 0-3.887 1.494-4.871 2.524c-.984-1.03-2.771-2.524-4.866-2.524C4.521 3.889 2 6.406 2 10.009c0 3.97 3.131 6.536 6.16 9.018c1.43 1.173 2.91 2.385 4.045 3.729c.191.225.471.355.765.355h.058c.295 0 .574-.131.764-.355c1.137-1.344 2.616-2.557 4.047-3.729C20.867 16.546 24 13.98 24 10.009c0-3.603-2.521-6.12-6.131-6.12z"/>
						</svg>
						<span class="postPopup-nbLikes">0</span>
						<svg data-like="1" class="postPopup-postActions postPopup-like" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 26">
							<path fill="currentColor" d="M17.869 3.889c-2.096 0-3.887 1.494-4.871 2.524c-.984-1.03-2.771-2.524-4.866-2.524C4.521 3.889 2 6.406 2 10.009c0 3.97 3.131 6.536 6.16 9.018c1.43 1.173 2.91 2.385 4.045 3.729c.191.225.471.355.765.355h.058c.295 0 .574-.131.764-.355c1.137-1.344 2.616-2.557 4.047-3.729C20.867 16.546 24 13.98 24 10.009c0-3.603-2.521-6.12-6.131-6.12z"/>
						</svg>
						<span>0</span>
						<svg data-like="1" class="postPopup-postActions postPopup-like" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 26">
							<path fill="currentColor" d="M17.869 3.889c-2.096 0-3.887 1.494-4.871 2.524c-.984-1.03-2.771-2.524-4.866-2.524C4.521 3.889 2 6.406 2 10.009c0 3.97 3.131 6.536 6.16 9.018c1.43 1.173 2.91 2.385 4.045 3.729c.191.225.471.355.765.355h.058c.295 0 .574-.131.764-.355c1.137-1.344 2.616-2.557 4.047-3.729C20.867 16.546 24 13.98 24 10.009c0-3.603-2.521-6.12-6.131-6.12z"/>
						</svg>
						<span>0</span>
					</div>
					<!-- post image on top -->
					<!-- like and share on bottom -->
	
			</div>
			<div class="postPopup-comments flex flex-column">
				<div class="postPopup-commentsList flex-grow">
					<!-- <div class="postPopup-cL-ender"></div> -->
					<img src="/loading.gif" class="postPopup-cL-loadingGif" />
					
					<!-- <div class="postPopup-cL-comment">
						<img class="postPopup-cL-pp" src="/profile_picture/1.png" />
						<div class="postPopup-cL-content">
							<span class="postPopup-cL-username text-ellipsis">user1</span>
							<p class="postPopup-cL-text">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque fermentum sit amet lorem nec fringilla. In vel elit venenatis, venenatis turpis eget, pellentesque risus. Nulla.</p>
						</div>
					</div> -->

				</div>
				<div class="postPopup-commentsFooter flex flex-row">
					<textarea class="postPopup-cF-input flex-grow"></textarea>
					<button class="postPopup-cF-send">send</button>
				</div>
			</div>
		</div>
		<div class="postPopup-sub"> 
			<!-- subpart of popup appear from the right -->
				<!-- likes / shares -->
		</div>
	</div>
</div>
<script src="/script/popup.js"></script>