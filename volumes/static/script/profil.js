const nbPostSuffix = "posts";
const nbFollowersSuffix = "followers";
const nbFollowingSuffix = "following";
var user_id = null;
const fitPageContainer = document.querySelector(".fitPageContainer")
const imageGrid = document.getElementById("profil-postsGrid")


let params = new URLSearchParams(document.location.search);
let username = params.get('username') || current_username;
let postId = params.get('postId');

function addPictureElem(data) {
	// <!-- <div class="post"><div class="image"><img src="/profile_picture/1.png" loading="lazy"/></div></div> -->
	let elem = document.createElement("div");
	elem.classList.add("post")

	let imageContainer = document.createElement("div");
	imageContainer.classList.add("image")

	let image = document.createElement("img")
	image.src = "/posts_picture/" + data.imagePath
	image.loading = "lazy"

	imageContainer.appendChild(image)
	elem.appendChild(imageContainer)
	elem.onclick = () => {
		new PostPopup(data.id);
	}

	imageGrid.appendChild(elem);
}

function addPictureElemId(data) {
	return data.id
}


function loadProfilContent(userData) {
	let usernameElem = document.getElementById("prh-gi-username");
	let ppElem = document.getElementById("prh-picture");
	let nbPostElem = document.getElementById("nb_post");
	let nbFollowersElem = document.getElementById("nb_followers");
	let nbFollowingElem = document.getElementById("nb_following");
	let followButtonElem = document.getElementById("follow-button");
	let contactButtonElem = document.getElementById("contact-button");
	if (userData) {
		user_id = userData.userId;
		usernameElem.innerText = userData.disabled ? "deleted_" + user_id : userData.username;
		ppElem.src = `/profile_picture/${user_id}.png`;
		nbPostElem.innerText = reduceNumberText(userData.nb_post) + " " + nbPostSuffix;
		nbFollowersElem.innerText = reduceNumberText(userData.nb_followers) + " " + nbFollowersSuffix;
		nbFollowersElem.addEventListener("click", () => showProfilFollow(0, user_id));
		nbFollowingElem.innerText = reduceNumberText(userData.nb_following) + " " + nbFollowingSuffix;
		nbFollowingElem.addEventListener("click", () => showProfilFollow(1, user_id));
		followButtonElem.innerText = userData.following ? followButtonElem.dataset.unfollowText : followButtonElem.dataset.followText;
		followButtonElem.dataset.following = userData.following ? "1" : "0"
		if (userData.username === current_username) {
			followButtonElem.setAttribute("disabled", "true");
			contactButtonElem.setAttribute("disabled", "true");
		} else {
			contactButtonElem.href = "/messages.php?userId=" + `${userData.userId}`.urlify();
			followButtonElem.parentElement.dataset.userId = user_id;
			followButtonElem.addEventListener("click", followUserButton);
		}

		if (postId)
			new PostPopup(postId);

		let galleryScrollWatcher = new loadPageOnScrollHandler(fitPageContainer, '/api/gallery/user?user_id=' + user_id, addPictureElem, false, addPictureElemId)
		galleryScrollWatcher.start();
	}
}

fetchJson('/api/users/user?username=' + username)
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
	console.error(e);
	if (typeof(e) == "object" && e.message != undefined)
		addPopupNotification(`Failed to load profil : ${e.message}.`);
	else
		addPopupNotification(`Failed to load profil : ${e.toString()}.`);
})

function profilFollowNewElement(data) {
	// duplicate code of loadFollowSuggestions in index.js... maybe create function in the future
	let elem = document.createElement("div");
	elem.classList.add("prh-follow-elem");
	elem.dataset.searchVal = data.disabled ? `deleted_${data.id}` : data.username;
	elem.dataset.userId = data.id;

	let infoContainer = document.createElement("div");
	infoContainer.classList.add("prh-follow-elem-infoContainer");

	let pp = document.createElement("a");
	pp.style.backgroundImage = `url('/profile_picture/${data.id}.png')`;
	pp.classList.add("prh-follow-elem-pp");
	infoContainer.appendChild(pp);
	pp.href = "/profil.php?username=" + data.username;
	
	
	let userElem = document.createElement("a");
	userElem.innerText = data.username;
	userElem.classList.add("prh-follow-elem-username");
	infoContainer.appendChild(userElem);
	userElem.href = "/profil.php?username=" + data.username;

	elem.appendChild(infoContainer);

	if (data.id !== current_userid) {
		let followBtn = document.createElement("span");
		// todo check current follow state when api route updated and set dataset
		followBtn.innerText = followBtnVal;
		followBtn.classList.add("prh-follow-elem-followBtn");
		followBtn.dataset.following = "0";
		followBtn.addEventListener("click", followUserButton);
		elem.appendChild(followBtn);
	}

	return elem;
}

function profilFollowGetElementId(elem) {
	return elem.id;
}

function showProfilFollow(type, user_id) {
	// type = 0 -> followers, type = 1 -> following
	new FloatingList(
		type ? "Following" : "Followers",
		`/api/users/${type ? "following" : "followers"}?user_id=${user_id}`,
		profilFollowNewElement,
		profilFollowGetElementId
	);
}