<?php
	// new path of /api/messages/get_conv_by_user/<userId> : /api/messages/get_conv_by_user?userId=

	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';
	
	
	if (!isset($_GET['userId']) || !ctype_digit($_GET['userId']))
		die_error(400);
	
	$target = intval($_GET['userId']);

	require 'f_GetConvByUser.php';


	$result = GetConvByUser($USERID, $target);
	
	if ($result === null) {
		echo json_encode(['convId' => null]);
	} else {
		echo json_encode([
			'convId' => $result[0],
			'members' => [
				['userId' => $result[1], 'lastMsgRead' => $result[2]],
				['userId' => $result[3], 'lastMsgRead' => $result[4]],
			]
		]);
	}
	?>