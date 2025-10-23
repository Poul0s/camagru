const fitPageContainer = document.querySelector(".fitPageContainer")
const imageGrid = document.getElementById("posts-grid")

function addPictureElem(data) {
	// <!-- <div class="post"><div class="image"><img src="/profile_picture/1.png" loading="lazy"/></div></div> -->
	let elem = document.createElement("div");
	elem.classList.add("post")

	let imageContainer = document.createElement("div");
	imageContainer.classList.add("image")

	let image = document.createElement("img")
	image.src = "/posts_picture/" + data.imagePath
	image.loading = "lazy"

	imageContainer.appendChild(image)
	elem.appendChild(imageContainer)
	elem.onclick = () => {
		new PostPopup(data.id);
	}

	imageGrid.appendChild(elem);
}

function addPictureElemId(data) {
	return data.id
}

let galleryScrollWatcher = new loadPageOnScrollHandler(fitPageContainer, '/api/gallery/all', addPictureElem, false, addPictureElemId, document.)
galleryScrollWatcher.start();
