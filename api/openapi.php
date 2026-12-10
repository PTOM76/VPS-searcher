<?php
// サーバの設定で .json は直接配信されないため、PHP から返す
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
readfile(__DIR__ . '/openapi.json');
