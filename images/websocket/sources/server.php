<?php

$host = "0.0.0.0";
$port = 8080;
$portAPI = 8081;

$server = stream_socket_server("tcp://$host:$port", $errno, $errstr);
if (!$server) {
	die("Erreur socket: $errstr ($errno)\n");
}

$serverAPI = stream_socket_server("tcp://$host:$portAPI", $errno, $errstr);
if (!$serverAPI) {
	die("Erreur socket API: $errstr ($errno)\n");
}

stream_set_blocking($server, false);
stream_set_blocking($serverAPI, false);
$clients = [];
$clientsData = [];
echo "WebSocket server running on ws://$host:$port\n";

include 'auth.php';
include 'client.php';


$lastPing = time();
while (true) {
	$read = $clients;
	$read[] = $server;
	$read[] = $serverAPI;
	$write = null;
	$except = null;

	if (stream_select($read, $write, $except, 15)) {
		foreach ($read as $conn) {
			if ($conn === $server) {
				// accept client
				$host = null;
				$newConnection = stream_socket_accept($server, 5, $host);
				if ($newConnection) {
					stream_set_blocking($newConnection, false);
					if ($host == null) {
						fclose($newConnection);
						continue;
					}
					$clientsData[$newConnection] = new Client($newConnection, $host);
					$clients[] = $newConnection;
				}
			} else if ($conn === $serverAPI) {
				$host = null;
				$newConnection = stream_socket_accept($serverAPI, 5, $host);
				if ($newConnection) {
					stream_set_blocking($newConnection, false);
					echo "New API connection\n";
					$clientsData[$newConnection] = new ClientApi($newConnection);
					$clients[] = $newConnection;
				}
			} else {
				// read data
				if (is_a($clientsData[$conn], "ClientApi")) {
					$message = $clientsData[$conn]->ReadMessage();
					if ($message) {
						$data = json_decode($message, false);
						if ($data) {
							switch ($data->event) {
								case "addAuthToken":
									Auth::ReceiveToken($data);
									$clientsData[$conn]->Disconnect();
									break;
								case "message":
									$online_clients = array();
									foreach ($clientsData as $_ => $client) {
										if (is_a($client, "Client") && $client->loggedIn && $client->userId != $data->from && in_array($client->userId, $data->members)) {
											$client->SendMessage($message);
											if (!in_array($client->userId, $online_clients)) {
												$online_clients[] = $client->userId;
											}
										}
									}
									$msg = json_encode($online_clients);
									$clientsData[$conn]->SendMessage($msg);
									$clientsData[$conn]->Disconnect();
									break;
								default:
									$clientsData[$conn]->Disconnect();
									break;
							}
						}
					} else {
						$clientsData[$conn]->Disconnect();
					}
				} else {
					if (feof($conn)) {
						$clientsData[$conn]->DisconnectClient();
						continue;
					}
					if ($clientsData[$conn]->connected == false) {
						$clientsData[$conn]->SetClientProtocol();
					} else {
						$message = $clientsData[$conn]->ReadMessage();
						if (!$message)
							continue;
	
						$messageData = json_decode($message, true);
						if ($messageData == null) {
							$clientsData[$conn]->DisconnectClient(1003);
							continue;
						}
	
						if (!$clientsData[$conn]->loggedIn) {
							Auth::AuthenticateUser($clientsData[$conn], $messageData);
						} else {
							// handle message
						}
					}
				}
			}
		}
	}

	if (time() - $lastPing > 15) {
		$lastPing = time();
		$cls = $clients;
		foreach ($cls as $conn) {
			$client = $clientsData[$conn];
			if (is_a($client, "Client")) {
				if (!feof($conn) && $clientsData[$conn]->pongResponded) {
					$client->SendMessage('ping', 0x9);
					echo "Sending ping to " . $clientsData[$conn]->host . "\n";
					$clientsData[$conn]->pongResponded = false;
				} else {
					if (!feof($conn)) {
						echo "Host " . $clientsData[$conn]->host . " didnt pong\n";
					} else {
						echo "Host " . $clientsData[$conn]->host . " closed connection\n";
					}
					$client->DisconnectClient(1001);
				}
			}
		}
	}

}

	?>