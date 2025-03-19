<link rel="stylesheet" href="/styles/popup.css" id="popup-stylesheet">
<div id="popupContainer">
	<div class="popup popup-template">
		<p class="popup-content">
			{template}
		</p>
		<svg version="1.1" class="popup-close" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" 
			viewBox="0 0 490 490" xml:space="preserve">
		<polygon points="456.851,0 245,212.564 33.149,0 0.708,32.337 212.669,245.004 0.708,457.678 33.149,490 245,277.443 456.851,490 
			489.292,457.678 277.331,245.004 489.292,32.337 "/>
		</svg>
	</div>
</div>
<script>
	let popupContainer = document.querySelector("#popupContainer")
	let template = popupContainer.querySelector(".popup-template");
	template.remove();

	function addPopup(message, type = 0) {
		let popup = template.cloneNode(true);
		popup.classList.remove("popup-template")
		switch (type) {
			case 0:
				popup.classList.add("popup-error");
				break;
			case 1:
				popup.classList.add("popup-success");
				break;
			default:
				popup.classList.add("popup-message");
		}

		popup.querySelector(".popup-content")
			.innerText = message;

		popup.querySelector(".popup-close")
			.onclick = () => popup.remove();

		let noanimation = popupContainer.childElementCount == 0;
		if (noanimation)
			popup.classList.add("popup-noAnimation");

		popupContainer.appendChild(popup);
		
		popup.offsetHeight; // force browser reflow 
		popup.style.opacity = 0;
		setTimeout(() => {
			popup.remove();
		}, 9000)
	}


	<?php
		if (isset($_SESSION['popup'])) {
			foreach ($_SESSION['popup'] as $key => $value) {
				echo 'addPopup("' . $value[0] . '", ' . $value[1] . ");";
			}
			unset($_SESSION['popup']);
		}
	?>
</script>