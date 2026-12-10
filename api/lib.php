<?php
chdir(__DIR__ . '/..');
require_once 'config.ini.php';
require_once 'lib/common.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

function respond($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['error' => 'Method Not Allowed']);
}

function videoPlatform($data) {
    if (($data['is_nicovideo'] ?? false) === true) return 'nicovideo';
    if (($data['is_bilibili'] ?? false) === true) return 'bilibili';
    return 'youtube';
}

function videoUrl($id, $data) {
    switch (videoPlatform($data)) {
        case 'nicovideo': return 'https://www.nicovideo.jp/watch/' . $id;
        case 'bilibili': return 'https://www.bilibili.com/video/' . $id;
        default: return 'https://youtu.be/' . $id;
    }
}

function videoResource($id, $data) {
    $id = (string)$id;
    return [
        'id' => $id,
        'url' => videoUrl($id, $data),
        'platform' => videoPlatform($data),
        'title' => $data['title'] ?? '',
        'description' => $data['description'] ?? '',
        'channelId' => $data['channelId'] ?? '',
        'channelTitle' => $data['channelTitle'] ?? '',
        'publishedAt' => is_numeric($data['publishedAt'] ?? null) ? (int)$data['publishedAt'] : null,
        'view' => (int)($data['view'] ?? 0),
        'like' => (int)($data['like'] ?? 0),
        'tags' => $data['tags'] ?? [],
        'type' => $data['type'] ?? '',
        'status' => $data['status'] ?? null,
    ];
}

// サイトの検索で既定で表示される動画 (削除済み・非公開を除く)
function visibleVideos() {
    $queryParams = ['q' => '', 'sort' => 'recent'];
    return filterVideos(loadAndSortIndex($queryParams), $queryParams);
}

// 一覧を page と per_page で切り出して返す。$map を渡すと、切り出した分だけ (キー, 値) を変換する
function respondPaged($rows, $map = null) {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(1, (int)($_GET['per_page'] ?? MAX_VIEW)));
    $items = [];
    foreach (array_slice($rows, ($page - 1) * $perPage, $perPage, true) as $key => $row) {
        $items[] = $map ? $map($key, $row) : $row;
    }
    respond(200, [
        'page' => $page,
        'per_page' => $perPage,
        'total' => count($rows),
        'total_pages' => (int)ceil(count($rows) / $perPage),
        'items' => $items,
    ]);
}
