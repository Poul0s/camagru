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

document.addEventListener("DOMContentLoaded", () => {
	loadFollowSuggestions()
})
