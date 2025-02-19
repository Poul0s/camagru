let params = new URLSearchParams(document.location.search);
let msgTarget = params.get('userId');

let convListContainer = document.getElementById("conversation-list");
let convListContainerLoadingGif = document.getElementById("loadingConversationsGif");

let convListLoaded = []
let convListScrollWatcher = null;
function getConvListElemId(elem) {
	return elem.convId;
}
function addConversationListElem(data) {
	let elem = document.createElement("div");
	elem.classList.add("msg-cL-elem", "flex", "flex-row");

	let pp = document.createElement("img");
	pp.classList.add("msg-cL-pp")
	pp.src = "/defaultPP.jpg"; // todo get user pp
	elem.appendChild(pp);

	let usernameTextElem = document.createElement("span");
	let convUsernames = data.members
						.filter(member => member.userId != current_userid)
						.map(member => member.username)
						.join(', ')
	usernameTextElem.classList.add("flex-grow", "msg-cL-usernames")
	usernameTextElem.innerText = convUsernames;
	elem.appendChild(usernameTextElem);

	elem.onclick = () => setCurrentConversation(data);
	convListContainer.insertBefore(elem, convListContainerLoadingGif);
}

let msgListScrollWatcher = null;
function getConvMsgId(elem) {
	return elem.id;
}
function addConversationMsgElem(data) {
}

function clearConversationMessages() {
	msgListScrollWatcher.clearLoadedIds();
	let convMessages = document.getElementById("conversation-msgs");
	while (convMessages.childNodes.length > 1) {
		convMessages.removeChild(convMessages.lastChild);
	}
}

let currentConv = null;
function setCurrentConversation(convData) {
	if (currentConv == convData)
		return;

	// todo get and set user pp


	let usernameTextElem = document.getElementById("msg-cH-usernames");
	let convUsernames = convData.members
						.filter(member => member.userId != current_userid)
						.map(member => member.username)
						.join(', ')
	usernameTextElem.innerText = convUsernames

	let sendBtn = document.getElementById("msg-cF-send");
	sendBtn.onclick = async () => {
		let input = document.getElementById("msg-cF-input").value;
		if (convData.convId == null) {
			try {
				let targetId = convData.members.filter(member => member.userId != current_userid)[0].userId
				let res = await fetch("/api/messages/create_conversation/" + targetId)
				let data = await res.json()
				if (!res.ok)
					throw data;
				convListLoaded.push(data.id)
				convData.convId = data.id;
			} catch (e) {
				console.error("Failed to create conversation", e);
				// todo popup err
			}
		}
		if (convData.convId != null) {
			fetch(`/api/messages/conversation/${convData.convId}/post_message`)
			.then(resp => resp.json())
			.then(data => {
				// todo check status 200
				// todo add msg id on blacklist
			})
			.catch(err => {
				console.error("Failed to send message", err)
				// todo popup err
			})
		}
	}

	let conversationContent = document.getElementById("conversation");
	conversationContent.style.visibility = "visible";

	let apiPath = `/api/messages/conversation/${convData.convId}/messages`;
	let convMessages = document.getElementById("conversation-msgs");
	if (msgListScrollWatcher == null) {
		msgListScrollWatcher = new loadPageOnScrollHandler(convMessages, apiPath, addConversationMsgElem, true, getConvMsgId).start();
	} else {
		clearConversationMessages();
		msgListScrollWatcher.setApiPath(apiPath);
	}
}

if (msgTarget != undefined) {
	fetch('/api/messages/get_conv_by_user/' + msgTarget)
	.then(res => res.json())
	.then(res => {
		// todo check status 200
		if (res.convId == null) {
			res.members = [
				{userId: current_userid, lastMsgRead: null},
				{userId: msgTarget, lastMsgRead: null},
			]
		}
		res.members[0].username = current_username;
		res.members[1].username = "todo get username";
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
		console.error("failed to load conversation", e);
		// todo error popup
	})
} else {
	convListScrollWatcher = new loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId).start();
}


let msg_input = document.getElementById("msg-cF-input");

msg_input.oninput = function() {
	msg_input.style.height = "";
	msg_input.style.height = msg_input.scrollHeight + "px";
};