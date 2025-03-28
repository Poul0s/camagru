let params = new URLSearchParams(document.location.search);
let search = params.get('q') || "";

let usersSearchList = document.getElementById("usersSearchList");
let loadingUsersGif = document.getElementById("loadingUsersGif");
function addSearchUserElement(element) {
	let userRow = document.createElement("a");
	userRow.classList.add("flex", "flex-row", "uSL-elem");
	userRow.dataset.userId = element.id;

	let pp = document.createElement("img");
	pp.classList.add("uSL-pp")
	pp.src = `/profile_picture/${element.id}.png`;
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
		followBtn.addEventListener("click", (e) => e.preventDefault() );
		followBtn.addEventListener("auxclick", (e) => e.preventDefault() );
		userRow.appendChild(followBtn);
	}
	
	userRow.href = "/profil.php?username=" + element.username.urlify();

	usersSearchList.insertBefore(userRow, loadingUsersGif);
}

function getSearchUserElemId(elem) {
	return elem.id;
}

let pageContainer = document.getElementsByClassName("fitPageContainer")[0]
new loadPageOnScrollHandler(pageContainer, '/api/search?username=' + search.urlify(), addSearchUserElement, false, getSearchUserElemId).start();