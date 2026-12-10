<?php
require_once __DIR__ . '/lib.php';

$channels = [];
foreach (visibleVideos() as $data) {
    $channelId = (string)($data['channelId'] ?? '');
    if ($channelId === '') continue;
    if (!isset($channels[$channelId])) $channels[$channelId] = ['id' => $channelId, 'title' => $data['channelTitle'] ?? '', 'videos' => 0];
    $channels[$channelId]['videos']++;
}
$channels = array_values($channels);
usort($channels, function ($a, $b) { return $b['videos'] <=> $a['videos']; });
respondPaged($channels);
