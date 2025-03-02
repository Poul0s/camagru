const nbPostSuffix = "posts";
const nbFollowersSuffix = "followers";
const nbFollowingSuffix = "following";
const followButton = "Follow";
const unfollowButton = "Unfollow";
var user_id = null;

function minimizeNumber(number) {
	if (number >= 1e9) {
		return (number / 1e9).toFixed(1) + 'B';
	} else if (number >= 1e6) {
		return (number / 1e6).toFixed(1) + 'M';
	} else if (number >= 1e3) {
		return (number / 1e3).toFixed(1) + 'K';
	} else {
		return number.toString();
	}
}

function loadProfilContent(userData) {
	let usernameElem = document.getElementById("prh-gi-username");
	let nbPostElem = document.getElementById("nb_post");
	let nbFollowersElem = document.getElementById("nb_followers");
	let nbFollowingElem = document.getElementById("nb_following");
	let followButtonElem = document.getElementById("follow-button");
	let contactButtonElem = document.getElementById("contact-button");
	if (userData) {
		user_id = userData.userId;
		usernameElem.innerText = userData.username;
		nbPostElem.innerText = minimizeNumber(userData.nb_post) + " " + nbPostSuffix;
		nbFollowersElem.innerText = minimizeNumber(userData.nb_followers) + " " + nbFollowersSuffix;
		nbFollowingElem.innerText = minimizeNumber(userData.nb_following) + " " + nbFollowingSuffix;
		followButtonElem.innerText = userData.following ? unfollowButton : followButton;
		if (userData.username === current_username) {
			followButtonElem.setAttribute("disabled", "true");
		}
		contactButtonElem.onclick = () => window.location = "/messages.php?userId=" + `${userData.userId}`.urlify();
	} else {
		// TODO (popup user doesnt exist)
	}
}

let params = new URLSearchParams(document.location.search);
let username = params.get('username') || current_username;
fetch('/api/users/user?username=' + username)
.then(res => res.json())
.then(data => {
	// todo check status 200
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