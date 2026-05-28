<?php
require 'vendor/autoload.php';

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

$config = parse_ini_file('.env');

use GuzzleHttp\Client;

$client = new Client([
	'base_uri' => 'https://developer-api.m4.systems:4443',
	'verify' => false
]);

$response = $client->post('/api_auth/login_check', [
	'json' => [
		'username' => $config['USERNAME'],
		'password' => $config['PASSWORD']
	]
]);

$body = $response->getBody()->getContents();
$decodedBody = json_decode($body, true);

print_r($decodedBody);
setEnvValue('API_TOKEN', $decodedBody['token']);
// $id = $decodedBody['data']['id'];
setEnvValue('USER_ID', $decodedBody['data']['id']);
$services = $decodedBody['services'];
for ($i=0; $i < count($services); $i++) {
	if ($services[$i]['code'] == 'SD') {
		setEnvValue('SD_URL', $services[$i]['apiUrl']);
		break;
	}
}
/* print($id);

$logout = $client->post('/api_auth', [
	'json' => [
		'jsonrpc' => '2.0',
		'method' => 'logout',
		'id' => $id
	]
]);

$body = $logout->getBody()->getContents();
$decodedBody = json_decode($body, true);

print_r($decodedBody); */
 
?>