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
			<img class="main-header-nav-elem" id="new-post-btn" src="/svg/newPostLogo.svg" />
		</nav>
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