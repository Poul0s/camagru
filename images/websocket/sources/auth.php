<?php

	class Auth {
		private static $tokens = [];
		private static $lastTokensCleaned = 0;

		public static function ReceiveToken($data) {
			$tokenData = self::base64UrlDecode($data->token);
			self::$tokens[$data->token] = json_decode($tokenData, false);

			$cleanTime = count(self::$tokens) > 1000 ? 120 : 60 * 30;
			if (time() - self::$lastTokensCleaned > $cleanTime) {
				self::$lastTokensCleaned = time();
				self::cleanExpiredTokens();
			}
		}

		public static function AuthenticateUser(Client &$clientData, $messageData) {
			if (isset($messageData["type"]) && $messageData["type"] == "auth" && isset($messageData["token"]) && is_string($messageData["token"])) {
				$token = $messageData["token"];
				if (isset(self::$tokens[$token]) && self::$tokens[$token]->expiration >= time()) {
					$clientData->loggedIn = true;
					$clientData->userId = self::$tokens[$token]->userId;
					echo "Client " . self::$tokens[$token]->userId . " conencted on host " . $clientData->host . "\n";
					unset(self::$tokens[$token]);
				} else {
					$clientData->DisconnectClient();
				}
			}
		}
	
		private static function cleanExpiredTokens() {
			// loop over all tokens and remove expired
			foreach (self::$tokens as $token => $data) {
				if ($data->expiration < time())
					unset(self::$tokens[$token]);
			}
		}
	
	
		private static function base64UrlDecode($data) {
			return base64_decode(strtr($data, '-_', '+/'));
		}

	}

	?>