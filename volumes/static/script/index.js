const followSuggestionBtnVal = "Follow +"
const followSuggestionBtnUndoVal = "Unfollow -"


async function followSuggestedUser() {
	let followText = this;
	let followElem = this.parentElement;
	let state = followText.dataset.following;
	if (state !== "-1") {
		followText.dataset.following = "-1";
		if (state === "0") {
			followText.innerText = "Following..."; // todo animated three dot
			fetch("/api/users/" + followElem.dataset.targetid + "/follow")
			.then(resp => resp.json())
			.then(data => {
				followText.dataset.following = data.success ? "1" : "0";
				followText.innerText = data.success ? followSuggestionBtnUndoVal : followSuggestionBtnVal;
			})
			.catch(error => {
				followText.dataset.following = "0";
			})
		} else {
			followText.innerText = "Unfollowing..."; // todo animated three dot
			fetch("/api/users/" + followElem.dataset.targetid + "/unfollow")
			.then(resp => resp.json())
			.then(data => {
				followText.dataset.following = data.success ? "0" : "1";
				followText.innerText = data.success ? followSuggestionBtnVal : followSuggestionBtnUndoVal;
			})
			.catch(error => {
				followText.dataset.following = "1";
			})
		}

	}
}

async function loadFollowSuggestions() {
	let followSuggestionsBox = document.getElementById("fsb-list");
	fetch('/api/getFollowSuggestions', {
		method: 'GET'
	})
	.then(res => res.json())
	.then(data => {
		data.suggestions.forEach(user => {
			let elem = document.createElement("li");
			elem.classList.add("fsb-list-elem");
			elem.dataset.targetid = user.id;
			
			let infoContainer = document.createElement("div");
			infoContainer.classList.add("fsb-list-infoContainer");
			
			let pp = document.createElement("img");
			pp.src = "/defaultPP.jpg"; // todo get user pp
			pp.classList.add("fsb-list-pp");
			infoContainer.appendChild(pp);
			pp.addEventListener("click", () => {
				window.location.href = "/profil.php?username=" + user.username;
			});
			
			
			let userElem = document.createElement("span");
			userElem.innerText = user.username;
			userElem.classList.add("fsb-list-username");
			infoContainer.appendChild(userElem);
			userElem.addEventListener("click", () => {
				window.location.href = "/profil.php?username=" + user.username;
			});

			elem.appendChild(infoContainer);

			let followBtn = document.createElement("span");
			followBtn.innerText = followSuggestionBtnVal;
			followBtn.classList.add("fsb-list-followBtn");
			followBtn.dataset.following = "0";
			followBtn.addEventListener("click", followSuggestedUser);
			elem.appendChild(followBtn);

			followSuggestionsBox.appendChild(elem);
		});
	})
	.catch(err => {
		console.error("Failed to load follow suggestions", err)
	});
}

document.addEventListener("DOMContentLoaded", () => {
	loadFollowSuggestions()
})
