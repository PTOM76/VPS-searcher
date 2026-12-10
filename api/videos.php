<?php
require_once __DIR__ . '/lib.php';

// GET /api/videos/{id}
if (isset($_GET['id'])) {
    $id = (string)$_GET['id'];
    $index = json_decode(file_get_contents(FilePaths::DATA_DIR . 'index.json'), true) ?: [];
    if (!isset($index[$id])) respond(404, ['error' => 'Not Found']);
    respond(200, videoResource($id, $index[$id]));
}

// GET /api/videos
$queryParams = [
    'q' => (string)($_GET['q'] ?? ''),
    'method' => $_GET['method'] ?? 'and',
    'title' => $_GET['title'] ?? '1',
    'expl' => $_GET['expl'] ?? '0',
    'author' => $_GET['author'] ?? '0',
    'tag' => $_GET['tag'] ?? null,
    't' => $_GET['t'] ?? 'all',
    'sort' => $_GET['sort'] ?? 'recent',
    'status' => $_GET['status'] ?? null,
    'deleted' => $_GET['deleted'] ?? null,
];
$index = loadAndSortIndex($queryParams, false, $indexCount, $searchTexts);
respondPaged(filterVideos($index, $queryParams, $searchTexts), 'videoResource');
