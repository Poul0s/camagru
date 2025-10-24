<?php
	require_once __DIR__ . "/../utils/dbConnection.php";

	class DbSessionHandler implements SessionHandlerInterface {
		private $conn;

		public function __construct($conn) {
			$this->conn = $conn;
		}

		public function open($savePath, $sessionName) { return true; }

		public function close() { return true; }

		public function read($id) {
			$stmt = $this->conn->prepare("SELECT data, dirty FROM sessions WHERE id = ? AND expires_at > NOW()");
			$stmt->bind_param("s", $id);
			$stmt->execute();
			$result = $stmt->get_result();
			$row = $result->fetch_row();

			if ($row && $row[1] == 1) {
				$stmt = $this->conn->prepare("UPDATE sessions SET dirty = 0 WHERE id = ?");
				$stmt->bind_param("s", $id);
				$stmt->execute();

				session_decode($row[0]);

				if (isset($_SESSION['userId'])) {
					$stmt = $this->conn->prepare("SELECT username FROM users WHERE id = ?");
					$stmt->bind_param("i", $_SESSION['userId']);
					$stmt->execute();
					$result = $stmt->get_result();
					$userRow = $result->fetch_row();
					$stmt->close();

					if ($userRow) {
						$_SESSION['username'] = $userRow[0];
					}

					return session_encode();
				}
			}
			return $row ? $row[0] : '';
		}
	
		public function write($id, $data) {
			$userId = isset($_SESSION['userId']) ? $_SESSION['userId'] : null;

			$stmt = $this->conn->prepare("REPLACE INTO sessions (id, userId, data, last_activity, expires_at)
				VALUES (?, ?, ?, NOW(), ?)");
			$sessionLifetime = $userId == null ? 150 : ini_get('session.gc_maxlifetime');
			$expiresAt = date('Y-m-d H:i:s', time() + $sessionLifetime);
			$stmt->bind_param('siss', $id, $userId, $data, $expiresAt);
			return $stmt->execute();
		}
	
		public function destroy($id) {
			$stmt = $this->conn->prepare("DELETE FROM sessions WHERE id = ?");
			$stmt->bind_param('s', $id);
			return $stmt->execute();
		}
	
		public function gc($maxLifetime) {
			$stmt = $this->conn->prepare("DELETE FROM sessions WHERE expires_at < NOW()");
			return $stmt->execute();
		}
	}
	$handler = new DbSessionHandler($conn);
	session_set_save_handler($handler, true);

	?>