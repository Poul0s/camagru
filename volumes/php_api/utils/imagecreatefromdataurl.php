<?php

	function imagecreatefromdataurl($url) {
		$arr = explode(";", $url);
		$base64img = current(array_filter($arr, function ($str) {return (str_starts_with($str, "base64,"));}));
		if (!$base64img)
			return false;
		$base64img = substr($base64img, 7); // len of "base64,"
		$data = base64_decode($base64img);
		if (!$data)
			return false;
		return imagecreatefromstring($data);
	}

	?>