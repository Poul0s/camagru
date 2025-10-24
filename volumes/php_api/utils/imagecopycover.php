<?php
	function imagecopycover($dst_image, $src_image, $dst_width, $dst_height, $src_width, $src_height) {
		$src_aspect_ratio = $src_width / $src_height;
		$dst_aspect_ratio = $dst_width / $dst_height;

		if ($src_aspect_ratio > $dst_aspect_ratio) {
			$temp_height = $dst_height;
			$temp_width = (int)($dst_height * $src_aspect_ratio);
		} else {
			$temp_width = $dst_width;
			$temp_height = (int)($dst_width / $src_aspect_ratio);
		}

		// redimension src
		$temp_image = imagecreatetruecolor($temp_width, $temp_height);
		imagecopyresampled($temp_image, $src_image, 0, 0, 0, 0, 
						$temp_width, $temp_height, $src_width, $src_height);

		// get center coords
		$x0 = ($temp_width - $dst_width) / 2;
		$y0 = ($temp_height - $dst_height) / 2;

		imagecopy($dst_image, $temp_image, 0, 0, $x0, $y0, 
				$dst_width, $dst_height);

		// Nettoyer
		imagedestroy($temp_image);
	}

	?>