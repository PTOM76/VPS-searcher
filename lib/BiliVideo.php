<?php
// lib/BiliVideo.php

require_once __DIR__ . '/config.php';

/**
 * bilibili の動画を1本取得して index.json に載せる。index.json のキーは BV 番号
 */
class BiliVideo {
    /**
     * bilibili.com/video/ の URL、BV 番号、av 番号から、BV 番号または av 番号を取り出す
     *
     * @return string|null 取り出せなければ null
     */
    public static function parseId(string $url): ?string {
        $url = trim($url);
        if (preg_match('/^(BV[0-9A-Za-z]{10})$/', $url, $m)) return $m[1];
        if (preg_match('/^(av\d+)$/i', $url, $m)) return strtolower($m[1]);
        if (preg_match('#bilibili\.com/video/(BV[0-9A-Za-z]{10})#', $url, $m)) return $m[1];
        if (preg_match('#bilibili\.com/video/(av\d+)#i', $url, $m)) return strtolower($m[1]);
        return null;
    }

    /** getUrlType() 用。bilibili の URL / ID なら true */
    public static function matches(string $url): bool {
        return self::parseId($url) !== null;
    }

    /**
     * 動画を取得して index.json に追加・更新し、サムネイルも保存する
     *
     * @param string $videoId BV 番号または av 番号
     * @param string $type vps | material
     * @return string|null 登録した BV 番号。動画が存在しなければ null
     */
    public static function add(string $videoId, string $type): ?string {
        $data = self::fetchView($videoId);
        if ($data === null) return null;
        $bvid = (string)$data['bvid'];

        $index = file_exists(FilePaths::INDEX_JSON) ? json_decode(file_get_contents(FilePaths::INDEX_JSON), true) : [];
        $index[$bvid] = self::toEntry($data, self::fetchTags($bvid), $type);
        $publishedAtColumn = array_column($index, 'publishedAt');
        array_multisort($publishedAtColumn, SORT_DESC, $index);
        file_put_contents(FilePaths::INDEX_JSON, json_encode($index, JSON_UNESCAPED_UNICODE));

        // bilibili の画像は他サイトから直接表示できないため、サムネイルを保存して使う
        if (!empty($data['pic'])) {
            $image = self::get($data['pic'] . '@320w_180h_1c.jpg');
            FilePaths::ensureDirectoryExists(FilePaths::CACHE_THUMB_DIR);
            file_put_contents(FilePaths::CACHE_THUMB_DIR . $bvid . ".jpg", $image);
        }
        return $bvid;
    }

    private static function toEntry(array $data, array $tags, string $type): array {
        return [
            'is_bilibili' => true,
            'title' => (string)($data['title'] ?? ''),
            'description' => (string)($data['desc'] ?? ''),
            'channelId' => (string)($data['owner']['mid'] ?? ''),
            'channelTitle' => (string)($data['owner']['name'] ?? ''),
            'publishedAt' => (int)($data['pubdate'] ?? 0),
            'view' => (int)($data['stat']['view'] ?? 0),
            'like' => (int)($data['stat']['like'] ?? 0),
            'tags' => $tags,
            'type' => $type,
        ];
    }

    /** @return array|null 削除済み・存在しない動画なら null */
    private static function fetchView(string $videoId): ?array {
        $query = stripos($videoId, 'av') === 0 ? 'aid=' . substr($videoId, 2) : 'bvid=' . $videoId;
        $json = json_decode(self::get("https://api.bilibili.com/x/web-interface/view?" . $query), true);
        if (!is_array($json) || ($json['code'] ?? -1) !== 0 || empty($json['data']['bvid'])) return null;
        return $json['data'];
    }

    /** タグは取得できなくても登録は続ける */
    private static function fetchTags(string $bvid): array {
        try {
            $json = json_decode(self::get("https://api.bilibili.com/x/tag/archive/tags?bvid=" . $bvid), true);
        } catch (RuntimeException $e) {
            return [];
        }
        if (!is_array($json) || ($json['code'] ?? -1) !== 0) return [];
        return array_values(array_filter(array_map(function ($tag) {
            return (string)($tag['tag_name'] ?? '');
        }, $json['data'] ?? []), 'strlen'));
    }

    private static function get(string $url): string {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        // ブラウザの User-Agent を名乗ると、bilibili は JSON ではなくエラーページを返す
        curl_setopt($ch, CURLOPT_USERAGENT, AppConstants::SITE_NAME);
        // 本番サーバは CA 証明書で検証が通らないため、NicoVideo と同じく検証を切る
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false) throw new RuntimeException("bilibili fetch failed: {$url} ({$error})");
        return $body;
    }
}
