<?php
// thanks to https://github.com/lfkeitel/php-totp

	function b32_decode($input) {
		$chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
		$len = strlen($input);
		$buf = 0;
		$bufSize = 0;
		$res = '';

		for ($i = 0; $i < $len; $i++) {
			$b = strpos($chars, $input[$i]);
			$buf = ($buf << 5) | $b;
			$bufSize += 5;
			if ($bufSize > 7) {
				$bufSize -= 8;
				$b = ($buf & (0xff << $bufSize)) >> $bufSize;
				$res .= chr($b);
			}
		}
		return $res;
	}

	function checkTotp($token, $expectedCode) {
		$token = b32_decode($token);
		$count = floor(time() / 30);
		$count_bin = [0, 0, 0, 0, 0, 0, 0, 0];
		for ($i = 7; $i >= 0; $i--) {
			$count_bin[$i] = chr($count & 0xFF);
			$count = $count >> 8;
		}
		$count_bin = implode($count_bin);

		$hash = array_map('hexdec', str_split(hash_hmac("sha1", $count_bin, $token), 2));
		$offset = intval($hash[count($hash)-1] & 0xf);

		$code = intval(($hash[$offset] & 0x7f) << 24
			| ($hash[$offset+1] & 0xff) << 16
			| ($hash[$offset+2] & 0xff) << 8
			| ($hash[$offset+3] & 0xff));

		$code = $code % pow(10, 6);
		$code = str_pad($code, 6, "0", STR_PAD_LEFT);

		error_log($code);

		return $code == $expectedCode;
	}

	?>