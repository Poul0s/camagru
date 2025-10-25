class Popup {
	popupBack	= document.getElementsByClassName("popup-container")[0];
	closeEvent	= null;
	closed		= true;

	constructor(type, closeEvent) {
		this.popup = document.getElementsByClassName(type)[0];
		if (closeEvent) {
			this.closeEvent = closeEvent;
		}
	}

	displayPopup() {
		this.closed = false;
		this.popupBack.style.display = "block";
		for (let popup of document.getElementsByClassName("popup")) {
			if (popup == this.popup)
				popup.style.removeProperty("display");
			else
				popup.style.display = "none";
		}
		this.popupBack.addEventListener("click", this.onBackClick);
	}

	closePopup(disableClose = false) {
		if (!this.closed) {
			this.closed = true;
			this.removeEvents();
			this.popupBack.style.display = "none";
			if (this.closeEvent && !disableClose)
				this.closeEvent();
		}
	}

	onBackClick = (event) => {
		if (event.target == this.popupBack) {
			this.closePopup();
		}
	}

	removeEvents() {
		this.popupBack.removeEventListener("click", this.onBackClick);
	}
}

class FloatingList extends loadPageOnScrollHandler {
	constructor(title, apiPath, loadNewElement, getElementId) {
		super(undefined, apiPath, null, false, getElementId);
		
		this.popup = new Popup("floatingList", this.onBackClick);
		this.floatingListTitle = this.popup.popup.getElementsByClassName("floatingList-title")[0];
		this.floatingListSearch = this.popup.popup.getElementsByClassName("floatingList-search")[0];
		this.floatingListElems = this.popup.popup.getElementsByClassName("floatingList-elements")[0];
		this.floatingListLoading = this.popup.popup.getElementsByClassName("floatingList-loadingGif")[0];
		this.search = "";
	
		super.container = this.floatingListElems;



		this.floatingListTitle.innerText = title;
		this.loadNewElement = loadNewElement;
		this.clearElems();

		this.popup.displayPopup();

		super.start();
	}

	LoadNewElement(data) {
		let element = this.loadNewElement(data);
		this.floatingListElems.insertBefore(element, this.floatingListLoading);
	}

	clearElems() {
		while (this.floatingListElems.childElementCount !== 1) {
			this.floatingListElems.removeChild(this.floatingListElems.firstElementChild);
		}
	}

	onBackClick = () => {
		this.removeEvents();
	}

	submitSearch() {
		if (this.floatingListSearch.value != this.search) {
			this.search = this.floatingListSearch.value;
			let url = new URL(this.apiPath, window.location.origin);
			if (this.search !== "")
				url.searchParams.set('search', this.search);
			else
				url.searchParams.delete('search');
			this.setApiPath(url);
			this.clearLoadedIds();
			this.clearElems();
			this.loadPage(true);
		}
	}


	searchKeyup = (event) => {
		if (event.key == "Enter")
			this.submitSearch();
	}
	onSearchType = () => {
		this.submitSearch();
	}

	removeEvents() {
		this.floatingListSearch.removeEventListener("keyup", this.searchKeyup);
		this.floatingListSearch.removeEventListener("search", this.onSearchType);
		super.removeEvents();
	}

	refreshEvents() {
		super.refreshEvents();
		this.floatingListSearch.addEventListener("keyup", this.searchKeyup);
		this.floatingListSearch.addEventListener("search", this.onSearchType);
	}
}

class EmptyPopup extends Popup {
	constructor(content) {
		super("emptyPopup");

		this.popup.innerHTML = "";
		this.popup.appendChild(content);

		this.displayPopup();
	}
}

class InputPopup extends Popup {
	result				= undefined;
	getResultResolve	= undefined;

	constructor(title, inputs) {
		super("inputPopup");
		this.inputElementsContainer = this.popup.getElementsByClassName("inputPopup-elements")[0];
		
		let titleDOMElem = this.popup.getElementsByClassName("popupInput-title")[0];
		titleDOMElem.innerText = title;

		while (this.inputElementsContainer.childElementCount !== 0) {
			this.inputElementsContainer.removeChild(this.inputElementsContainer.firstElementChild);
		}

		if (typeof(inputs.then) === "function") {
			this.displayPopup();
			let loadingGif = document.createElement("img");
			loadingGif.src = "/loading.gif";
			loadingGif.classList.add("inputPopup-loadingGif");
			this.inputElementsContainer.appendChild(loadingGif);
			inputs.then(inputsArray => {
				if (this.result !== undefined)
					return ;
				this.inputElementsContainer.removeChild(loadingGif);
				this.setupInputs(inputsArray);
			}).catch(err => {
				this.closePopup();
				addPopupNotification("Failed to load inputs: " + err.message);
			});
		} else {
			this.setupInputs(inputs);
			this.displayPopup();
		}
	}

	setupInputs(inputs) {
		if (this.result !== undefined)
			return ;
		for (let input of inputs) {
			switch (typeof(input)) {
				case "string":
					let DOMTextElem = document.createElement("span");
					DOMTextElem.classList.add("inputPopup-text");
					DOMTextElem.innerText = input;
					this.inputElementsContainer.appendChild(DOMTextElem);
					break;
				case "object":
					let DOMElem = document.createElement("input");
					DOMElem.classList.add("inputPopup-input");
					DOMElem.setAttribute("name", input.name);
					DOMElem.setAttribute("type", input.type || "text");
					if (input.placeholder)
						DOMElem.setAttribute("placeholder", input.placeholder);
					if (input.required)
						DOMElem.setAttribute("required", input.required);
						
					this.inputElementsContainer.appendChild(DOMElem);
					break;
				default:
					console.error("Invalid input description", input);
					continue ;
			}
		}
		let submitElem = document.createElement("button");
		submitElem.classList.add("inputPopup-submit");
		submitElem.addEventListener("click", () => {
			let result = {};
			let inputs = this.inputElementsContainer.getElementsByClassName("inputPopup-input");
			let failed = false;
			for (let input of inputs) {
				result[input.name] = input.value;
				if (!input.checkValidity()) {
					input.reportValidity()
					failed = true;
				}
			}
			if (!failed)
				this.finish(result);
		});
		submitElem.innerText = "Submit";
		this.inputElementsContainer.appendChild(submitElem);
	}

	finish(result) {
		this.result = result;
		if (this.getResultResolve) {
			this.getResultResolve(result);
		}
		this.closePopup(false);
	}

	closeEvent = () => {
		this.finish(null);
	}

	// WARNING: must not be used if a getResult promise is still running.
	getResult() {
		return new Promise((res) => {
			if (this.result !== undefined) {
				res(this.result);
			} else {
				this.getResultResolve = res;
			}
		})
	}
}

class PostPopup extends Popup {

	static watcher = null;

	constructor(postId) {
		super("postPopup");
		this.toggleLoading(true);

		fetchJson(`/api/gallery/postDetail?postId=${postId}`)
		.then(data => {
			this.toggleLoading(false);

			// header
			let authorPP = this.popup.querySelector(".postPopup-authorPP");
			authorPP.style.backgroundImage = `url('/profile_picture/${data.authorId}.png')`;
			authorPP.href = "/profil.php?username=" + data.authorUsername;

			let authorUsername = this.popup.querySelector(".postPopup-authorUsername");
			authorUsername.innerText =  data.authorDisabled ? "deleted_" + data.authorId : data.authorUsername;
			authorUsername.href = "/profil.php?username=" + data.authorUsername;

			let followBtn = this.popup.querySelector(".postPopup-followAuthor");
			if (current_userid == null || data.authorId == current_userid) {
				followBtn.style.display = "none";
			} else {
				followBtn.style.display = "block";
				followBtn.innerText = data.followingAuthor ? followBtnUndoVal : followBtnVal;
				followBtn.dataset.following = data.followingAuthor ? "1" : "0";
				followBtn.parentElement.dataset.userId = data.authorId;
				followBtn.onclick = followUserButton;
			}

			if (current_userid != null && data.authorId == current_userid) {
				let deleteBtn = this.popup.querySelector(".postPopup-delete");
				deleteBtn.style.display = "block";
				deleteBtn.onclick = () => {
					if (window.confirm("Are you sure you want to delete this post? This action cannot be undone.")) {
						fetchJson(`/api/gallery/postAction`, {
							method: "POST",
							headers: {
								"Content-Type": "application/json"
							},
							body: JSON.stringify({
								"type": "delete",
								"postId": postId
							})
						})
						.then(() => {
							location.reload();
						})
						.catch(error => {
							if (typeof(error) == "object" && error.message != undefined)
								addPopupNotification(`Error: ${error.message}.`);
							else
								addPopupNotification(`Error: ${error.toString()}.`);
						});
					}
				};
			} else {
				let deleteBtn = this.popup.querySelector(".postPopup-delete");
				deleteBtn.style.display = "none";
			}


			// post content
			let image = this.popup.querySelector(".postPopup-postImage");
			image.src = "/posts_picture/" + data.imagePath

			let description = this.popup.querySelector(".postPopup-postDescription");
			description.classList.remove("expanded");
			let expanded = false;
			data.description = data.description || "";
			let descriptionNoNl = data.description.replace(/\n/g, " ");
			description.innerText = descriptionNoNl;
			description.onclick = () => {
				expanded = !expanded;
				if (expanded) {
					description.classList.add("expanded");
					description.innerText = data.description;
					description.scrollTop = 0;
				} else {
					description.classList.remove("expanded");
					description.innerText = descriptionNoNl;
				}
			}

			// post actions
			let likeBtn = this.popup.querySelector(".postPopup-like");
			likeBtn.onclick = (event) => {
				if (current_userid == null) {
					window.location.href = "/auth/login.php";
				} else {
					likeBtn.dataset.like = likeBtn.dataset.like == "0" ? "1" : "0";
					let newNb = data.nbLikes - (data.liked ? 1 : 0) + (likeBtn.dataset.like == "1" ? 1 : 0);
					nbLikesElem.innerText = reduceNumberText(newNb);
					fetchJson(`/api/gallery/postAction`, {
						method: "POST",
						headers: {
							"Content-Type": "application/json"
						},
						body: JSON.stringify({
							"type": "like",
							"postId": postId,
							"toggle": likeBtn.dataset.like == "1"
						})
					})
					.then(() => {})
					.catch(error => {
						if (typeof(error) == "object" && error.message != undefined)
							addPopupNotification(`Error: ${error.message}.`);
						else
							addPopupNotification(`Error: ${error.toString()}.`);
					})
				}
			}
			likeBtn.dataset.like = data.liked ? "1" : "0";

			let nbLikesElem = this.popup.querySelector(".postPopup-nbLikes");
			nbLikesElem.innerText = reduceNumberText(data.nbLikes);

			// comments

			function getCommentId(data) {
				return data.id;
			}

			function commentOpenProfil() {
				window.location.href = "/profil.php?username=" + this.closest(".postPopup-cL-comment").dataset.authorUsername;

			}

			let loadingGif = this.popup.querySelector(".postPopup-cL-loadingGif");
			function addCommentElem(data) {
				let commentElem = document.createElement("div");
				commentElem.classList.add("postPopup-cL-comment");
				commentElem.dataset.authorUsername = data.authorUsername;

				let authorPP = document.createElement("img");
				authorPP.classList.add("postPopup-cL-pp");
				authorPP.src = "/profile_picture/" + data.authorId + ".png";
				authorPP.onclick = commentOpenProfil;
				commentElem.appendChild(authorPP);

				let contentDiv = document.createElement("div");
				contentDiv.classList.add("postPopup-cL-content");
				commentElem.appendChild(contentDiv);

				let username = document.createElement("span");
				username.classList.add("postPopup-cL-username", "text-ellipsis");
				username.innerText = data.authorDisabled ? "deleted_" + data.authorId : data.authorUsername;
				username.onclick = commentOpenProfil;
				contentDiv.appendChild(username);

				let text = document.createElement("p");
				text.classList.add("postPopup-cL-text");
				text.innerText = data.content;
				contentDiv.appendChild(text);

				commentsContainer.insertBefore(commentElem, loadingGif);
			}

			let path = "/api/gallery/getComments?postId=" + postId;
			let commentsContainer = this.popup.querySelector(".postPopup-commentsList");
			while (commentsContainer.childElementCount > 1) {
				commentsContainer.removeChild(commentsContainer.firstElementChild);
			}
			if (this.watcher != null)
				this.watcher.removeEvents();
			this.watcher = new loadPageOnScrollHandler(commentsContainer, path, addCommentElem, false, getCommentId);
			this.watcher.start();

			// comment submission
			let commentInput = this.popup.querySelector(".postPopup-cF-input");
			let commentSubmit = this.popup.querySelector(".postPopup-cF-send");

			if (current_userid == null) {
				commentInput.setAttribute("disabled", "disabled");
				commentInput.setAttribute("placeholder", "Log in to post a comment.");
				commentSubmit.onclick = () => {
					window.location.href = "/auth/login.php";
				}
				commentSubmit.innerText = "Log in";
			} else {
				commentInput.removeAttribute("disabled");
				commentInput.setAttribute("placeholder", "Write a comment...");
				commentSubmit.onclick = () => {
					let content = commentInput.value;
					if (content.length === 0 || content.length > 512) {
						addPopupNotification("Error : Comment empty or too long.");
						return;
					}
					commentInput.value = "";
					fetchJson(`/api/gallery/postAction`, {
						method: "POST",
						headers: {
							"Content-Type": "application/json"
						},
						body: JSON.stringify({
							"type": "comment",
							"postId": postId,
							"content": content
						})
					})
					.then(data => {
						addCommentElem({
							id: data.commentId,
							authorId: current_userid,
							authorUsername: current_username,
							content: content
						});
					})
					.catch(error => {
						if (typeof(error) == "object" && error.message != undefined)
							addPopupNotification(`Error: ${error.message}.`);
						else
							addPopupNotification(`Error: ${error.toString()}.`);
					})
				}
				commentSubmit.innerText = "send";
			}

		})
		.catch(error => {
			if (typeof(error) == "object" && error.message != undefined)
				addPopupNotification(`Error: ${error.message}.`);
			else
				addPopupNotification(`Error: ${error.toString()}.`);
			this.closePopup();
		})
		this.displayPopup();
	}

	toggleLoading(toggle) {
		for (let child of this.popup.children) {
			if (child.classList && child.classList.contains("postPopup-loadingGif")) {
				child.style.display = toggle ? "block" : "none";
			} else {
				if (toggle) {
					child.style.display = "none";
				} else {
					child.style.removeProperty("display");
				}
			}
		}
	}

	closeEvent = () => {
		if (this.watcher != null) {
			this.watcher.removeEvents();
		}
	}
}