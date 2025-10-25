<?php
	// /api/generateWsToken.php

	require '../auth/log_user.php';
	require_once '../utils/die_error.php';
	require_once '../utils/jwt.php';

	$tokenData = array(
		"userId" => $USERID,
		"expiration" => time() + 60
	);
	$token = base64UrlEncode(json_encode($tokenData));
	
	$data = array(
		"event" => "addAuthToken",
		"token" => $token
	);
	$msg = json_encode($data);
	$length = strlen($msg);

	$socket = stream_socket_client("tcp://websocket:8081", $errno, $errstr, 5);
	if (!$socket) {
		echo "Failed to connect to WebSocket: $errstr ($errno)\n";
		die_error(500);
	} 

	fwrite($socket, pack('J', $length) . $msg);
	fclose($socket);

	echo json_encode(["success" => true, "token" => $token]);

	?>