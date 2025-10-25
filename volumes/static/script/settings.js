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

function SetNotification(type, toggle) {
	fetchJson("/api/settings/toggleNotification", {
		method: "POST",
		headers: {
			'Content-Type': "application/json"
		},
		body: JSON.stringify({
			"type": type,
			"toggle": toggle
		})
	})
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
				let popupCont = document.createElement("div");
				popupCont.classList.add("tfa-show-info");
				popupCont.innerHTML = `
					<span class="popup-title">2FA Credentials</span>
					<div class="popup-sep"></div>
					<img src="https://qrcode.tec-it.com/API/QRCode?data=${uri.urlify()}" class="tfa-si-qr" alt="2FA QR Code" />
					<span class="tfa-si-token-label">Token : <span class="tfa-si-token" onclick="CopyToken('${data.token}')">${data.token}</span></span>
					<span class="tfa-si-warning">Here are your recovery codes below. Note that each code is unique and should be used only if you lose access to your authenticator app.</span>
					<span class="tfa-si-recup-codes" onclick="CopyToken(this.innerText)">${recupCodes}</span>
				`;
				new EmptyPopup(popupCont);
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
			let inputPopup = new InputPopup("Disable 2FA", [{"name": "token", "placeholder": "Enter your 6 digits code or recuperation code", "required": true}]);
			inputPopup.getResult()
			.then(result => {
				if (result == null) {
					document.getElementById("stg-2fa").dataset.toggle = "1";
				} else {
					fetchJson("/api/settings/toggle2fa", {
						method: "POST",
						headers: {
							'Content-Type': "application/json"
						},
						body: JSON.stringify({
							"toggle": false,
							"token": result["token"]
						})
					})
					.then(() => {
						addPopupNotification("Two-Factor-Authentication successfully disabled", 1);
					})
					.catch(error => {
						if (typeof(error) == "object" && error.message != undefined)
							addPopupNotification(`Error: ${error.message}.`);
						else
							addPopupNotification(`Error: ${error.toString()}.`);
						document.getElementById("stg-2fa").dataset.toggle = "1";
					})
				}
			})
		}
	},
	"stg-set-pp": function () {
		let popupCont = document.createElement("div");
		popupCont.classList.add("set-pp-popup");
		popupCont.innerHTML = `
			<span class="popup-title">Profile picture</span>
			<div class="popup-sep"></div>
			<div class="set-pp-import">
				<label id="set-pp-import-label" for="set-pp-import-input">Click to import image</label>
				<input type="file" id="set-pp-import-input" accept="image/png, image/jpeg" />
				<img id="set-pp-img" />
			</div>
			<button class="set-pp-submit">Change profile picture</button>
		`;
		let importContainer = popupCont.querySelector(".set-pp-import");
		let importInput = popupCont.querySelector("#set-pp-import-input");
		let ppImg = popupCont.querySelector("#set-pp-img");
		let ppData = null;
		let submitBtn = popupCont.querySelector(".set-pp-submit");

		async function importFile(file) {

			const allowedTypes = ['image/jpeg', 'image/png'];
			if (!allowedTypes.includes(file.type)) {
				addPopupNotification(`Error: file type "${file.type}" not allowed`)
				return;
			}

			try {
				let base64 = await convertBlobToBase64(file);
				ppImg.onload = () => {
					importContainer.dataset.active="1";
					ppData = base64
				}
	
				ppImg.onerror = (err) => {
					importContainer.dataset.active="0";
					console.log(err);
					addPopupNotification("Failed to load image : " + err.toString());
					ppData = null;
				}
				ppImg.src = base64;
			} catch (e) {
				addPopupNotification(`Unexpected error occurred (${e.toString()}).`)
			}
		}

		importContainer.ondragleave = () => {
			importContainer.classList.remove("draggingOver");
		}
		importContainer.ondragover = (event) => {
			event.preventDefault();
			event.stopPropagation();
			if (!importContainer.classList.contains("draggingOver"))
				importContainer.classList.add("draggingOver");
		}
		importContainer.ondrop = (event) => {
			event.preventDefault();
			event.stopPropagation();
			importContainer.classList.remove("draggingOver");
			if (event.dataTransfer.files && event.dataTransfer.files[0])
				importFile(event.dataTransfer.files[0]);
		}

		importInput.onchange = () => {
			if (importInput.files && importInput.files[0])
				importFile(importInput.files[0]);
		}

		let popup = new EmptyPopup(popupCont);

		submitBtn.onclick = () => {
			if (ppData) {
				popup.closePopup();
				fetchJson("/api/settings/setProfilePicture", {
					method: "POST",
					headers: {
						'Content-Type': "application/json"
					},
					body: JSON.stringify({
						"picture": ppData
					})
				})
				.then(() => {
					addPopupNotification(`Profile picture successfully changed.`, 1);
				})
				.catch((error) => {
					if (typeof(error) == "object" && error.message != undefined)
						addPopupNotification(`Error: ${error.message}.`);
					else
						addPopupNotification(`Error: ${error.toString()}.`);
				})
			} else {
				addPopupNotification("No image selected");
			}
		}
	},

	"stg-sent-verif-email": function () {
		if (this["stg-sent-verif-email"].lastSentTime != undefined && (Date.now() - this["stg-sent-verif-email"].lastSentTime) < 30000) {
			addPopupNotification("You can only request a new verification email every 30 seconds.");
			return;
		}
		this["stg-sent-verif-email"].lastSentTime = Date.now();
		fetchJson("/api/settings/sendVerificationEmail", {
			method: "POST",
			headers: {
				'Content-Type': "application/json"
			}
		})
		.then(() => {
			addPopupNotification("Verification email sent. Please check your inbox.", 1);
		})
		.catch((error) => {
			this["stg-sent-verif-email"].lastSentTime = null;
			if (typeof(error) == "object" && error.message != undefined)
				addPopupNotification(`Error: ${error.message}.`);
			else
				addPopupNotification(`Error: ${error.toString()}.`);
		})
	},

	"stg-delete-acc" : function () {
		let deletionText = `Are you sure you want to delete your account?
							This action is permanent and cannot be undone. Your account will be scheduled for deletion and all personal data will be permanently erased 30 days after confirmation, in accordance with our privacy policy.`;
		
		let deletionConfirmText = "To confirm, please enter your password below.";
		let _2fa = document.getElementById("stg-2fa").dataset.toggle == "1";
		let inputs = [{"name": "password", "type": "password", "placeholder": "Enter your password here", "required": true}];
		if (_2fa) {
			deletionConfirmText += " If you have 2FA enabled, you will also need to provide a valid 2FA code.";
			inputs.push({"name": "token", "placeholder": "Enter your 6 digits code or recuperation code", "required": false});
		}
		let inputPopup = new InputPopup("Delete Account", [deletionText, deletionConfirmText].concat(inputs));
		inputPopup.getResult()
		.then(result => {
			if (result != null) {
				fetchJson("/api/settings/deleteAccount", {
					method: "POST",
					headers: {
						'Content-Type': "application/json"
					},
					body: JSON.stringify(result)
				})
				.then(data => {
					if (data.success) {
						if (data.mailSent) {
							addPopupNotification("Account deletion scheduled. Your account and all personal data will be permanently erased in 30 days.", 1);
							setTimeout(() => {
								window.location.href = "/auth/logout.php";
							}, 3000);
						} else {
							// mail not sent but deletion scheduled, set link in popup
							addPopupNotification("Account deletion scheduled. However, we were unable to send the confirmation email. Please use the link in the popup below to cancel the deletion if needed.");
							let popupCont = document.createElement("div");
							popupCont.innerHTML = `
								<span class="popup-title">Account Deletion Scheduled</span>
								<div class="popup-sep"></div>
								<span>Your account is scheduled for deletion. If you wish to cancel this action, please click the link below within the next 30 days:</span>
								<a href="${data.cancelLink}">${data.cancelLink}</a>
							`;
							new EmptyPopup(popupCont);
							
						}
					}
				})
				.catch((error) => {
					if (typeof(error) == "object" && error.message != undefined)
						addPopupNotification(`Error: ${error.message}.`);
					else
						addPopupNotification(`Error: ${error.toString()}.`);
				})
			}
		})
	},

	"stg-set-comment-notif": function (toggle) {
		SetNotification("comment", toggle);
	},
	"stg-set-msg-notif": function (toggle) {
		SetNotification("message", toggle);
	},
	"stg-set-post-notif": function (toggle) {
		SetNotification("post", toggle);
	},
	"stg-set-newfollower-notif": function (toggle) {
		SetNotification("newfollower", toggle);
	},

	"stg-download-user-info": function () {
		fetchJson("/api/settings/DownloadInformations")
		.then(() => {
			addPopupNotification("An email with your user informations will be sent to your registered email address when processus is complete.", 1);
		})
		.catch((error) => {
			if (typeof(error) == "object" && error.message != undefined)
				addPopupNotification(`Error: ${error.message}.`);
			else
				addPopupNotification(`Error: ${error.toString()}.`);
		})
	},

	"stg-changepwd": function () {
		let inputs = [
			{"name": "oldPassword", "type": "password", "placeholder": "Enter your current password", "required": true},
			{"name": "newPassword", "type": "password", "placeholder": "Enter your new password", "required": true},
			{"name": "confirmNewPassword", "type": "password", "placeholder": "Confirm your new password", "required": true}
		];
		if (document.getElementById("stg-2fa").dataset.toggle == "1") {
			inputs.push({"name": "token", "placeholder": "Enter your 6 digits code or recuperation code", "required": true});
		}
		let inputPopup = new InputPopup("Change Password", inputs);
		inputPopup.getResult()
		.then(result => {
			if (result != null) {
				if (result['confirmNewPassword'] !== result['newPassword']) {
					addPopupNotification('Error: Passwords aren\'t equivalent.')
				} else {
					delete result['confirmNewPassword'];
					fetchJson("/api/settings/changePassword", {
						method: "POST",
						headers: {
							'Content-Type': "application/json"
						},
						body: JSON.stringify(result)
					})
					.then(() => {
						addPopupNotification("Password successfully changed.", 1);
					})
					.catch((error) => {
						if (typeof(error) == "object" && error.message != undefined)
							addPopupNotification(`Error: ${error.message}.`);
						else
							addPopupNotification(`Error: ${error.toString()}.`);
					})
				}
			}
		})
	},

	"stg-changemail": function() {
		let inputs = [
			{"name": "newEmail", "type": "email", "placeholder": "Enter your new email address", "required": true},
			{"name": "password", "type": "password", "placeholder": "Enter your current password", "required": true}
		]
		if (document.getElementById("stg-2fa").dataset.toggle == "1") {
			inputs.push({"name": "token", "placeholder": "Enter your 6 digits code or recuperation code", "required": true});
		}
		let inputPopup = new InputPopup("Change Email", inputs);
		inputPopup.getResult()
		.then(result => {
			if (result != null) {
				fetchJson("/api/settings/changeEmail", {
					method: "POST",
					headers: {
						'Content-Type': "application/json"
					},
					body: JSON.stringify(result)
				})
				.then(() => {
					addPopupNotification("A verification email has been sent to your new email address. Please check your inbox to complete the change.", 1);
				})
				.catch((error) => {
					if (typeof(error) == "object" && error.message != undefined)
						addPopupNotification(`Error: ${error.message}.`);
					else
						addPopupNotification(`Error: ${error.toString()}.`);
				})
			}
		})
	},

	"stg-set-username": function() {
		let inputs = [
			{"name": "newUsername", "placeholder": "Enter your new username", "required": true},
			{"name": "password", "type": "password", "placeholder": "Enter your current password", "required": true}
		];
		if (document.getElementById("stg-2fa").dataset.toggle == "1") {
			inputs.push({"name": "token", "placeholder": "Enter your 6 digits code or recuperation code", "required": true});
		}
		let inputPopup = new InputPopup("Change Username", inputs);
		inputPopup.getResult()
		.then(result => {
			if (result != null) {
				fetchJson("/api/settings/changeUsername", {
					method: "POST",
					headers: {
						'Content-Type': "application/json"
					},
					body: JSON.stringify(result)
				})
				.then(() => {
					addPopupNotification("Username successfully changed.", 1);
				})
				.catch((error) => {
					if (typeof(error) == "object" && error.message != undefined)
						addPopupNotification(`Error: ${error.message}.`);
					else
						addPopupNotification(`Error: ${error.toString()}.`);
				})
			}
		})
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

