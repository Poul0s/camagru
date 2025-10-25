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
			followText.innerText = "Following";
			followText.classList.add("loadingEllipsis");
			fetchJson("/api/users/follow?user_id=" + followElem.dataset.userId)
			.then(data => {
				followText.dataset.following = data.success ? "1" : "0";
				followText.innerText = data.success ? (followText.dataset.unfollowText || followBtnUndoVal) : (followText.dataset.followText || followBtnVal);
				followText.classList.remove("loadingEllipsis");
			})
			.catch(error => {
				if (typeof(error) == "object" && error.message != undefined)
					addPopupNotification(`Error: ${error.message}.`);
				else
					addPopupNotification(`Error: ${error.toString()}.`);
				followText.dataset.following = "0";
				followText.classList.remove("loadingEllipsis");
			})
		} else {
			followText.innerText = "Unfollowing";
			followText.classList.add("loadingEllipsis");
			fetchJson("/api/users/unfollow?user_id=" + followElem.dataset.userId)
			.then(data => {
				followText.dataset.following = data.success ? "0" : "1";
				followText.innerText = data.success ? (followText.dataset.followText || followBtnVal) : (followText.dataset.unfollowText || followBtnUndoVal);
				followText.classList.remove("loadingEllipsis");
			})
			.catch(error => {
				if (typeof(error) == "object" && error.message != undefined)
					addPopupNotification(`Error: ${error.message}.`);
				else
					addPopupNotification(`Error: ${error.toString()}.`);
				followText.dataset.following = "1";
				followText.classList.remove("loadingEllipsis");
			})
		}

	}
}

class loadPageOnScrollHandler {
	constructor(container, apiPath, loadNewElement, invertScrollDirection, getElementId, horizontalScroll = false) {
		this.container				= container;
		this.apiPath				= apiPath;
		this.loadNewElement			= loadNewElement;
		this.invertScrollDirection	= invertScrollDirection;
		this.getElementId			= getElementId;
		this.loadedElementsId		= new Array();
		this.currentPage			= -1;
		this.hoveringContainer		= false
		this.ignoreNextScroll		= false
		this.horizontalScroll		= horizontalScroll
	}

	clearLoadedIds() {
		while (this.loadedElementsId.pop() !== undefined) {};
		this.currentPage = -1;
	}

	setApiPath(newPath) {
		this.apiPath = newPath;
	}

	getApiPath() {
		return this.apiPath;
	}

	start() {
		this.loadPage(true);
		return this;
	}

	addLoadedElementId(id) {
		this.loadedElementsId.push(id);
	}

	LoadNewElement(element) {
		this.loadNewElement(element)
	}

	loadPage(skipLoadingVerif = false) {
		if (!skipLoadingVerif && this.container.dataset.loading == "1")
			return;
		let scrollHeight = this.horizontalScroll ? this.container.scrollWidth : this.container.scrollHeight;
		this.container.dataset.loading = "1";
		let pageNb = ++this.currentPage;
		let url = new URL(this.apiPath, window.location.origin);
		url.searchParams.set('page', pageNb);
		fetchJson(url)
		.then(data => {
			data.forEach(element => {
				if (this.getElementId != undefined) {
					let uniqueId = this.getElementId(element);
					if (this.loadedElementsId.includes(uniqueId))
						return
					this.loadedElementsId.push(uniqueId)
				}
				this.LoadNewElement(element);
			});
			this.ignoreNextScroll = true;
			this.container.dataset.loading = "0";
			let containerScrollHeight = this.horizontalScroll ? this.container.scrollWidth : this.container.scrollHeight;
			let clientHeight = this.horizontalScroll ? this.container.clientWidth : this.container.clientHeight;
			if (this.invertScrollDirection && scrollHeight !== containerScrollHeight && containerScrollHeight > clientHeight) {
				if (this.horizontalScroll) {
					this.container.scrollLeft += this.container.scrollWidth - scrollHeight
				} else {
					this.container.scrollTop += this.container.scrollHeight - scrollHeight
				}
			}
			this.refreshEvents();
		})
		.catch(e => {
			this.container.dataset.loading = "0";
			if (typeof(e) == "object" && e.message != undefined)
				addPopupNotification(`Error while loading page : ${e.message}.`);
			else
				addPopupNotification(`Error while loading page : ${e.toString()}.`);
			
		})
	}

	// event handlers
	onScroll = () => {
		if (this.ignoreNextScroll) {
			this.ignoreNextScroll = false;
			return
		}
		let loadPage = false;
		if (this.horizontalScroll) {
			if (this.invertScrollDirection ? this.container.scrollLeft === 0
				: this.container.scrollWidth - this.container.scrollLeft - this.container.clientWidth <= 1) {
				loadPage = true;
			}
		} else {
			if (this.invertScrollDirection ? this.container.scrollTop === 0
				: this.container.scrollHeight - this.container.scrollTop - this.container.clientHeight <= 1) {
				loadPage = true;
			}
		}
		if (loadPage) {
			this.loadPage()
		}
	}

	onMouseWheel = (event) => {
		if (this.hoveringContainer) {
			let scrollDir = 0;
			if (event.axis) {
				if (event.axis == (this.horizontalScroll ? event.HORIZONTAL_AXIS : event.VERTICAL_AXIS)) {
					scrollDir = event.detail;
				}
			} else {
				scrollDir = this.horizontalScroll ? event.deltaX : event.deltaY;
			}
			if (this.invertScrollDirection ? scrollDir < 0 : scrollDir > 0)
				this.loadPage()
		}
	}

	mouseOver = () => {
		this.hoveringContainer = true;
	}
	
	mouseOut = () => {
		this.hoveringContainer = false;
	}

	removeEvents() {
		this.container.removeEventListener("scroll", this.onScroll)
		this.container.removeEventListener("mouseover", this.mouseOver);
		this.container.removeEventListener("mouseout", this.mouseOut);
		this.container.removeEventListener("mousewheel", this.onMouseWheel);
		this.container.removeEventListener("DOMMouseScroll", this.onMouseWheel);
	}

	refreshEvents() {
		this.removeEvents();
		if (this.horizontalScroll ? this.container.scrollWidth > this.container.clientWidth : this.container.scrollHeight > this.container.clientHeight) {
			this.container.addEventListener("scroll", this.onScroll);
		} else {
			this.ignoreNextScroll = false;
			this.container.addEventListener("mouseover", this.mouseOver);
			this.container.addEventListener("mouseout", this.mouseOut);
			this.container.addEventListener("mousewheel", this.onMouseWheel);
			this.container.addEventListener("DOMMouseScroll", this.onMouseWheel);
		}
	}
}

function fetchJson() {
	let args = arguments
	return new Promise((res, rej) => {
		fetch(...args)
		.then(async resp => {
			if (resp.ok) {
				res(await resp.json())
			} else {
				if (resp.headers.get("content-type").startsWith("application/json")) {
					let data = await resp.json();
					if (typeof(data) == "object") {
						data._statusCode = resp.status;
					}
					rej(data);
				} else {
					rej(`Error while fetching api ${resp.status} (${resp.statusText})`)
				}
			}
		})
		.catch(err => {
			rej(`Error while fetching api : ${err.toString()}`);
		})
	})
}

function convertBlobToBase64(blobUrl) {
	return new Promise((res, rej) => {
		var reader = new FileReader();
		reader.readAsDataURL(blobUrl); 
		reader.onloadend = function() {
			res(reader.result);
		}
		reader.onerror = function(err) {
			rej(err);
		}
	})
}

function reduceNumberText(number) {
	if (typeof(number) != "number")
		return "NaN";
	if (number < 1000)
		return number.toString();
	if (number < 1000000)
		return (number / 1000).toFixed(1).replace(/\.0$/, '') + "K";
	if (number < 1000000000)
		return (number / 1000000).toFixed(1).replace(/\.0$/, '') + "M";
	return (number / 1000000000).toFixed(1).replace(/\.0$/, '') + "B";
}