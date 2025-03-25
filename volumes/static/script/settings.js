function CopyToken(token) {
	navigator.clipboard.writeText(token).then(
		() => {
			addPopupNotification("Successfully copied token", 1);
		},
		(err) => {
			addPopupNotification("Failed to copy token : " + err.toString());
		},
	);
}

const buttonTriggers = {
	"stg-2fa": function (toggle) {
		if (toggle) {
			fetchJson("/api/settings/toggle2fa", {
				method: "POST",
				headers: {
					'Content-Type': "application/json"
				},
				body: JSON.stringify({
					"toggle": true
				})
			})
			.then((data) => {
				let uri = `otpauth://totp/Camagru:${current_username}?secret=${data.token}&issuer=Camagru`;
				let recupCodes = data.recuperation_codes.map(e => `"${e}"`).join(', ');
				console.log(recupCodes);
				let popupCont = document.createElement("div");
				popupCont.classList.add("tfa-show-info");
				popupCont.innerHTML = `
					<span class="tfa-si-title">2FA Credentials</span>
					<div class="tfa-si-sep"></div>
					<img src="https://qrcode.tec-it.com/API/QRCode?data=${uri.urlify()}" class="tfa-si-qr" alt="2FA QR Code" />
					<span class="tfa-si-token-label">Token : <span class="tfa-si-token" onclick="CopyToken('${data.token}')">${data.token}</span></span>
					<span class="tfa-si-warning">Here are your recovery codes below. Note that each code is unique and should be used only if you lose access to your authenticator app.</span>
					<span class="tfa-si-recup-codes" onclick="CopyToken(this.innerText)">${recupCodes}</span>
				`;
				new emptyPopup(popupCont);
			})
			.catch(error => {
				if (typeof(error) == "object" && error.message != undefined) {
					addPopupNotification(`Error: ${error.message}.`);
					document.getElementById("stg-2fa").dataset.toggle = error._statusCode == "409" ? "1" : "0";
				}
				else {
					addPopupNotification(`Error: ${error.toString()}.`);
					document.getElementById("stg-2fa").dataset.toggle = "0";
				}
			})
		} else {
			// todo ask 2fa code or passkey and send to back
		}
	}
}

function toggleCategoryBtn(event) {
	let category = this.parentElement;

	if (category.dataset.folded == "1")
		category.dataset.folded = "0";
	else
		category.dataset.folded = "1";
}
let settingsCatBtn = document.querySelectorAll(".settings-category-btn");
for (let catBtn of settingsCatBtn) {
	catBtn.parentElement.dataset.folded = "0";
	catBtn.addEventListener("click", toggleCategoryBtn)
}

function settingsBtnToggle() {
	if (this.dataset.toggle == "1") {
		this.dataset.toggle = "0";
	} else {
		this.dataset.toggle = "1";
	}
	if (this.id != undefined && buttonTriggers[this.id]) {
		buttonTriggers[this.id](this.dataset.toggle == "1");
	}
}
let settingsBtnsToggle = document.querySelectorAll(".settings-btn-toggle");
for (let toggleBtn of settingsBtnsToggle) {
	toggleBtn.addEventListener("click", settingsBtnToggle);
}

function settingsBtn() {
	if (this.id != undefined && buttonTriggers[this.id]) {
		buttonTriggers[this.id]();
	}
}
let settingsBtns = document.querySelectorAll(".settings-btn:not(.settings-btn-toggle)")
for (let Btn of settingsBtns) {
	Btn.addEventListener("click", settingsBtn);
}


// todo load settings