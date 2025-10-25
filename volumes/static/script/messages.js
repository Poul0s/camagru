let params = new URLSearchParams(document.location.search);
let msgTarget = params.get('userId');

let convListContainer = document.getElementById("conversation-list");
let convListContainerLoadingGif = document.getElementById("loadingConversationsGif");

let convListScrollWatcher = null;
function getConvListElemId(elem) {
	return elem.convId;
}
function addConversationListElem(data) {
	let elem = document.createElement("div");
	elem.classList.add("msg-cL-elem", "flex", "flex-row");

	let otherUsers = data.members.filter(member => member.userId != current_userid)

	let pp = document.createElement("img");
	pp.classList.add("msg-cL-pp")
	let ppUserId = otherUsers[0].userId
	pp.src = `/profile_picture/${ppUserId}.png`;
	elem.appendChild(pp);

	let usernameTextElem = document.createElement("span");
	let convUsernames = otherUsers.map(member => member.disabled ? "deleted_" + member.userId : member.username)
						.join(', ');
	usernameTextElem.classList.add("flex-grow", "msg-cL-usernames");
	usernameTextElem.innerText = convUsernames;
	elem.appendChild(usernameTextElem);

	elem.onclick = () => setCurrentConversation(data);
	convListContainer.insertBefore(elem, convListContainerLoadingGif);
}

let msgListScrollWatcher = null;
let setMaxMsgId = false;
function getConvMsgId(elem) {
	if (setMaxMsgId) {
		msgListScrollWatcher.setApiPath(msgListScrollWatcher.getApiPath() + `&maxMsgId=${elem.id}`);
		setMaxMsgId = false;
	}
	return elem.id;
}

function addConversationMsgElem(data) {
	let myMsg = data.authorId === current_userid;
	let msgsContainer = document.getElementById("conversation-msgs");

	let elem = document.createElement("div");
	elem.classList.add("msg-cM-msg", "flex", "flex-row");
	if (myMsg) {
		elem.classList.add("myMsg")
	}

	let pp = document.createElement("img");
	pp.src = `/profile_picture/${data.authorId}.png`;
	pp.classList.add("msg-cM-pp");
	
	let content = document.createElement("span");
	content.classList.add("msg-cM-content");
	content.innerText = data.content;
	
	elem.appendChild(myMsg ? content : pp);
	elem.appendChild(myMsg ? pp : content);

	if (data.new || msgsContainer.childNodes.length == 2) {
		msgsContainer.appendChild(elem);
		msgsContainer.scrollTop = msgsContainer.scrollHeight;
	} else {
		let loadingGif = document.getElementById("loadingConversationMsgGif");
		msgsContainer.insertBefore(elem, loadingGif.nextSibling);
	}
}

function clearConversationMessages() {
	msgListScrollWatcher.clearLoadedIds();
	let convMessages = document.getElementById("conversation-msgs");
	while (convMessages.childElementCount > 2) {
		convMessages.removeChild(convMessages.lastElementChild);
	}
}

function setupMsgListScrollWatcher(convData) {
	let apiPath = `/api/messages/get_messages?convId=${convData.convId}`;
	let convMessages = document.getElementById("conversation-msgs");
	if (msgListScrollWatcher == null) {
		msgListScrollWatcher = new loadPageOnScrollHandler(convMessages, apiPath, addConversationMsgElem, true, getConvMsgId)
		setMaxMsgId = true;
		msgListScrollWatcher.start();
	} else {
		clearConversationMessages();
		msgListScrollWatcher.setApiPath(apiPath);
		setMaxMsgId = true;
		msgListScrollWatcher.loadPage();
	}
}

let currentConv = null;
function setCurrentConversation(convData) {
	if (currentConv == convData)
		return;

	currentConv = convData;
	let othersMembers = convData.members.filter(member => member.userId != current_userid);

	let pp = document.getElementById("msg-cH-pp");
	pp.src = `/profile_picture/${othersMembers[0].userId}.png`;

	let usernameTextElem = document.getElementById("msg-cH-usernames");
	let convUsernames = othersMembers.map(member => member.disabled ? "deleted_" + member.userId : member.username)
						.join(', ')
	usernameTextElem.innerText = convUsernames;

	let sendBtn = document.getElementById("msg-cF-send");
	sendBtn.onclick = async () => {
		let inputElem = document.getElementById("msg-cF-input")
		let input = inputElem.value;
		if (input.length === 0 || input.length > 2048) {
			addPopupNotification("Error : Message empty or too long.");
			return;
		}
		inputElem.value = "";

		if (convData.convId == null) {
			try {
				let targetId = convData.members.filter(member => member.userId != current_userid)[0].userId
				let data = await fetchJson("/api/messages/create_conversation?userId=" + targetId)
				convData.convId = data.id;
				setupMsgListScrollWatcher(convData);
			} catch (e) {
				if (typeof(e) == "object" && e.message != undefined)
					addPopupNotification(`Error: ${e.message}.`);
				else
					addPopupNotification(`Error: ${e.toString()}.`);
				
			}
		}
		if (convData.convId != null) {
			addConversationMsgElem({
				new: true,
				authorId: current_userid,
				content: input
			})
			fetchJson(`/api/messages/post_message`, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({
					content: input,
					convId: convData.convId
				})
			})
			.then(data => {
				if (msgListScrollWatcher)
					msgListScrollWatcher.addLoadedElementId(data.id);
			})
			.catch(err => {
				if (typeof(err) == "object" && err.message != undefined)
					addPopupNotification(`Error: ${err.message}.`);
				else
					addPopupNotification(`Error: ${err.toString()}.`);
				
			})
		}
	}

	let conversationContent = document.getElementById("conversation");
	conversationContent.style.visibility = "visible";

	if (convData.convId !== null)
		setupMsgListScrollWatcher(convData);
}

if (msgTarget != undefined && msgTarget != current_userid) {
	fetchJson('/api/messages/get_conv_by_user?userId=' + msgTarget)
	.then(async res => {
		if (res.convId == null) {
			res.members = [
				{userId: current_userid, lastMsgRead: null},
				{userId: msgTarget, lastMsgRead: null},
			]
		}
		res.members[0].username = current_username;
		try {
			let username = await fetchJson('/api/users/getUsername?userid=' + msgTarget);
			res.members[1].username = username.username;
		} catch (e) {
			if (typeof(e) == "object" && e._statusCode != undefined && e._statusCode == 404) {
				throw e;
			} else {
				res.members[1].username = `{${msgTarget}}`;
			}
		}
		addConversationListElem(res);
		setCurrentConversation(res);
		convListScrollWatcher = new loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId);
		if (res.convId != null) {
			convListScrollWatcher.addLoadedElementId(res.convId)
		}
		convListScrollWatcher.start()
	})
	.catch(e => {
		convListScrollWatcher = new loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId).start();
		if (typeof(e) == "object" && e.message != undefined)
			addPopupNotification(`Error: ${e.message}.`);
		else
			addPopupNotification(`Error: ${e.toString()}.`);
	})
} else {
	convListScrollWatcher = new loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId).start();
}


let msg_input = document.getElementById("msg-cF-input");

msg_input.oninput = function() {
	msg_input.style.height = "";
	msg_input.style.height = msg_input.scrollHeight + "px";
};


function init_websocket() {
	fetchJson(`/api/generateWsToken`)
	.then(data => {
		console.log("WebSocket token received (" + data.token + "), initializing connection...");

		let ws = new WebSocket("wss://" + document.location.host + "/ws/");
		ws.onopen = function() {
			console.log("WebSocket connection established.");
			ws.send(JSON.stringify({type: "auth", token: data.token}))
		};

		ws.onmessage = function(event) {
			console.log("Message received: ", event.data)
			let message = JSON.parse(event.data);
			switch (message.event) {
				case "message":
					if (currentConv != null && currentConv.convId === message.convId) {
						addConversationMsgElem({
							new: true,
							authorId: message.from,
							content: message.content
						});
					}
					break;
			}
		};

		ws.onerror = function(error) {
			console.log("WebSocket closed or on failure: ", error);
		};

		ws.onclose = function() {
			console.log("WebSocket connection closed.");
			setTimeout(init_websocket, 5000);
		};

	})
	.catch(error => {
		if (typeof(error) == "object" && error.message != undefined)
			addPopupNotification(`Error: ${error.message}.`);
		else
			addPopupNotification(`Error: ${error.toString()}.`);
		setTimeout(init_websocket, 15000);
	});
}
init_websocket();