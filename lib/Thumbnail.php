<?php
// lib/Thumbnail.php

require_once __DIR__ . '/config.php';

/**
 * 動画のサムネイル画像を取得する
 */
class Thumbnail {
    /** true にすると、YouTube から取得したサムネイルも cache/thumb/ に保存する (ローカルの tools/ocr_thumbs.php で使う) */
    public static $saveFetched = false;

    /**
     * 保存済みのサムネイルがあればそれを使う。無ければ YouTube から取得する
     * (ニコニコ動画と bilibili は登録時に保存しているため、取得はしない)
     *
     * @param string $youtubeSize YouTube の画像の種類 (mqdefault: 320x180 / hqdefault: 480x360)
     * @return string|null 画像のバイナリ。取得できなければ null
     */
    public static function fetch(string $id, array $data, string $youtubeSize = 'mqdefault'): ?string {
        $file = FilePaths::CACHE_THUMB_DIR . $id . '.jpg';
        if (is_file($file)) return file_get_contents($file);
        if (($data['is_nicovideo'] ?? false) === true || ($data['is_bilibili'] ?? false) === true) return null;

        $ch = curl_init('https://i.ytimg.com/vi/' . rawurlencode($id) . '/' . $youtubeSize . '.jpg');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        // 本番サーバは CA 証明書で検証が通らないため、NicoVideo と同じく検証を切る
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        // 削除済みの動画は 404 で灰色の画像が返るため、取得できなかったものとして扱う
        if ($body === false || $status !== 200) return null;

        if (self::$saveFetched) {
            FilePaths::ensureDirectoryExists(FilePaths::CACHE_THUMB_DIR);
            file_put_contents($file, $body);
        }
        return $body;
    }
}
