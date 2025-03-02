<?php
	require '../../utils/dbConnection.php';
	
	function GetConvByUser( $authId, $userId ) {
		global $conn;

		try {
			$stmt = $conn->prepare("SELECT conv.id,
				auth.userId,
				auth.lastMsgRead,
				target.userId,
				target.lastMsgRead
				FROM conversation conv
				JOIN conversation_member auth
				ON auth.convId = conv.id
				JOIN conversation_member target
				ON target.convId = conv.id
				AND target.userId != auth.userId
				WHERE auth.userId = ?
				AND target.userId = ?");
			$stmt->bind_param("ii", $authId, $userId );
			$stmt->execute();
			$result = $stmt->get_result();
			if ($result->num_rows > 0) {
				$ret = $result->fetch_row();
			} else {
				$ret = null;
			}
			$stmt->close();
			return $ret;
		} catch (mysqli_sql_exception $e) {
			return [];
		}
	}
	?>