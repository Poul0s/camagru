let params = new URLSearchParams(document.location.search);
let msgTarget = params.get('userId');

let convListContainer = document.getElementById("conversation-list");
let convListContainerLoadingGif = document.getElementById("loadingConversationsGif");

let convListLoaded = []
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
		} else {
			convListLoaded.push(res.convId)
		}
		res.members[0].username = current_username;
		res.members[1].username = "todo get username";
		addConversationListElem(res);
		setCurrentConversation(res);
		loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId, convListLoaded);
	})
	.catch(e => {
		loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId, convListLoaded);
		console.error("failed to load conversation", e);
		// todo error popup
	})
} else {
	loadPageOnScrollHandler(convListContainer, '/api/messages/get_conversations', addConversationListElem, false, getConvListElemId, convListLoaded);
}


let msg_input = document.getElementById("msg-cF-input");

msg_input.oninput = function() {
	msg_input.style.height = "";
	msg_input.style.height = msg_input.scrollHeight + "px";
};