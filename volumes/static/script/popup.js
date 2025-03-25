{
	let displayPopup = function (dispPopup) {
		let popupBack = document.getElementsByClassName("popup-container")[0];
		popupBack.style.display = "block";
		for (let popup of document.getElementsByClassName("popup")) {
			if (popup == dispPopup)
				popup.style.removeProperty("display");
			else
				popup.style.display = "none";
		}
	}

	var floatingList = class extends loadPageOnScrollHandler {
		popupBack			= document.getElementsByClassName("popup-container")[0];
		floatingList		= document.getElementsByClassName("floatingList")[0];
		floatingListTitle	= this.floatingList.getElementsByClassName("floatingList-title")[0];
		floatingListSearch	= this.floatingList.getElementsByClassName("floatingList-search")[0];
		floatingListElems	= this.floatingList.getElementsByClassName("floatingList-elements")[0];
		floatingListLoading	= this.floatingList.getElementsByClassName("floatingList-loadingGif")[0];
		search;
	
		constructor(title, apiPath, loadNewElement, getElementId) {
			super(undefined, apiPath, null, false, getElementId);
			super.container = this.floatingListElems;
	
			this.search = "";
			this.floatingListTitle.innerText = title;
			this.loadNewElement = loadNewElement;
			this.clearElems();

			displayPopup(this.floatingList);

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
	
		onBackClick = (event) => {
			if (event.target == this.popupBack) {
				this.removeEvents();
				this.popupBack.style.display = "none";
			}
		}
	
		removeEvents() {
			this.floatingListSearch.removeEventListener("input", this.onSearchType);
			this.popupBack.removeEventListener("click", this.onBackClick);
			super.removeEvents();
		}
	
		refreshEvents() {
			super.refreshEvents();
			this.floatingListSearch.addEventListener("input", this.onSearchType);
			this.popupBack.addEventListener("click", this.onBackClick);
		}
	}
	
	var emptyPopup = class {
		popupBack	= document.getElementsByClassName("popup-container")[0];
		popup		= document.getElementsByClassName("emptyPopup")[0];
	
		constructor(content) {
			displayPopup(this.popup);
			this.popupBack.addEventListener("click", this.onBackClick);

			this.popup.innerHTML = "";
			this.popup.appendChild(content);
		}

		onBackClick = (event) => {
			if (event.target == this.popupBack) {
				this.removeEvents();
				this.popupBack.style.display = "none";
			}
		}
	
		removeEvents() {
			this.popupBack.removeEventListener("click", this.onBackClick);
		}
	}
}
