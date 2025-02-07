function loadProfilContent(userData) {
	let usernameElem = document.getElementById("prh-gi-username") ;
	let nbFollowersElem = document.getElementById("nb_followers") ;
	let nbFollowingElem = document.getElementById("nb_following") ;
	if (userData) {
		usernameElem.innerText = userData.username;
		nbFollowersElem.innerText = userData.nb_followers;
		nbFollowingElem.innerText = userData.nb_following;
	} else {
		// TODO
	}
}

let params = new URLSearchParams(document.location.search);
let username = params.get('username') || current_username;
fetch('/api/users/' + username)
.then(res => res.json())
.then(data => {
	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", () => {
			loadProfilContent(data);
		})
	} else {
		loadProfilContent(data);
	}
})
.catch(e => {
	loadProfilContent(null);
	console.log("Failed to load profil", e);
})