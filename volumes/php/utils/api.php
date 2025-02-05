<?php
	function fetchAPI($path = '/', $method = 'POST', $data) {
		$ch = curl_init();
		$url = "http://local-api:5000/" . $path;
		curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);

		echo json_encode($data);

		switch (strtoupper($method)) {
			case "POST":
				curl_setopt($ch, CURLOPT_POST,1);
				if (isset($data))
					curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
				break;
			case "PUT":
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST,"PUT");
				if (isset($data))
					curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
				break;
			default:
				if ($data)
					$url = sprintf("%s?%s", $url, http_build_query($data));

		}
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
	
		$result = curl_exec($ch);
		curl_close($ch);
		return $result;
		// if res json: $data = json_decode($result, true)
	}
	?>