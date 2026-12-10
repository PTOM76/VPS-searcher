<?php
require_once __DIR__ . '/lib.php';

$videos = visibleVideos();
$types = [];
$channels = [];
foreach ($videos as $data) {
    $type = (string)($data['type'] ?? '');
    $types[$type] = ($types[$type] ?? 0) + 1;
    if (!empty($data['channelId'])) $channels[$data['channelId']] = true;
}
respond(200, [
    'videos' => count($videos),
    'types' => (object)$types,
    'channels' => count($channels),
    'updatedAt' => filemtime(FilePaths::DATA_DIR . 'index.json'),
]);
