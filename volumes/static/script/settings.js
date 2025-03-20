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
				console.log(data)
				let uri = `otpauth://totp/Camagru:${current_username}?secret=${data.token}&issuer=Camagru`;
				// todo show link+token hidden and codes with floatingList and some update
			})
			.catch(error => {
				if (typeof(error) == "object" && error.message != undefined) {
					addPopup(`Error: ${error.message}.`);
					document.getElementById("stg-2fa").dataset.toggle = error._statusCode == "409" ? "1" : "0";
				}
				else {
					addPopup(`Error: ${error.toString()}.`);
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