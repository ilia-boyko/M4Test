<?php

namespace App\Classes;

require 'vendor/autoload.php';

use GuzzleHttp\Client;
use DateTime;
use DateInterval;

class M4Api {
	
	public $client, $username, $password, $token, $userId, $sdUrl, $storageUrl;
	
	function __construct($username, $password) {
		$this->client = new Client([
			'base_uri' => 'https://developer-api.m4.systems:4443',
			'verify' => false
		]);
		$this->username = $username;
		$this->password = $password;
	}
	
	function setEnvValue(string $key, string $value) {
		$path = __DIR__ . '/.env';
	
		if (file_exists($path)) {
			$content = file_get_contents($path);
		
			if (strpos($content, "{$key}=") !== false) {
				$content = preg_replace("/^{$key}=.*/m", "{$key}=\"{$value}\"", $content);
			} else {
				$content .= "\n{$key}=\"{$value}\"";
			}
		
			file_put_contents($path, $content);
		}
	}
	
	function setToken($token) {
		$this->token = $token;
	}
	
	function setUserId($userId) {
		$this->userId = $userId;
	}
	
	function setSdUrl($sdUrl) {
		$this->sdUrl = $sdUrl;
	}
	
	function setStorageUrl($storageUrl) {
		$this->storageUrl = $storageUrl;
	}
	
	function loginM4() {
		$response = $this->client->post('/api_auth/login_check', [
			'json' => [
				'username' => $this->username,
				'password' => $this->password
			]
		]);
		$body = $response->getBody()->getContents();
		$decodedBody = json_decode($body, true);
		$this->setEnvValue('API_TOKEN', $decodedBody['token']);
		$this->setToken($decodedBody['token']);
		$this->setEnvValue('USER_ID', $decodedBody['data']['id']);
		$this->setUserId($decodedBody['data']['id']);
		$services = $decodedBody['services'];
		for ($i=0; $i < count($services); $i++) {
			if ($services[$i]['code'] == 'SD') {
				$this->setEnvValue('SD_URL', $services[$i]['apiUrl']);
				$this->setSdUrl($services[$i]['apiUrl']);
			}
			if ($services[$i]['code'] == 'STORAGE') {
				$this->setEnvValue('STORAGE_URL', $services[$i]['apiUrl']);
				$this->setStorageUrl($services[$i]['apiUrl']);
			}
		}
	}
	
	function logoutM4() {
		$logout = $this->client->post('/api_auth', [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token
			],
			'json' => [
				'method' => 'logout',
				'id' => intval($this->userId),
				'jsonrpc' => '2.0',
			]
		]);
	}
	
	function getTasksM4() {
		$now = new DateTime();
		$now->sub(new DateInterval('P3D'));
		$datestr = $now->format('d.m.Y H:i:s');
		$response = $this->client->post($this->sdUrl, [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token
			],
			'json' => [
				'method' => 'M4GetTasks',
				'params' => [
					'lastUpdate' => $datestr
				],
				'id' => intval($this->userId),
				'jsonrpc' => '2.0'
			]
		]);

		$body = $response->getBody()->getContents();
		$decodedBody = json_decode($body, true);
		$result = $decodedBody['result'];
		return $result;
	}
	
	function getTaskDetailsM4($task) {
		$taskDetails = $this->client->post($this->sdUrl, [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token
			],
			'json' => [
				'method' => 'M4GetTaskDetails',
				'params' => [
					'taskId' => intval($task['taskId'])
				],
				'id' => intval($this->userId),
				'jsonrpc' => '2.0'
			]
		]);
		$body = $taskDetails->getBody()->getContents();
		$decodedBody = json_decode($body, true);
		$result = $decodedBody['result'];
		return $result;
	}
	
	function uploadFileM4($filename) {
		$filepath = __DIR__ . '\\' . $filename;
		$response = $this->client->post($this->storageUrl . 'putfile.php', [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token
			],
			'multipart' => [
				[
					'name' => 'file',
					'contents' => fopen($filepath, 'r'),
					'filename' => $filename
				]
			]
		]);
		$body = $response->getBody()->getContents();
		$decodedBody = json_decode($body, true);
		$result = $decodedBody['result']['guid'];
		return $result;
	}
	
	function attachFileM4($taskId, $guid) {
		$response = $this->client->post($this->sdUrl, [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token
			],
			'json' => [
				'method' => 'M4AddTaskAttach',
				'params' => [
					'taskId' => intval($taskId),
					'files' => [
						[
							'guid' => $guid,
							'typeAttachId' => 3
						]
					]
				],
				'id' => intval($this->userId),
				'jsonrpc' => '2.0'
			]
		]);
		$body = $response->getBody()->getContents();
		$decodedBody = json_decode($body, true);
		$result = $decodedBody['result'];
		return $result;
	}
	
	function addCommentM4($taskId, $comment) {
		$response = $this->client->post($this->sdUrl, [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token
			],
			'json' => [
				'method' => 'M4AddTaskComment',
				'params' => [
					'taskId' => intval($taskId),
					'comment' => $comment,
					'isPublic' => true
				],
				'id' => intval($this->userId),
				'jsonrpc' => '2.0'
			]
		]);
		$body = $response->getBody()->getContents();
		$decodedBody = json_decode($body, true);
		$result = $decodedBody['result'];
		return $result;
	}
	
}

?>