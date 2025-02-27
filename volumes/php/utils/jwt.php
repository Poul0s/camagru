<?php

	function base64UrlEncode($data) {
		return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
	}

	function base64UrlDecode($data) {
		return base64_decode(strtr($data, '-_', '+/'));
	}

	function generate_token($expiration, $data) {
		$key = getenv("SERVER_SALT") . "jwt";
		$expireAt = time() + ($expiration * 60);

		$header = array(
			"alg" => "HS256",
			"typ" => "JWT"
		);

		$payload = array();
		$payload = $data;
		$payload["expireAt"] = $expireAt;
		
		$headerJson = json_encode($header);
		$payloadJson = json_encode($payload);

		$headerBase64 = base64_encode($headerJson);
		$payloadBase64 = base64_encode($payloadJson);

		$signature = base64_encode(hash_hmac("sha256", $headerBase64 . "." . $payloadBase64, $key));


		$jwt = $headerBase64 . "." . $payloadBase64 . "." . $signature;
		return $jwt;
	}

	function validate_token($token) {
		$key = getenv("SERVER_SALT") . "jwt";
		
		$parts = explode('.', $token);
		if (count($parts) !== 3) {
			return false;
		}

		list($headerBase64, $payloadBase64, $signatureBase64) = $parts;

		$headerJson = base64UrlDecode($headerBase64);
		$payloadJson = base64UrlDecode($payloadBase64);
		$signature = $signatureBase64;
		
		$expectedSignature = base64_encode(hash_hmac("sha256", $headerBase64 . "." . $payloadBase64, $key));
		if (!hash_equals($expectedSignature, $signature)) {
			return false;
		}

		$payload = json_decode($payloadJson, true);

		if (isset($payload["expireAt"]) && $payload["expireAt"] < time()) {
			return false;
		}
	
		return $payload;
	}

	$data = array(
		"log" => "test"
	);
	$tok = generate_token(60, $data);
	echo $tok . '\n';

	$newDat = validate_token($tok);
	
	echo $newDat["log"];

	?>