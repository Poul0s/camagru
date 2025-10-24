<?php
	$error_messages = [
		'400' => "Bad request",
		'401' => "Unauthorized",
		'403' => "Forbidden",
		'404' => "Not found",
		'409' => "Conflict",
		'425' => "Too Early",
		'500' => "Internal server error"
	];
	function die_error($error_code, $complement_data = null) {
		global $error_messages;
		$msg = $error_messages[$error_code];
		$result = [
			'message' => $msg,
			'success' => false
		];
		if ($complement_data !== null)
			$result = array_merge($result, $complement_data);
		header($_SERVER['SERVER_PROTOCOL'] . " $error_code $msg", true, $error_code);
		echo json_encode($result);
		die();
	}

	?>