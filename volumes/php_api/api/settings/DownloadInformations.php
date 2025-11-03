<?php
	require '../../auth/log_user.php';
	require_once '../../utils/die_error.php';
	require_once '../../utils/dbConnection.php';
	require '../../utils/send_mail.php';

	function generateRandomFolder($path = "") {
		$ret = null;
		do {
			$bytes = random_bytes(16); // hex size -> 32
			$ret = bin2hex($bytes) . "/";
		} while (is_dir($path . $ret));
		return $path . $ret;
	}

	function rmdir_recursive($dir) {
		if (!is_dir($dir)) {
			return;
		}
		$files = array_diff(scandir($dir), array('.', '..'));
		foreach ($files as $file) {
			$path = $dir . '/' . $file;
			if (is_dir($path)) {
				rmdir_recursive($path);
			} else {
				unlink($path);
			}
		}
		rmdir($dir);
	}

	$dir = generateRandomFolder('/tmp/dw_u_' . $USERID . '_');
	mkdir($dir);
	if ($dir === false)
		die_error(500, ["message" => "Failed to create temporary folder"]);
	else
		echo '{"success": true}';
	fastcgi_finish_request();

	$user_basic_informations = null;
	$user_relations = null;
	$user_post = null;
	$user_post_reacted = null;
	$user_conversations = null;

	try {
		// $user_basic_informations
		$stmt = $conn->prepare("SELECT id as user_id, username, email, email_confirmed, admin, allow_comment_email, allow_message_email, allow_post_email FROM users WHERE id = ?;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$user_basic_informations = $result->fetch_assoc();
		$result->close();
		$stmt->close();



		// $user_relations
		$stmt = $conn->prepare("SELECT relationship.targetId AS targetId, relationship.state AS state, users.username AS username FROM relationship JOIN users ON users.id = relationship.targetId WHERE userId = ?;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$user_following = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();

		$stmt = $conn->prepare("SELECT relationship.userId AS id, users.username AS username FROM relationship JOIN users ON users.id = relationship.userId WHERE targetId = ? AND state = 0;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$user_followers = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();

		$user_relations = array(
			"followers" => $user_followers,
			"following" => [],
			"blocked" => []
		);
		foreach ($user_following as $relation) {
			if ($relation['state'] == 0)
				$user_relations['following'][] = array("id" => $relation['targetId'], "username" => $relation['username']);
			else if ($relation['state'] == 1)
				$user_relations['blocked'][] = array("id" => $relation['targetId'], "username" => $relation['username']);
		}



		// $user_post
		$stmt = $conn->prepare("SELECT 
								post.id AS post_id, 
								post.imagePath AS image_path, 
								post.disabled AS disabled, 
								post.description AS description, 
								(SELECT COUNT(*) FROM post_like WHERE post_like.postId = post.id) AS likes_count 
								FROM post WHERE post.authorId = ? ORDER BY post.id;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$user_post = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();

		$stmt = $conn->prepare("SELECT 
								post_comment.postId AS post_id,
								post_comment.id AS comment_id, 
								post_comment.authorId AS author_id, 
								post_comment.content AS content, 
								users.username AS author_username
								FROM post_comment 
								JOIN users ON users.id = post_comment.authorId
								WHERE post_comment.postId IN (SELECT post.id FROM post WHERE post.authorId = ?) 
								ORDER BY post_comment.postId;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$comments = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();
		$post_i = 0;
		while (count($comments) > 0) {
			$postId = $comments[0]['post_id'];
			while ($user_post[$post_i]['post_id'] != $postId) {
				$post_i++;
				usleep(5000);
			}
			$length = 1;
			while ($length < count($comments) && $comments[$length]['post_id'] == $postId) {
				$length++;
				usleep(5000);
			}
			$user_post[$post_i]['comments'] = array_splice($comments, 0, $length);
			$post_i++;
			sleep(1);
		}

		


		// $user_post_reacted
		$stmt = $conn->prepare("SELECT post_like.postId AS postId, post.authorId AS postAuthorId, users.username AS postAuthorUsername FROM post_like JOIN post ON post.id = post_like.postId JOIN users ON post.authorId = users.id WHERE post_like.userId = ? ORDER BY post_like.postId;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$post_liked = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();

		$stmt = $conn->prepare("SELECT
								post_comment.id AS commentId,
								post_comment.postId AS postId,
								post_comment.content AS content,
								post.authorId AS postAuthorId,
								users.username AS postAuthorUsername
								FROM post_comment
								JOIN post ON post.id = post_comment.postId
								JOIN users ON users.id = post.authorId
								WHERE post_comment.authorId = ?
								ORDER BY post_comment.postId;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$comments_made = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();
		$user_post_reacted = array(
			"posts_liked" => $post_liked,
			"comments_made" => $comments_made
		);



		// $user_conversations
		$stmt = $conn->prepare("SELECT
								conversation_member.convId AS convId,
								conversation_member.userId AS userId,
								conversation_member.lastMsgRead AS lastMsgRead,
								users.username AS username
								FROM conversation_member
								JOIN users ON users.id = conversation_member.userId
								WHERE conversation_member.convId IN (SELECT convId FROM conversation_member WHERE userId = ?)
								ORDER BY conversation_member.convId;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$members = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();
		$user_conversations = [];
		$conv_i = -1;
		foreach ($members as $member) {
			if ($conv_i == -1 || $user_conversations[$conv_i]['convId'] != $member['convId']) {
				$conv_i++;
				$user_conversations[] = array(
					"convId" => $member['convId'],
					"members" => []
				);
			}
			$user_conversations[$conv_i]['members'][] = array(
				"userId" => $member['userId'],
				"username" => $member['username'],
				"lastMsgRead" => $member['lastMsgRead']
			);
		}

		$stmt = $conn->prepare("SELECT
								conversation_message.id AS messageId,
								conversation_message.convId AS convId,
								conversation_message.authorId AS authorId,
								users.username AS authorUsername,
								conversation_message.content AS content
								FROM conversation_message
								JOIN users ON users.id = conversation_message.authorId
								WHERE conversation_message.convId IN (SELECT convId FROM conversation_member WHERE userId = ?)
								ORDER BY conversation_message.convId, conversation_message.id;");
		$stmt->bind_param("i", $USERID);
		$stmt->execute();
		$result = $stmt->get_result();
		$messages = $result->fetch_all(MYSQLI_ASSOC);
		$result->close();
		$stmt->close();
		$conv_i = 0;
		while (count($messages) > 0) {
			$convId = $messages[0]['convId'];
			while ($user_conversations[$conv_i]['convId'] != $convId) {
				$conv_i++;
				usleep(1000);
			}
			$length = 1;
			while ($length < count($messages) && $messages[$length]['convId'] == $convId) {
				$length++;
				usleep(1000);
			}
			$user_conversations[$conv_i]['messages'] = array_splice($messages, 0, $length);
			sleep(1);
		}
	} catch (mysqli_sql_exception $e) {
		if ($user_basic_informations !== null) {
			MailSender::SendMail($user_basic_informations['email'], "download_information_failed", array(
				"{username}" => htmlspecialchars($user_basic_informations['username'])
			));
		}
		rmdir_recursive($dir);
		die();
	}

	function write_json($filename, $data) {
		global $user_basic_informations, $dir;
		$fp = fopen($filename, 'w');
		if ($fp === false) {
			MailSender::SendMail($user_basic_informations['email'], "download_information_failed", array(
				"{username}" => htmlspecialchars($user_basic_informations['username'])
			));
			rmdir_recursive($dir);
			die();
		}
		fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
		fclose($fp);
	}
	write_json($dir . 'user_basic_informations.json', $user_basic_informations);
	write_json($dir . 'user_relations.json', $user_relations);
	write_json($dir . 'user_post.json', $user_post);
	write_json($dir . 'user_post_reacted.json', $user_post_reacted);
	write_json($dir . 'user_conversations.json', $user_conversations);

	$zip_filename = $dir . 'data.zip';
	$zip = new ZipArchive();
	if ($zip->open($zip_filename, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
		// add files
		$zip->addFile($dir . 'user_basic_informations.json', 'user_basic_informations.json');
		$zip->addFile($dir . 'user_relations.json', 'user_relations.json');
		$zip->addFile($dir . 'user_post.json', 'user_post.json');
		$zip->addFile($dir . 'user_post_reacted.json', 'user_post_reacted.json');
		$zip->addFile($dir . 'user_conversations.json', 'user_conversations.json');

		// add post imgs
		foreach ($user_post as $post) {
			if (!empty($post['image_path']) && file_exists('/media/user-content/posts_picture/' . $post['image_path'])) {
				$path_parts = pathinfo($post['image_path']);
				$zip->addFile('/media/user-content/posts_picture/' . $post['image_path'], 'post_' . $post['post_id'] . '.' . $path_parts['extension']);
			}
		}

		if (file_exists('/media/user-content/profile_picture/' . $USERID . '.png')) {
			$zip->addFile('/media/user-content/profile_picture/' . $USERID . '.png', 'profile_picture.png');
		}

		$zip->close();
		MailSender::SendMailAttachment($user_basic_informations['email'], "download_information", array(
			"{username}" => htmlspecialchars($user_basic_informations['username'])
		), $zip_filename);
		rmdir_recursive($dir);
	} else {
		MailSender::SendMail($user_basic_informations['email'], "download_information_failed", array(
			"{username}" => htmlspecialchars($user_basic_informations['username'])
		));
		rmdir_recursive($dir);
		die();
	}


	?>