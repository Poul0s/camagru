<?php
	include 'utils/checkConnected.php';

	// if (! $_SESSION['admin'] ) {
	// 	header($_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden', true, 403);
	// 	die();
	// }

	?>

<!DOCTYPE html>
<html>
	<head>
		<?php include('components/head.php'); ?>
		<style>
			#generate-logs {
				background-color: lightgray;
			}
		</style>

	</head>
	<body>
		<form method="post">
			<h1>Generate users</h1>
			<label for="NB_USERS">Number of users</label>
			<input type="number" id="NB_USERS" name="NB_USERS" min="1" />
			<label for="NB_POSTS">Number of post maximum</label>
			<input type="number" id="NB_POSTS" name="NB_POSTS" min="0" />
			<button type="submit">Generate users</button>
		</form>

		<p id="generate-logs">
			<?php
				if ($_SERVER['REQUEST_METHOD'] == "POST") {
					if (!isset($_POST['NB_USERS']) || strlen($_POST['NB_USERS']) == 0) {
						echo "Missing number of users";
					} else if (!ctype_digit($_POST['NB_USERS'])) {
						echo "Number of users must be a positive integer";
					} else {
						$nb_users = intval($_POST['NB_USERS']);
						$users = [];
			
						function generate_username() {
							$words = ['sink','fan','owe','pick','path','soar','fund','quit','year','beat','node','site','jet','bean','risk','mist','dash','tire','swim','hear','fine','kill','snap','lily','hero','roll','beef','meet','can','my','sour','skin','easy','pit','cook','halt','door','slow','draw','mill','cell','mold','lake','beam','head','fire','buy','lung','want','try'];
							$username = "dummy";
							for ($_ = 0; $_ < 2; $_++) {
								$username = $username . ucfirst($words[array_rand($words, 1)]);
							}
							$username = $username . strval(random_int(1000, 9999));
							return $username;
						}
			
						for ($_ = 0; $_ < $nb_users; $_++) {
							$username = null;
							while ($username == null || in_array($username, $users)) {
								$username = generate_username();
							}
							$users[] = $username;
						}

						try {
							require_once 'utils/dbConnection.php';
							$conn->begin_transaction();
							$stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, SHA2(?, 512));");
							for ($i = 0; $i < count($users); $i++) {
								$username = $users[$i];
								$email = $users[$i] . '@camagru.wxyz';
								$password = getenv('SERVER_SALT') . "Testing123!";
								$stmt->bind_param('sss', $username, $email, $password);
								$stmt->execute();
								echo "Generated " . $username . "</br>";
								$users[$i] = [$username, $stmt->insert_id];
							}

							$stmt = $conn->prepare("INSERT INTO relationship (userId, targetId, state) VALUES (?, ?, 0);");

							foreach ($users as $i => $value) {
								$nb_followers = random_int(0, count($users) - 1);
								$followers = [];
								for ($_ = 0; $_ < $nb_followers; $_++) {
									$follower = null;
									while ($follower == null || $follower == $value || in_array($follower, $followers)) {
										$follower = $users[array_rand($users, 1)];
									}
									$followers[] = $follower;
									$stmt->bind_param('ii', $follower[1], $value[1]);
									$stmt->execute();
									echo $follower[0] . " is now following " . $value[0] . "</br>";
								}
							}

							if (isset($_POST['NB_POSTS']) && ctype_digit($_POST['NB_POSTS'])) {
								function generateRandomFilename($path = "", $ext = "txt") {
									$ret = null;
									do {
										$bytes = random_bytes(16); // hex size -> 32
										$ret = bin2hex($bytes) . ".$ext";
									} while (file_exists($path . $ret));
									return $ret;
								}
								$nb_posts_max = intval($_POST['NB_POSTS']);
								$stmt = $conn->prepare("INSERT INTO post (authorId, imagePath, disabled, description) VALUES (?, ?, 0, ?);");
								foreach ($users as $i => $value) {
									$nb_posts = random_int(0, $nb_posts_max);
									for ($_ = 0; $_ < $nb_posts; $_++) {
										$description = "Description for post " . strval($_ + 1);
										$filename = generateRandomFilename($path, "png");
										$stmt->bind_param('iss', $value[1], $filename, $description);
										$stmt->execute();
										echo "Generated post for " . $value[0] . "</br>";
									}
								}
							}

							$conn->commit();
						} catch (mysqli_sql_exception $err) {
							echo 'Sql error while generating users : ' . strval($err);
							$conn->rollback();
						}
					}
				}
			?>

		</p>
	</body>
</html>