<?php
	class Client {
		private $socket;
		public $host;
		public $connected;
		public $loggedIn;
		public $userId;
		public $pongResponded;

		public function __construct($socket, $host) {	
			echo "New connection from " . $host . "\n";

			$this->socket = $socket;
			$this->host = $host;
			$this->connected = false;
			$this->loggedIn = false;
			$this->userId = null;
			$this->pongResponded = true;
		}

		public function SetClientProtocol() {
			$request = fread($this->socket, 1500);
			$matches = null;
			if (preg_match("/Sec-WebSocket-Key: (.*)\r\n/", $request, $matches)) {
				$key = trim($matches[1]);
				$acceptKey = base64_encode(pack(
					'H*', sha1($key . "258EAFA5-E914-47DA-95CA-C5AB0DC85B11")
				));

				$upgrade = "HTTP/1.1 101 Switching Protocols\r\n" .
							"Upgrade: websocket\r\n" .
							"Connection: Upgrade\r\n" .
							"Sec-WebSocket-Accept: $acceptKey\r\n\r\n";

				fwrite($this->socket, $upgrade);
				echo "Handshake avec client OK\n";
				$this->connected = true;
			} else {
				$this->DisconnectClient();
			}
		}

		public function DisconnectClient($code = 1000) {
			global $clients, $clientsData;

			echo "Disconnecting client\n";
		
			if (!feof($this->socket)) {
				$payload = pack('n', $code);
				$this->SendMessage($payload, 0x8);
			}
		
			fclose($this->socket);
			if (($key = array_search($this->socket, $clients)) !== false)
				array_splice($clients, $key, 1);
			if (isset($clientsData[intval($this->socket)]))
				unset($clientsData[intval($this->socket)]);
		}

		public function ReadMessage() {
			$data = fread($this->socket, 2);
			if (!$data) {
				echo "No data to read\n";
				return false;
			}
			$header = array_values(unpack('C*', $data));
		
			$b1 = $header[0];
			$b2 = $header[1];
		
			$fin = ($b1 >> 7) & 1;
			$opcode = $b1 & 0x0F;
			echo "opcode " . $opcode . "\n";
			$isMasked = ($b2 >> 7) & 1;
			$length = $b2 & 0x7F;
		
		
			if ($length == 126 || $length == 127) {
				$lengthBytesLength = $length == 126 ? 2 : 8;
				$data = fread($this->socket, $lengthBytesLength);
				if (!$data) {
					echo "No length to read\n";
					return false;
				}
				$lengthBytes = array_values(unpack('C*', $data));
		
				$length = 0;
				for ($i = 0; $i < $lengthBytesLength; $i++)
					$length = ($length << 8) + $lengthBytes[$i];
			}
		
			if ($isMasked) {
				$mask = fread($this->socket, 4);
				if (!$mask) {
					echo "No mask to read\n";
					return false;
				}
			}
		
			if ($length !== 0) {
				$payload = fread($this->socket, $length);
			
				if ($isMasked) {
					$decoded = '';
					for ($i = 0; $i < $length; $i++) {
						$decoded .= $payload[$i] ^ $mask[$i % 4];
					}
				} else {
					$decoded = $payload;
				}
			}
		
			switch ($opcode) {
				case 0x1:
					return $decoded;
				
				case 0x8:
						return 0x8;
				
				case 0x9:
					if (isset($decoded)) {
						$this->SendMessage($decoded, 0xA);
						return false;
					}
					return false;
		
				case 0xA:
					$this->pongResponded = true;
					return false;

				default:
					echo "unmanaged opcode " . $opcode . "\n";
					break;
			}
		}

		public function SendMessage($msg, $opcode = 0x1) {
			$length = strlen($msg);
		
			$header_1 = chr(0x80 | ($opcode & 0x0F));
			if ($length <= 125) {
				$header_2 = chr($length);
			} elseif ($length <= 65535) {
				$header_2 = chr(126) . pack('n', $length);
			} else {
				$header_2 = chr(127) . pack('J', $length);
			}
		
			$payload = $header_1 . $header_2 . $msg;
		
			fwrite($this->socket, $payload);
		}
	}


	class ClientApi {
		private $socket;

		public function __construct($socket) {
			$this->socket = $socket;
			$this->state = 0;
			$this->length = null;
		}

		public function ReadMessage() {
			// format : pack('J', $length) . $msg;

			$data = fread($this->socket, 8);
			if (!$data) {
				$this->Disconnect();
				return false;
			}

			$lengthBytes = array_values(unpack('C*', $data));
			$length = 0;
			for ($i = 0; $i < 8; $i++)
				$length = ($length << 8) + $lengthBytes[$i];

			$data = fread($this->socket, $length);
			return $data;
		}

		public function SendMessage($msg) {
			$length = strlen($msg);
			$payload = pack('J', $length) . $msg;
			fwrite($this->socket, $payload);
		}

		public function Disconnect() {
			global $clients, $clientsData;
		
			fclose($this->socket);
			if (($key = array_search($this->socket, $clients)) !== false)
				array_splice($clients, $key, 1);
			if (isset($clientsData[intval($this->socket)]))
				unset($clientsData[intval($this->socket)]);
		}
	}

	?>