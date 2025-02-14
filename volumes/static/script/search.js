let loadingUsers = false;
let nextLoadPage = 0;
let params = new URLSearchParams(document.location.search);
let search = params.get('q') || "";

function toggleLoadingUsers(toggle) {
	loadingUsers = toggle;
	let loadingUsersGif = document.getElementById("loadingUsersGif");
	loadingUsersGif.style.display = toggle ? "block" : "none";
}

function loadNextPage() {
	if (loadingUsers)
		return;
	toggleLoadingUsers(true);
	let pageNb = nextLoadPage++;
	fetch(`/api/search/${search.urlify()}/${pageNb}`)
	.then(res => res.json())
	.then(searchResult => {
		toggleLoadingUsers(false);
		let usersSearchList = document.getElementById("usersSearchList");
		let loadingUsersGif = document.getElementById("loadingUsersGif");
		searchResult.forEach(element => {
			let userRow = document.createElement("div");
			userRow.classList.add("flex", "flex-row", "uSL-elem");
			userRow.dataset.userId = element.id;

			let pp = document.createElement("img");
			pp.classList.add("uSL-pp")
			pp.src = "/defaultPP.jpg"; // todo get user pp
			userRow.appendChild(pp);

			let userElem = document.createElement("span");
			userElem.classList.add("uSL-username")
			userElem.innerText = element.username;
			userRow.appendChild(userElem);

			if (element['id'] !== current_userid) {
				let followBtn = document.createElement("span");
				followBtn.classList.add("uSL-btn")
				followBtn.innerText = element['following'] ? followBtnUndoVal : followBtnVal;
				followBtn.dataset.following = element['following'] ? "1" : "0";
				followBtn.addEventListener("click", followUserButton);
				userRow.appendChild(followBtn);
			}
			
			userRow.addEventListener("click", (event) => {
				if (!event.target.classList.contains("uSL-btn")) {
					window.location = "/profil.php?username=" + element.username.urlify();
				}
			})

			usersSearchList.insertBefore(userRow, loadingUsersGif);
		});
		refreshScrollEvents()
	})
	.catch(e => {
		toggleLoadingUsers(false);
		console.error("Failed to search users", e);
	})
}

let pageContainer = document.getElementsByClassName("fitPageContainer")[0]

function onScroll() {
	if (pageContainer.scrollHeight - pageContainer.scrollTop - pageContainer.clientHeight === 0) {
		loadNextPage()
	}
}

let hovering = false;
function onMouseWheel(event) {
	if (hovering) {
		let scrollDown = false;
		if (event.axis) {
			scrollDown = event.axis = event.VERTICAL_AXIS;
		} else {
			scrollDown = deltaY > 0;
		}
		if (scrollDown)
			loadNextPage()
	}
}

function mouseOver() {
	hovering = true;
}

function mouseOut() {
	hovering = false;
}

function refreshScrollEvents() {
	pageContainer.removeEventListener("scroll", onScroll)
	pageContainer.removeEventListener("mouseover", mouseOver);
	pageContainer.removeEventListener("mouseout", mouseOut);
	pageContainer.removeEventListener("mousewheel", onMouseWheel);
	pageContainer.removeEventListener("DOMMouseScroll", onMouseWheel);

	if (pageContainer.scrollHeight > pageContainer.clientHeight) {
		pageContainer.addEventListener("scroll", onScroll)
	} else {
		pageContainer.addEventListener("mouseover", mouseOver);
		pageContainer.addEventListener("mouseout", mouseOut);
		pageContainer.addEventListener("mousewheel", onMouseWheel);
		pageContainer.addEventListener("DOMMouseScroll", onMouseWheel);
	}
}

loadNextPage()
