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
		if (this.search !== ""
			&& (element.dataset.searchVal == null || element.dataset.searchVal.search(this.search)) == -1)
			element.style.display = "none"; // todo : temp method, search can find value after multiple load scroll due to bad sql request

		this.floatingListElems.insertBefore(element, this.floatingListLoading);
	}

	onSearchType = () => {
		this.search = this.floatingListSearch.value;
		for (let child=this.floatingListElems.firstElementChild; child!==null; child=child.nextElementSibling) {
			if (child === this.floatingListLoading)
				continue;
			if (this.search !== ""
				&& (child.dataset.searchVal == null || child.dataset.searchVal.search(this.search)) == -1) {
				child.style.display = "none";
			} else {
				child.style.removeProperty("display");
			}
		}
		this.refreshEvents();
	}

	clearElems() {
		while (this.floatingListElems.childElementCount !== 1) {
			this.floatingListElems.removeChild(this.floatingListElems.firstElementChild);
		}
	}

	onBackClick = () => {
		this.removeEvents();
	}

	removeEvents() {
		this.floatingListSearch.removeEventListener("input", this.onSearchType);
		super.removeEvents();
	}

	refreshEvents() {
		super.refreshEvents();
		this.floatingListSearch.addEventListener("input", this.onSearchType);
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
				console.error(err);
				// todo add popup error
				this.closePopup();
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
	constructor(postId) {
		super("postPopup");

		// todo add popup loading gif system

		fetchJson(`/api/gallery/postDetail?postId=${postId}`)
		.then(data => {
			console.log(data);

			// header
			let authorPP = this.popup.querySelector(".postPopup-authorPP");
			authorPP.style.backgroundImage = `url('/profile_picture/${data.authorId}.png')`;
			authorPP.href = "/profil.php?username=" + data.authorUsername;

			let authorUsername = this.popup.querySelector(".postPopup-authorUsername");
			authorUsername.innerText = data.authorUsername;
			authorUsername.href = "/profil.php?username=" + data.authorUsername;

			let followBtn = this.popup.querySelector(".postPopup-followAuthor");
			if (current_userid == null || data.authorId == current_userid) {
				followBtn.style.display = "none";
			} else {
				followBtn.style.display = "block";
				followBtn.innerText = data.followingAuthor ? followBtnUndoVal : followBtnVal;
				followBtn.dataset.following = data.followingAuthor ? "1" : "0";
				followBtn.parentElement.dataset.userId = data.authorId;
				followBtn.addEventListener("click", followUserButton);
			}


			// post content
			let image = this.popup.querySelector(".postPopup-postImage");
			image.src = "/posts_picture/" + data.imagePath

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

			this.displayPopup();
		})
		.catch(error => {
			if (typeof(error) == "object" && error.message != undefined)
				addPopupNotification(`Error: ${error.message}.`);
			else
				addPopupNotification(`Error: ${error.toString()}.`);
			console.error(error);
			this.closePopup();
		})
	}
}