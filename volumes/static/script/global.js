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
				// todo check status 200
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
				// todo check status 200
				followText.dataset.following = data.success ? "0" : "1";
				followText.innerText = data.success ? followBtnVal : followBtnUndoVal;
			})
			.catch(error => {
				followText.dataset.following = "1";
			})
		}

	}
}

/**
 * 
 * @param {HTMLElement} container
 * @param {String} apiPath
 * @param {Function} loadNewElement
 * @param {Boolean} invertScrollDirection
 */
function loadPageOnScrollHandler(container, apiPath, loadNewElement, invertScrollDirection = false, getElementId, loadedElementsId = null) {
	if (getElementId != undefined && loadedElementsId == null)
		loadedElementsId = []
	let nextLoadPage = 0;
	// todo handle invertScrollDirection

	function loadPage(skipLoadingVerif=false) {
		if (!skipLoadingVerif && container.dataset.loading == "1")
			return;
		container.dataset.loading = "1";
		let pageNb = nextLoadPage++;
		fetch(apiPath + '/' + pageNb)
		.then(res => res.json())
		.then(data => {
			// todo check status 200
			data.forEach(element => {
				if (getElementId != undefined) {
					let uniqueId = getElementId(element);
					if (loadedElementsId.includes(uniqueId))
						return
					loadedElementsId.push(uniqueId)
				}
				loadNewElement(element)
			});
			container.dataset.loading = "0";
			refreshScrollEvents();
		})
		.catch(e => {
			container.dataset.loading = "0";
			console.error("Failed to load page", e);
		})
	}
	
	// handlers
	function onScroll() {
		if (container.scrollHeight - container.scrollTop - container.clientHeight === 0) {
			loadPage()
		}
	}

	let hovering = false;
	function onMouseWheel(event) {
		if (hovering) {
			let scrollDown = false;
			if (event.axis) {
				scrollDown = event.axis = event.VERTICAL_AXIS;
			} else {
				scrollDown = deltaY > 0;
			}
			if (scrollDown)
				loadPage()
		}
	}
	
	function mouseOver() {
		hovering = true;
	}
	
	function mouseOut() {
		hovering = false;
	}

	// todo trigger refreshScrollEvents on window size changed

	function refreshScrollEvents() {
		container.removeEventListener("scroll", onScroll)
		container.removeEventListener("mouseover", mouseOver);
		container.removeEventListener("mouseout", mouseOut);
		container.removeEventListener("mousewheel", onMouseWheel);
		container.removeEventListener("DOMMouseScroll", onMouseWheel);
		
		if (container.scrollHeight > container.clientHeight) {
			container.addEventListener("scroll", onScroll);
		} else {
			container.addEventListener("mouseover", mouseOver);
			container.addEventListener("mouseout", mouseOut);
			container.addEventListener("mousewheel", onMouseWheel);
			container.addEventListener("DOMMouseScroll", onMouseWheel);
		}
	}

	loadPage(true)
}