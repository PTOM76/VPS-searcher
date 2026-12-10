<?php
// api/index.php
// 動画検索の REST API (読み取り専用)
//   GET /api/videos       検索。パラメータはサイトの検索と同じ。page と per_page でページを指定する
//   GET /api/videos/{id}  動画1件
// /api/videos は .htaccess で index.php?path=videos に書き換える (/api/index.php/videos でも呼び出せる)
chdir(__DIR__ . '/..');
require_once 'config.ini.php';
require_once 'lib/common.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

function respond($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function videoResource($id, $data) {
    $id = (string)$id;
    $isNico = ($data['is_nicovideo'] ?? false) === true;
    return [
        'id' => $id,
        'url' => $isNico ? 'https://www.nicovideo.jp/watch/' . $id : 'https://youtu.be/' . $id,
        'title' => $data['title'] ?? '',
        'description' => $data['description'] ?? '',
        'channelId' => $data['channelId'] ?? '',
        'channelTitle' => $data['channelTitle'] ?? '',
        'publishedAt' => $data['publishedAt'] ?? null,
        'view' => (int)($data['view'] ?? 0),
        'like' => (int)($data['like'] ?? 0),
        'tags' => $data['tags'] ?? [],
        'type' => $data['type'] ?? '',
        'status' => $data['status'] ?? null,
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['error' => 'Method Not Allowed']);
}

$path = array_values(array_filter(explode('/', (string)($_GET['path'] ?? $_SERVER['PATH_INFO'] ?? '')), 'strlen'));

// GET /api/ は使える API の一覧を返す
if (count($path) === 0) {
    respond(200, ['endpoints' => [
        'GET /api/videos' => 'Search videos. Parameters: q, method, title, expl, author, tag, t, sort, status, deleted, page, per_page',
        'GET /api/videos/{id}' => 'Get a video',
    ]]);
}

// GET /api/videos/{id}
if (count($path) === 2 && $path[0] === 'videos') {
    $index = json_decode(file_get_contents(FilePaths::DATA_DIR . 'index.json'), true) ?: [];
    if (!isset($index[$path[1]])) respond(404, ['error' => 'Not Found']);
    respond(200, videoResource($path[1], $index[$path[1]]));
}

// GET /api/videos
if (count($path) === 1 && $path[0] === 'videos') {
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
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(1, (int)($_GET['per_page'] ?? MAX_VIEW)));

    $index = loadAndSortIndex($queryParams, false, $indexCount, $searchTexts);
    $filtered = filterVideos($index, $queryParams, $searchTexts);

    $items = [];
    foreach (array_slice($filtered, ($page - 1) * $perPage, $perPage, true) as $id => $data) {
        $items[] = videoResource($id, $data);
    }
    respond(200, [
        'page' => $page,
        'per_page' => $perPage,
        'total' => count($filtered),
        'total_pages' => (int)ceil(count($filtered) / $perPage),
        'items' => $items,
    ]);
}

respond(404, ['error' => 'Not Found']);
