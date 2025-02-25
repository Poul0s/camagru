<header class="flex flex-column" id="main-header">
	<div class="flex flex-row flex-grow" id="main-header-actions">
		<div id="main-header-logo" onclick="window.location = '/';"></div>
		<nav id="main-header-nav">
			<img class="main-header-nav-elem" id="search-btn" src="/svg/searchLogo.svg" onclick="toggleSearchBar()" />
			<div class="main-header-nav-elem" id="msg-btn" onclick="window.location = '/messages.php'">
				<img src="/svg/msgLogo.svg" />
				<div id="msg-notif-number">
					<span>9+</span>
				</div>
			</div>
			<img class="main-header-nav-elem" id="new-post-btn" src="/svg/newPostLogo.svg" onclick="window.location = '/newPost.php';" />
		</nav>
		<svg onclick="window.location = '/auth/logout.php';" id="logoutBtn" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" transform="matrix(-1, 0, 0, 1, 0, 0)">
			<g stroke-width="0"/>
			<g stroke-linecap="round" stroke-linejoin="round"/>
			<g> <path id="logoutBtn-path" fill-rule="evenodd" clip-rule="evenodd" d="M2 6.5C2 4.01472 4.01472 2 6.5 2H12C14.2091 2 16 3.79086 16 6V7C16 7.55228 15.5523 8 15 8C14.4477 8 14 7.55228 14 7V6C14 4.89543 13.1046 4 12 4H6.5C5.11929 4 4 5.11929 4 6.5V17.5C4 18.8807 5.11929 20 6.5 20H12C13.1046 20 14 19.1046 14 18V17C14 16.4477 14.4477 16 15 16C15.5523 16 16 16.4477 16 17V18C16 20.2091 14.2091 22 12 22H6.5C4.01472 22 2 19.9853 2 17.5V6.5ZM18.2929 8.29289C18.6834 7.90237 19.3166 7.90237 19.7071 8.29289L22.7071 11.2929C23.0976 11.6834 23.0976 12.3166 22.7071 12.7071L19.7071 15.7071C19.3166 16.0976 18.6834 16.0976 18.2929 15.7071C17.9024 15.3166 17.9024 14.6834 18.2929 14.2929L19.5858 13L11 13C10.4477 13 10 12.5523 10 12C10 11.4477 10.4477 11 11 11L19.5858 11L18.2929 9.70711C17.9024 9.31658 17.9024 8.68342 18.2929 8.29289Z" fill="#0F1729"/> </g>
		</svg>
		<img id="profileBtn" src="/defaultPP.jpg" onclick="window.location = '/profil.php';" />
	</div>

	
	<div class="flex flex-row flex-grow" id="main-header-searchBar" data-show="off" >
		<input type="text" placeholder="Search user" class="flex-grow" id="main-header-searchInput" />
	</div>
</header>

<script>
	let searchBarToggle = false;
	let searchBar = document.getElementById('main-header-searchBar');
	let searchInput = document.getElementById('main-header-searchInput');
	function toggleSearchBar() {
		searchBarToggle = !searchBarToggle;
		searchBar.dataset.show = searchBarToggle ? "on" : "off";
	}
	searchInput.addEventListener("keyup", event => {
		if (event.key == "Enter" && searchInput.value != "") {
			let query = searchInput.value.urlify();
			window.location = "/search.php?q=" + query;
		}
	})
	if (window.location.pathname === "/search.php") {
		let params = new URLSearchParams(document.location.search);
		let search = params.get('q') || "";
		searchInput.value = search;
	}
</script>