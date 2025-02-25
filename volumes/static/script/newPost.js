const postImage = document.getElementById("postImage");
const postImageVideo = document.getElementById("postImage-cam");
const postImagePic = document.getElementById("postImage-pic");
const postImageTakePic = document.getElementById("postImage-takePic");
const postImagePicLoader = document.getElementById("postImage-picLoader");
const postImageImportPic = document.getElementById("postImage-importPic");

const width = postImage.clientWidth;
const height = postImage.clientHeight;

function imageLoaded() {
	postImageVideo.style.display = "none";
	postImageTakePic.style.display = "none";
	postImagePic.style.display = "block";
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
		postImageTakePic.onclick = () => {
			const context = postImagePicLoader.getContext("2d");
			postImagePicLoader.width = width;
			postImagePicLoader.height = height;
			context.drawImage(postImageVideo, 0, 0, width, height);
			const data = postImagePicLoader.toDataURL("image/png");
			postImagePic.setAttribute("src", data);
			imageLoaded();
		}
	})
	.catch(err => {
		postImageVideo.style.display = "none";
		postImageTakePic.style.display = "none";
		postImageImportPic.dataset.active = "1";

		function importFile(file) {
			const allowedTypes = ['image/jpeg', 'image/png'];
			if (!allowedTypes.includes(file.type)) {
				console.error("File type isnt allowed");
				// todo popup error
				return;
			}
			postImagePic.onload = () => {
				URL.revokeObjectURL(postImagePic.src);
				imageLoaded();
			}

			postImagePic.onerror = (err) => {
				console.log(err);
			}
	
			postImagePic.src = URL.createObjectURL(file);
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
		console.error(err);
	})