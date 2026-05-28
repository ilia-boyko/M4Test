<?php
require 'vendor/autoload.php';
require_once 'api.php';

use GuzzleHttp\Client;
use App\Classes\M4Api;

$config = parse_ini_file('.env');

$api = new M4Api($config['USERNAME'], $config['PASSWORD']);
$api->loginM4();

$tasks = $api->getTasksM4();
if (count($tasks) < 2) {
	print("Недостаточно заявок для выполнения тестового сценария");
	$api->logoutM4();
	return 0;
}
else {
	$task = $tasks[1];
	$taskDetails = $api->getTaskDetailsM4($task);
	print("TaskId:" . $taskDetails['taskId'] . PHP_EOL);
	print("Req: " . $taskDetails['req'] . PHP_EOL);
	print("Caption: " . $taskDetails['caption'] . PHP_EOL);
	print("Status: " . $taskDetails['status'] . PHP_EOL);
	print("StatusName: " . $taskDetails['statusName'] . PHP_EOL);
	$picture1 = 'pic1.png';
	$picture2 = 'pic2.png';
	$guid = $api->uploadFileM4($picture1);
	$result = $api->attachFileM4($taskDetails['taskId'], $guid);
	if ($result == 1) {
		print('Картинка успешно прикреплена' . PHP_EOL);
	}
	$guid = $api->uploadFileM4($picture2);
	$result = $api->attachFileM4($taskDetails['taskId'], $guid);
	if ($result == 1) {
		print('Картинка успешно прикреплена' . PHP_EOL);
	}
	$now = new DateTime();
	$datestr = $now->format('d.m.Y H:i:s');
	$fio = 'Бойко Илья Витальевич';
	$comment = 'Тестовый комментарий от кандидата: ' . $fio . ' , ' . $datestr;
	$result = $api->addCommentM4($taskDetails['taskId'], $comment);
	if ($result == 1) {
		print('Комментарий успешно добавлен' . PHP_EOL);
	}
	$api->logoutM4();
}

?>