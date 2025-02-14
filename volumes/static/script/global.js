const followBtnVal = "Follow +"
const followBtnUndoVal = "Unfollow -"

String.prototype.urlify = function() {
	return this.replace(/[%&\/#]/g, c => "%" + c.charCodeAt(0).toString(16));
}

async function followUserButton() {
	let followText = this;
	let followElem = this.parentElement;
	let state = followText.dataset.following;
	if (state !== "-1") {
		followText.dataset.following = "-1";
		if (state === "0") {
			followText.innerText = "Following..."; // todo animated three dot
			fetch("/api/users/" + followElem.dataset.userId + "/follow")
			.then(resp => resp.json())
			.then(data => {
				followText.dataset.following = data.success ? "1" : "0";
				followText.innerText = data.success ? followBtnUndoVal : followBtnVal;
			})
			.catch(error => {
				followText.dataset.following = "0";
			})
		} else {
			followText.innerText = "Unfollowing..."; // todo animated three dot
			fetch("/api/users/" + followElem.dataset.userId + "/unfollow")
			.then(resp => resp.json())
			.then(data => {
				followText.dataset.following = data.success ? "0" : "1";
				followText.innerText = data.success ? followBtnVal : followBtnUndoVal;
			})
			.catch(error => {
				followText.dataset.following = "1";
			})
		}

	}
}