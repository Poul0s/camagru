<?php

	// /api/gallery/postAction
	/// {'type': 'like', 'postId': number, 'toggle', bool}
	/// {'type': 'comment', 'postId': number, 'content', string}
	/// {'type': 'delete', 'postId': number}
	/// {'type': 'likeComment', 'postId': number, 'commentId': number, 'toggle': bool}
	/// {'type': 'seen', 'postId': number}

	require_once '../../utils/die_error.php';
	
	if ($_SERVER['REQUEST_METHOD'] !== "POST"
	|| !isset($_SERVER["CONTENT_TYPE"]) || $_SERVER["CONTENT_TYPE"] != "application/json")
		die_error(400, ['message' => 'Invalid request method']);
	
	require '../../auth/log_user.php';

	$jsonData = file_get_contents('php://input');
	$data = json_decode($jsonData, true);

	if (!is_array($data) || !isset($data["type"]) || !isset($data["postId"]) || !is_int($data["postId"]))
		die_error(400);
	try {
		switch ($data["type"]) {
			case "like":
				if (!isset($data["toggle"]) || !is_bool($data["toggle"]))
					die_error(400, ["message" => "Missing or invalid value 'toggle'"]);
				else
					LikePost($data);
				break;
			case "comment":
				if (!isset($data["content"]) || !is_string($data["content"]))
					die_error(400, ["message" => "Missing or invalid value 'content'"]);
				elseif ($data["content"] === '')
					die_error(401, ['message' => 'Message cannot be empty']);
				elseif (strlen($data["content"]) > 512)
					die_error(401, ['message' => 'Message too long']);
				else
					AddPostComment($data);
				break;
			case "delete":
				DeletePost($data);
				break;
			case "likeComment":
				if (!isset($data["toggle"]) || !is_bool($data["toggle"]))
					die_error(400, ["message" => "Missing or invalid value 'toggle'"]);
				elseif (!isset($data["commentId"]) || !is_int($data["commentId"]))
					die_error(400, ["message" => "Missing or invalid value 'commentId'"]);
				else
					LikePostComment($data);
				break;
			case "seen":
				if (!isset($data["postId"]) || !is_int($data["postId"]))
					die_error(400, ["message" => "Missing or invalid value 'postId'"]);
				else
					PostSeen($data);
				break;
			default:
				die_error(400, ["message" => "Invalid action"]);
		}
	} catch (mysqli_sql_exception $e) {
		die_error(500, ["message" => "SQL Exception"]);
	}

	function LikePost($data) {
		global $conn, $USERID;
		if ($data["toggle"])
			$query = "INSERT IGNORE INTO post_like (userId, postId) VALUES (?, ?)";
		else
			$query = "DELETE FROM post_like WHERE userId = ? AND postId = ?";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("ii", $USERID, $data["postId"]);
		$stmt->execute();
		$stmt->close();
		echo json_encode(["success" => true, "qr" => $query]);
		// todo check on a deleted post
	}

	function AddPostComment($data) {
		global $conn, $USERID;
		$stmt = $conn->prepare("INSERT INTO post_comment (authorId, postId, content) VALUES (?, ?, ?)");
		$stmt->bind_param('iis', $USERID, $data['postId'], $data['content']);
		$stmt->execute();
		$id = $stmt->insert_id;
		$stmt->close();
		echo json_encode(["success" => true, "commentId" => $id]);
		
		fastcgi_finish_request(); // release client
		
		try {
			$stmt = $conn->prepare("SELECT post.authorId, users.username, users.email, users.allow_comment_email FROM post JOIN users ON users.id = post.authorId WHERE post.id = ?;"); // todo get also preference 'notify'
			$stmt->bind_param('i', $data['postId']);
			$stmt->execute();
			$result = $stmt->get_result();
			$row = $result->fetch_row();
			$result->close();
			$stmt->close();

			if ($row != NULL) {
				$postAuthorId = $row[0];
				$postAuthorUsername = $row[1];
				$postAuthorEmail = $row[2];
				$postAuthorAllowCommentEmail = $row[3];

				$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?;");
				$stmt->bind_param('i', $USERID);
				$stmt->execute();
				$result = $stmt->get_result();
				$row = $result->fetch_row();
				$result->close();
				$stmt->close();

				if ($row != NULL)
					$commentAuthorUsername = $row[0];
				else
					$commentAuthorUsername = "{USERID:" . $USERID . "}";

				$link = 'https://' . $_SERVER['HTTP_HOST'] . '/profil.php?username=' . htmlspecialchars($postAuthorUsername) . '&postId=' . $data['postId'];

				if ($postAuthorAllowCommentEmail) {
					include '../../utils/send_mail.php';
					$mail_data = array(
						"{username}" => htmlspecialchars($postAuthorUsername),
						"{sender_username}" => htmlspecialchars($commentAuthorUsername),
						"{post_link}" => $link,
						"{comment_content}" => htmlspecialchars($data['content'])
					);
					MailSender::SendMail($postAuthorEmail, 'comment_notification', $mail_data);
				}
			}

		} catch (mysqli_sql_exception $e) {
			fwrite(STDOUT, "Failed to load inputs: " . $e->getMessage() . "\n");
		}

	}

	function DeletePost($data) {
		global $conn, $USERID;
		$stmt = $conn->prepare("SELECT authorId FROM post WHERE id = ?");
		$stmt->bind_param("i", $data["postId"]);
		$stmt->execute();
		$result = $stmt->get_result();
		$row = $result->fetch_row();
		$stmt->close();
		if (!$row)
			die_error(404, ["message" => "Post not found"]);
		elseif ($row[0] !== $USERID)
			die_error(403, ["message" => "You're not allowed to delete this post"]);
		else {
			$stmt = $conn->prepare("DELETE FROM post WHERE id = ? AND authorId = ?");
			$stmt->bind_param("ii", $data["postId"], $USERID);
			$stmt->execute();
			$stmt->close();
			echo json_encode(["success" => true]);
		}
	}

	function LikePostComment($data) {
		global $conn, $USERID;
		if ($data["toggle"])
			$query = "INSERT IGNORE INTO post_comment_like (userId, commentId) VALUES (?, ?)";
		else
			$query = "DELETE FROM post_comment_like WHERE userId = ? AND commentId = ?";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("ii", $USERID, $data["commentId"]);
		$stmt->execute();
		$stmt->close();
		echo json_encode(["success" => true]);
	}

	function PostSeen($data) {
		global $conn, $USERID;
		$stmt = $conn->prepare("INSERT IGNORE INTO post_view (userId, postId) VALUES (?, ?)");
		$stmt->bind_param("ii", $USERID, $data["postId"]);
		$stmt->execute();
		$stmt->close();
		echo json_encode(["success" => true]);
	}

	?>