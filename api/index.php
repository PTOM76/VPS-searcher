<?php
require_once __DIR__ . '/lib.php';

// .htaccess で、どの API にも当たらないパスはここに来る
if (isset($_GET['not_found'])) respond(404, ['error' => 'Not Found']);

respond(200, ['endpoints' => [
    'GET /api/videos' => '動画を検索する。パラメータ: q, method, title, expl, author, tag, t, sort, status, deleted, page, per_page',
    'GET /api/videos/{id}' => '動画を1件取得する',
    'GET /api/channels' => '投稿者の一覧を取得する。パラメータ: page, per_page',
    'GET /api/tags' => 'タグの一覧を取得する。パラメータ: page, per_page',
    'GET /api/stats' => '全体の件数を取得する',
], 'docs' => '/api/docs', 'openapi' => '/api/openapi.json']);
