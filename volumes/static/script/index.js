async function loadFollowSuggestions() {
	let followSuggestionsBox = document.getElementById("fsb-list");
	fetch('/api/getFollowSuggestions', {
		method: 'GET'
	})
	.then(res => res.json())
	.then(data => {
				// todo check status 200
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
		console.error("Failed to load follow suggestions", err)
	});
}

document.addEventListener("DOMContentLoaded", () => {
	loadFollowSuggestions()
})
