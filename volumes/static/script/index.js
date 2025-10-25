async function loadFollowSuggestions() {
	let followSuggestionsBox = document.getElementById("fsb-list");
	fetchJson('/api/getFollowSuggestions', {
		method: 'GET'
	})
	.then(data => {
		data.suggestions.forEach(user => {
			let elem = document.createElement("li");
			elem.classList.add("fsb-list-elem");
			elem.dataset.userId = user.id;
			
			let infoContainer = document.createElement("div");
			infoContainer.classList.add("fsb-list-infoContainer");
			
			let pp = document.createElement("a");
			pp.style.backgroundImage = `url('/profile_picture/${user.id}.png')`;
			pp.classList.add("fsb-list-pp");
			pp.href = "/profil.php?username=" + user.username;
			infoContainer.appendChild(pp);
			
			
			let userElem = document.createElement("a");
			userElem.innerText = user.username;
			userElem.classList.add("fsb-list-username");
			infoContainer.appendChild(userElem);
			userElem.href = "/profil.php?username=" + user.username;

			elem.appendChild(infoContainer);

			let followBtn = document.createElement("span");
			followBtn.innerText = followBtnVal;
			followBtn.classList.add("fsb-list-followBtn");
			followBtn.dataset.following = "0";
			followBtn.addEventListener("click", followUserButton);
			elem.appendChild(followBtn);

			followSuggestionsBox.appendChild(elem);
		});
	})
	.catch(err => {
		if (typeof(err) == "object" && err.message != undefined)
			addPopupNotification(`Error while loading suggestions : ${err.message}.`);
		else
			addPopupNotification(`Error while loading suggestions : ${err.toString()}.`);
	});
}


let postContainer = null;
let postTemplate = null;
let loadingGif = null;
let blacklist = [];
let unseenPostsArray = [];
let endOfPosts = false;
let scrollableContainer = null;
let loading = false;

// algo rules: 
// 1. load five posts, add all ids in blacklist : done
// 2. when post image is fully displayed on screen : send api post seen and remove from blacklist
// 3. when scroll almost reached end : load five post takin consideration from blacklist : done
// 3.5 if empty array from server, display .post-end : done

function postLikeBtnHandler(e) {
	let id = this.closest(".post").dataset.postId;
	let like = this.dataset.like == "0" ? true : false;
	this.dataset.like = like ? "1" : "0";
	let newNb = this.dataset.nbLikes - (this.dataset.likeOld == "1" ? 1 : 0) + (like ? 1 : 0);
	this.parentElement.querySelector(".postActions-nbLikes").innerText = reduceNumberText(newNb);

	fetchJson(`/api/gallery/postAction`, {
		method: "POST",
		headers: {
			"Content-Type": "application/json"
		},
		body: JSON.stringify({
			"type": "like",
			"postId": parseInt(id),
			"toggle": like
		})
	})
	.then(() => {})
	.catch(error => {
		if (typeof(error) == "object" && error.message != undefined)
			addPopupNotification(`Error: ${error.message}.`);
		else
			addPopupNotification(`Error: ${error.toString()}.`);
	})
};

function postCommentBtnHandler(e) {
	let id = this.closest(".post").dataset.postId;
	new PostPopup(parseInt(id));
}

function loadNextPosts(firstLoad = false) {
	if (loading)
		return;
	loading = true;
	loadingGif.classList.remove("hidden");
	fetchJson('/api/gallery/feed', {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json'
		},
		body: JSON.stringify({
			blacklist: blacklist
		})
	})
	.then(data => {
		if (data.length == 0) {
			document.querySelector(".post-end").classList.remove("hidden");
			endOfPosts = true;
		} else {
			data.forEach(postData => {
				let postElem = postTemplate.cloneNode(true);
				postElem.style.display = "block";
				postElem.classList.remove("template-post");
				postElem.dataset.postId = postData.id;
				postElem.querySelector(".post-userinfo").href = "/profil.php?username=" + postData.authorUsername;
				postElem.querySelector(".post-pp").src = "/profile_picture/" + postData.authorId + ".png";
				postElem.querySelector(".post-username").innerText = postData.authorUsername;
				postElem.querySelector(".post-image").src = "/posts_picture/" + postData.imagePath;
				postElem.querySelector(".post-description").innerText = postData.description;
				postElem.querySelector(".postActions-nbLikes").innerText = postData.likesCount;
				postElem.querySelector(".postActions-nbComments").innerText = postData.commentsCount;
				let likeBtn = postElem.querySelector(".postActions-like");
				likeBtn.dataset.like = postData.liked ? "1" : "0";
				likeBtn.dataset.likeOld = postData.liked ? "1" : "0";
				likeBtn.dataset.nbLikes = postData.likesCount;
				likeBtn.addEventListener("click", postLikeBtnHandler);
				let commentBtn = postElem.querySelector(".postActions-comments");
				commentBtn.addEventListener("click", postCommentBtnHandler);
				blacklist.push(postData.id);
				unseenPostsArray.push(postElem);
				postContainer.insertBefore(postElem, loadingGif);
			});
			if (firstLoad && unseenPostsArray.length > 0) {
				scrollHandler();
			}
		}
	})
	.catch(err => {
		console.log(err);
		if (typeof(err) == "object" && err.message != undefined)
			addPopupNotification(`Error while loading posts : ${err.message}.`);
		else
			addPopupNotification(`Error while loading posts : ${err.toString()}.`);
	})
	.finally(() => {
		loadingGif.classList.add("hidden");
		loading = false;
	});
}

function scrollHandler() {
	if (unseenPostsArray.length !== 0) {
		let containerRect = scrollableContainer == window 
			? { top: 0, bottom: window.innerHeight }
			: scrollableContainer.getBoundingClientRect();
		
		for (let i = unseenPostsArray.length - 1; i >= 0; i--) {
			let post = unseenPostsArray[i];
			let postImage = post.querySelector(".post-image");
			if (postImage) {
				let rect = postImage.getBoundingClientRect();
				let imageHeight = rect.height;
				
				let visibleTop = Math.max(rect.top, containerRect.top);
				let visibleBottom = Math.min(rect.bottom, containerRect.bottom);
				let visibleHeight = Math.max(0, visibleBottom - visibleTop);
				let visiblePercentage = (visibleHeight / imageHeight) * 100;
				
				if (visiblePercentage >= 90) {
					unseenPostsArray.splice(i, 1);

					fetchJson(`/api/gallery/postAction`, {
						method: "POST",
						headers: {
							"Content-Type": "application/json"
						},
						body: JSON.stringify({
							"type": "seen",
							"postId": parseInt(post.dataset.postId)
						})
					})
					.then(() => {
						blacklist = blacklist.filter(id => id != post.dataset.postId);
					})
					.catch(error => {});
				}
			}
		}
	};

	if (loading || endOfPosts)
		return;
	let cont = scrollableContainer == window ? document.documentElement : scrollableContainer;
	let scrollPosition = cont.scrollTop + cont.clientHeight;
	let scrollHeight = cont.scrollHeight;
	if (scrollHeight - scrollPosition < 300) {
		loadNextPosts();
	}
}

async function loadPostsSuggestions() {
	postTemplate = document.querySelector(".template-post");
	loadingGif = document.querySelector(".post-loading");
	postContainer = document.getElementById("posts");
	scrollableContainer = window.innerWidth <= 660 ? window : document.querySelector(".fitPageContainer");
	loadNextPosts(true);
	window.addEventListener("resize", () => {
		let newScrollableContainer = null;
		if (window.innerWidth <= 660)
			newScrollableContainer = window;
		else
			newScrollableContainer = document.querySelector(".fitPageContainer");
		if (scrollableContainer != newScrollableContainer) {
			scrollableContainer.removeEventListener("scroll", scrollHandler);
			scrollableContainer = newScrollableContainer;
			scrollableContainer.addEventListener("scroll", scrollHandler);
		}
	});
	scrollableContainer.addEventListener("scroll", scrollHandler);
}


document.addEventListener("DOMContentLoaded", () => {
	loadFollowSuggestions();
	loadPostsSuggestions();
})
