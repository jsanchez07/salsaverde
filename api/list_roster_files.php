<?php
$directory = dirname(__DIR__) . '/roster';
$files = array_diff(scandir($directory), array('..', '.'));

header('Content-Type: application/json');
echo json_encode(array_values($files));
?>