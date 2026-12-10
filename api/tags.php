<?php
require_once __DIR__ . '/lib.php';

$counts = [];
foreach (visibleVideos() as $data) {
    foreach (array_unique($data['tags'] ?? []) as $tag) {
        $tag = (string)$tag;
        if ($tag !== '') $counts[$tag] = ($counts[$tag] ?? 0) + 1;
    }
}
arsort($counts);
$tags = [];
foreach ($counts as $tag => $count) $tags[] = ['name' => (string)$tag, 'videos' => $count];
respondPaged($tags);
