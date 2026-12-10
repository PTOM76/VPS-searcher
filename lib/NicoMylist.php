<?php
// lib/NicoMylist.php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/NicoVideo.php';

/**
 * ニコニコ動画の公開マイリストから動画を取り込む
 */
class NicoMylist {
    /**
     * nicovideo.jp/mylist/ID、nicovideo.jp/user/xxx/mylist/ID、mylist/ID からマイリストIDを取り出す
     *
     * @return string|null 取り出せなければ null
     */
    public static function parseId(string $url): ?string {
        if (preg_match('#(?:^|nicovideo\.jp/(?:user/\d+/)?)mylist/(\d+)#', trim($url), $m)) return $m[1];
        return null;
    }

    /** getUrlType() 用。マイリストの URL なら true */
    public static function matches(string $url): bool {
        return self::parseId($url) !== null;
    }

    /**
     * マイリストの動画のうち、未登録でブラックリストにも無いものを登録する
     *
     * @param string $type vps | material
     * @return int|null 登録した動画の数。マイリストが無い・非公開なら null
     */
    public static function add(string $mylistId, string $type): ?int {
        $videoIds = self::videoIds($mylistId);
        if ($videoIds === null) return null;

        $index = file_exists(FilePaths::INDEX_JSON) ? (json_decode(file_get_contents(FilePaths::INDEX_JSON), true) ?: []) : [];
        $blacklist = file_exists(FilePaths::BLACKLIST_JSON) ? (json_decode(file_get_contents(FilePaths::BLACKLIST_JSON), true) ?: []) : [];

        $added = 0;
        foreach ($videoIds as $videoId) {
            if (isset($index[$videoId]) || in_array($videoId, $blacklist, true)) continue;
            if (NicoVideo::add($videoId, $type)) $added++;
        }
        return $added;
    }

    /**
     * マイリストの動画ID (sm / so / nm) を、全ページ分取得する
     *
     * @return string[]|null マイリストが無い・非公開なら null
     */
    private static function videoIds(string $mylistId): ?array {
        $ids = [];
        for ($page = 1; $page <= 50; $page++) {
            $json = json_decode(self::get("https://nvapi.nicovideo.jp/v2/mylists/{$mylistId}?pageSize=100&page={$page}"), true);
            if (($json['meta']['status'] ?? 0) !== 200) return $page === 1 ? null : $ids;

            $mylist = $json['data']['mylist'] ?? [];
            foreach ($mylist['items'] ?? [] as $item) {
                $id = (string)($item['watchId'] ?? '');
                if (preg_match('/^(sm|so|nm)\d+$/', $id)) $ids[] = $id;
            }
            if (empty($mylist['hasNext'])) break;
        }
        return $ids;
    }

    private static function get(string $url): string {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_USERAGENT, AppConstants::SITE_NAME);
        // nvapi はこのヘッダが無いと応答しない
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Frontend-Id: 6', 'X-Frontend-Version: 0']);
        // 本番サーバは CA 証明書で検証が通らないため、NicoVideo と同じく検証を切る
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false) throw new RuntimeException("niconico mylist fetch failed: {$url} ({$error})");
        return $body;
    }
}
