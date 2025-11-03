const postImage = document.getElementById("postImage");
const postImageVideo = document.getElementById("postImage-cam");
const postImagePic = document.getElementById("postImage-pic");
const postImageTakePic = document.getElementById("postImage-takePic");
const postImagePicLoader = document.getElementById("postImage-picLoader");
const postImageImportPic = document.getElementById("postImage-importPic");
let currentBackgroundFilter = null;
let addedFilters = []
let loaded = false;
let posting = false;

const width = postImage.clientWidth;
const height = postImage.clientHeight;

function imageLoaded(imported=false) {
	loaded = true;
	postImageVideo.style.display = "none";
	postImageTakePic.style.display = "none";
	postImagePic.style.display = "block";
	if (imported) {
		postImagePic.classList.add("coverImg");
	}
	let confirmBtn = document.getElementById("completeImage");
	
	if (currentBackgroundFilter != null)
		confirmBtn.removeAttribute("disabled");
	confirmBtn.onclick = async () => {
		if (posting)
			return;
		posting = true;
		document.getElementById("loadingOverlay").style.display = "flex";

		let description = document.getElementById("imageDescription").value || "";
		let data = {}
		if (currentBackgroundFilter)
			data.background = currentBackgroundFilter.dataset.imgId;
		data.addedFilters = [];
		let pictureRect = postImagePic.getBoundingClientRect();
		addedFilters.forEach(ele => {
			let rect = ele.getBoundingClientRect();
			let posX = (rect.left - pictureRect.left) / pictureRect.width;
			let posY = (rect.top - pictureRect.top) / pictureRect.height;
			let ratioSizeX = rect.width / pictureRect.width;
			let ratioSizeY = rect.height / pictureRect.height;

			data.addedFilters.push({
				"img": ele.dataset.imgId,
				"x": posX,
				"y": posY,
				"sizex": ratioSizeX,
				"sizey": ratioSizeY,
			});
		})
		data.picture = postImagePic.src;
		data.description = description;
		fetchJson("/api/postImage", {
			method: "POST",
			headers: {
				"Content-Type": "application/json"
			},
			body: JSON.stringify(data)
		})
		.then(res => {
			addPopupNotification("Post successfully published.", 1, true);
			window.location.href = "/profil.php?postId=" + res.id;
		})
		.catch(error => {
			if (typeof(error) == "object" && error.message != undefined)
				addPopupNotification(`Error: ${error.message}.`);
			else
				addPopupNotification(`Error: ${error.toString()}.`);
			posting = false;
			document.getElementById("loadingOverlay").style.display = "none";
		})
	}
}

function enableFilterSelection() {
	const filtersDropBox = document.getElementById("postImage-filters");
	filtersDropBox.style.display = "block";

	let currentDragginElement = null;
	let touchStartData = null;

	function filterDomElemOnClick(event) {
		if (currentBackgroundFilter == this) {
			this.dataset.active = "0";
			filtersDropBox.style.backgroundImage = "";
			currentBackgroundFilter = null;
			document.getElementById("postImage-takePic").setAttribute("disabled", "");
			if (loaded)
				document.getElementById("completeImage").setAttribute("disabled", "");
		} else {
			if (currentBackgroundFilter !== null)
				currentBackgroundFilter.dataset.active = "0";
			else {
				document.getElementById("postImage-takePic").removeAttribute("disabled");
				if (loaded)
					document.getElementById("completeImage").removeAttribute("disabled");
			}
			currentBackgroundFilter = this;
			this.dataset.active = "1";
			filtersDropBox.style.backgroundImage = `url('${this.src}')`;
		}
	}

	function filterDomElemOnDrag(event) {
		let boundingRect = this.getBoundingClientRect();
		currentDragginElement = {
			element: this,
			offsetX: event.clientX - boundingRect.x,
			offsetY: event.clientY - boundingRect.y,
		};
	}

	

	function filterDomElementOnTouchEnd() {
		if (touchStartData != null) {
			touchStartData.startElem.removeEventListener("touchend", filterDomElementOnTouchEnd);
			touchStartData.startElem.removeEventListener("touchmove", filterDomElementOnTouchMove);
			if (touchStartData.timeout != null) {
				clearTimeout(touchStartData.timeout);
			} else {
				if (currentDragginElement != null) {
					dropAtPosition(parseInt(currentDragginElement.element.style.left), parseInt(currentDragginElement.element.style.top));
				}
			}
			touchStartData = null;
		}
	}

	function filterDomElementOnTouchStart(e) {
		let touchLocation = e.targetTouches[0];
		let elem = this;
		touchStartData = {
			startX: touchLocation.pageX,
			startY: touchLocation.pageY,
			startElem: elem,
			timeout: null
		};

		elem.addEventListener("touchend", filterDomElementOnTouchEnd);
		elem.addEventListener("touchmove", filterDomElementOnTouchMove);
		touchStartData.timeout = setTimeout(() => {
			touchStartData.timeout = null;
			e.preventDefault();
			if (navigator.vibrate && navigator.userActivation?.hasBeenActive)
				navigator.vibrate(50);
		}, 400);
	}

	function filterDomElementOnTouchMove(e) {
		if (touchStartData == null)
			return;
		if (touchStartData.timeout != null) {
			filterDomElementOnTouchEnd();
			return;
		}
		e.preventDefault();
		let elem = this;
		

		if (this.classList.contains("filterPictureInserted")) {
			elem = this;
		} else {
			if (currentDragginElement != null && currentDragginElement.element.dataset.imgId === this.dataset.imgId) {
				elem = currentDragginElement.element;
			} else {
				elem = this.cloneNode(true);
				elem.classList.remove('filterPicture');
				elem.classList.add("filterPictureInserted");

				elem.addEventListener("touchstart", filterDomElementOnTouchStart);
				elem.addEventListener("contextmenu", (e) => e.preventDefault());

				let width = this.clientWidth / filtersDropBox.clientWidth * 100;
				let height = this.clientHeight / filtersDropBox.clientHeight * 100;
				elem.style.width = width + "%";
				elem.style.height = height + "%";
				filtersDropBox.appendChild(elem);
			}
		}

		let boundingRect = elem.getBoundingClientRect();
		let contBoundingRect = filtersDropBox.getBoundingClientRect();


		let touchLocation = e.targetTouches[0];
		let locationX = touchLocation.pageX - contBoundingRect.left - (boundingRect.width / 2);
		let locationY = touchLocation.pageY - contBoundingRect.top - (boundingRect.height / 2);

		elem.style.left = locationX + "px";
		elem.style.top = locationY + "px";
		currentDragginElement = {
			element: elem,
			offsetX: 0,
			offsetY: 0,
			fromTouchMove: true
		};
	}

	let filtersDOMElem = document.getElementsByClassName("filterPicture");
	for (let filterDOMElem of filtersDOMElem) {
		filterDOMElem.addEventListener("click", filterDomElemOnClick);
		filterDOMElem.addEventListener("dragstart", filterDomElemOnDrag);
		filterDOMElem.addEventListener("touchstart", filterDomElementOnTouchStart);
		filterDOMElem.addEventListener("contextmenu", (e) => e.preventDefault());
	}

	document.addEventListener("dragover", (event) => {
		if (currentDragginElement != null)
			event.preventDefault();
	})

	function dropAtPosition(x, y) {
		let dropX = x - currentDragginElement.offsetX;
		let dropY = y - currentDragginElement.offsetY;
		let filtersDropBoxRect = filtersDropBox.getBoundingClientRect();

		
		if (dropX < filtersDropBoxRect.right
			&& dropX + currentDragginElement.element.clientWidth > filtersDropBoxRect.left
			&& dropY < filtersDropBoxRect.bottom
			&& dropY + currentDragginElement.element.clientHeight > filtersDropBoxRect.top) {

			let newElem = currentDragginElement.element.classList.contains("filterPicture");
			let DOMElem = newElem ? currentDragginElement.element.cloneNode(true) : currentDragginElement.element;

			if (currentDragginElement.fromTouchMove) {
				DOMElem.style.left = ((dropX) / filtersDropBox.clientWidth * 100) + "%";
				DOMElem.style.top = ((dropY) / filtersDropBox.clientHeight * 100) + "%";
			} else {
				DOMElem.style.left = ((dropX - filtersDropBoxRect.left) / filtersDropBox.clientWidth * 100) + "%";
				DOMElem.style.top = ((dropY - filtersDropBoxRect.top) / filtersDropBox.clientHeight * 100) + "%";
				let width = currentDragginElement.element.clientWidth / filtersDropBox.clientWidth * 100;
				let height = currentDragginElement.element.clientHeight / filtersDropBox.clientHeight * 100;
				DOMElem.style.width = width + "%";
				DOMElem.style.height = height + "%";
			}
			if (newElem) {
				DOMElem.classList.remove('filterPicture');
				DOMElem.classList.add('filterPictureInserted');
				addedFilters.push(DOMElem);
				filtersDropBox.appendChild(DOMElem);
				DOMElem.addEventListener("dragstart", filterDomElemOnDrag);
				DOMElem.addEventListener("touchstart", filterDomElementOnTouchStart);
				DOMElem.addEventListener("contextmenu", (e) => e.preventDefault());
			} else if (currentDragginElement.fromTouchMove && !addedFilters.includes(currentDragginElement.element)) {
				addedFilters.push(currentDragginElement.element);
			}
		} else if (currentDragginElement.element.classList.contains("filterPictureInserted")) {
			let index = addedFilters.findIndex(e => e === currentDragginElement.element);
			if (index !== -1) {
				addedFilters.splice(index, 1);
				filtersDropBox.removeChild(currentDragginElement.element);
			}
		}
		currentDragginElement = null;
	}

	document.addEventListener("drop", (event) => {
		if (currentDragginElement != null) {
			event.preventDefault();
			dropAtPosition(event.clientX, event.clientY);
		}
	})
}

navigator.mediaDevices
	.getUserMedia({ audio: false, video: {
		width: { ideal: width },
		height: { ideal: height },
		aspectRatio: 1
	}})
	.then(stream => {
		postImageVideo.srcObject = stream;
		postImageVideo.play();
		enableFilterSelection();
		postImageTakePic.onclick = () => {
			const context = postImagePicLoader.getContext("2d");
			postImagePicLoader.width = width;
			postImagePicLoader.height = height;
			const videoWidth = postImageVideo.videoWidth || width;
			const videoHeight = postImageVideo.videoHeight || height;
			context.drawImage(postImageVideo, 0, 0, videoWidth, videoHeight, 0, 0, width, height);
			const data = postImagePicLoader.toDataURL("image/png");
			postImagePic.setAttribute("src", data);
			imageLoaded();
		}
	})
	.catch(err => {
		postImageVideo.style.display = "none";
		postImageTakePic.style.display = "none";
		postImageImportPic.dataset.active = "1";

		async function importFile(file) {
			const allowedTypes = ['image/jpeg', 'image/png'];
			if (!allowedTypes.includes(file.type)) {
				addPopupNotification(`Error: file type "${file.type}" not allowed`)
				return;
			}

			try {
				let base64 = await convertBlobToBase64(file);
				postImagePic.onload = () => {
					URL.revokeObjectURL(postImagePic.src);
					postImageImportPic.dataset.active = "0";
					imageLoaded(true);
					enableFilterSelection();
				}
	
				postImagePic.onerror = (err) => {
					addPopupNotification("Failed to load image : " + err.toString());
				}
				postImagePic.src = base64;
			} catch (e) {
				addPopupNotification(`Unexpected error occurred (${e.toString()}).`)
			}

		}
		
		postImageImportPic.ondragleave = () => {
			postImageImportPic.classList.remove("draggingOver");
		}
		postImageImportPic.ondragover = (event) => {
			event.preventDefault();
			event.stopPropagation();
			if (!postImageImportPic.classList.contains("draggingOver"))
				postImageImportPic.classList.add("draggingOver");
		}
		postImageImportPic.ondrop = (event) => {
			event.preventDefault();
			event.stopPropagation();
			postImageImportPic.classList.remove("draggingOver");
			if (event.dataTransfer.files && event.dataTransfer.files[0])
				importFile(event.dataTransfer.files[0]);
		}
		
		const input = document.getElementById("postImage-importPicInput");
		input.onchange = () => {
			if (input.files && input.files[0])
				importFile(input.files[0]);
		}
	})


const imageList = document.getElementById("imageList");
const loadingGif = document.getElementById("loadingImageListGif");
function addPictureElem(data) {
	let elem = document.createElement("img");
	elem.classList.add("imageList-item");
	elem.src = "/posts_picture/" + data.imagePath
	elem.loading = "lazy"

	imageList.insertBefore(elem, loadingGif);
	// imageList.appendChild(elem)
}

function addPictureElemId(data) {
	return data.id
}

let galleryScrollWatcher = new loadPageOnScrollHandler(imageList, '/api/gallery/user?user_id=' + current_userid, addPictureElem, false, addPictureElemId, window.innerWidth <= 768);
galleryScrollWatcher.start();