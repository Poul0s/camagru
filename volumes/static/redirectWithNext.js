document.addEventListener('click', function (event) {
	if (event.target instanceof HTMLAnchorElement) {
		let href = event.target.getAttribute('href')
		if (href && href[0] == '/') {
			let params = new URLSearchParams(document.location.search);
			let next = params.get('next');
			if (next) {
				event.preventDefault();

				let newUrl = href;
				if (newUrl.indexOf('?') != -1)
					newUrl += "&next=" + next;
				else
					newUrl += "?next=" + next;
				window.location = newUrl;
			}
		}
	}
})