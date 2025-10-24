<link rel="stylesheet" href="/styles/popupNotification.css" id="popupNotif-stylesheet">
<div id="popupNotificationContainer">
	<div class="popupNotif popupNotif-template">
		<p class="popupNotif-content">
			{template}
		</p>
		<svg version="1.1" class="popupNotif-close" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" 
			viewBox="0 0 490 490" xml:space="preserve">
		<polygon points="456.851,0 245,212.564 33.149,0 0.708,32.337 212.669,245.004 0.708,457.678 33.149,490 245,277.443 456.851,490 
			489.292,457.678 277.331,245.004 489.292,32.337 "/>
		</svg>
	</div>
</div>
<script>
	let popupNotificationContainer = document.querySelector("#popupNotificationContainer")
	let template = popupNotificationContainer.querySelector(".popupNotif-template");
	template.remove();

	function addPopupNotification(message, type = 0, nextPage = false) {
		if (nextPage) {
			let nextPageNotifications = JSON.parse(window.localStorage.getItem("popupNotifs") || '[]');
			nextPageNotifications.push([message, type]);
			window.localStorage.setItem("popupNotifs", JSON.stringify(nextPageNotifications))
			
		} else {
			let popup = template.cloneNode(true);
			popup.classList.remove("popupNotif-template")
			switch (type) {
				case 0:
					popup.classList.add("popupNotif-error");
					break;
				case 1:
					popup.classList.add("popupNotif-success");
					break;
				default:
					popup.classList.add("popupNotif-message");
			}
	
			popup.querySelector(".popupNotif-content")
				.innerText = message;
	
			popup.querySelector(".popupNotif-close")
				.onclick = () => popup.remove();
	
			let noanimation = popupNotificationContainer.childElementCount == 0;
			if (noanimation)
				popup.classList.add("popupNotif-noAnimation");
	
			popupNotificationContainer.appendChild(popup);
			
			popup.offsetHeight; // force browser reflow 
			popup.style.opacity = 0;
			setTimeout(() => {
				popup.remove();
			}, 9000)
		}
	}


	<?php
		if (isset($_SESSION['popup'])) {
			foreach ($_SESSION['popup'] as $key => $value) {
				echo 'addPopupNotification("' . $value[0] . '", ' . $value[1] . ");";
			}
			unset($_SESSION['popup']);
		}
	?>

	{
		let notifs = window.localStorage.getItem("popupNotifs");
		if (notifs) {
			notifs = JSON.parse(notifs);
			notifs.forEach(notif => addPopupNotification(notif[0], notif[1]));
			window.localStorage.removeItem("popupNotifs");
		}

	}

</script>