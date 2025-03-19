class floatingList extends loadPageOnScrollHandler {
	floatingListBack	= document.getElementsByClassName("floatingList-container")[0];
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
		this.floatingListBack.style.display = "block";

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
		if (event.target == this.floatingListBack) {
			this.removeEvents();
			this.floatingListBack.style.display = "none";
		}
	}

	removeEvents() {
		this.floatingListSearch.removeEventListener("input", this.onSearchType);
		this.floatingListBack.removeEventListener("click", this.onBackClick);
		super.removeEvents();
	}

	refreshEvents() {
		super.refreshEvents();
		this.floatingListSearch.addEventListener("input", this.onSearchType);
		this.floatingListBack.addEventListener("click", this.onBackClick);
	}
}