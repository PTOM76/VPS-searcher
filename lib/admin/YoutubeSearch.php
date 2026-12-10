<?php
// lib/admin/YoutubeSearch.php

/**
 * YouTube Data API の search.list で動画を検索する (管理画面のデバッグタブで試験的に使う)。
 * 1回の検索で API の割り当てを 100 ユニット消費する
 */
class YoutubeSearch {
    /**
     * @param string $order date: 新しい順 / relevance: 関連度順
     * @return array{items: array<int, array{id: string, title: string, channelTitle: string, publishedAt: string, thumbnail: string}>, nextPageToken: ?string, error: ?string}
     */
    public static function search(string $query, string $order = 'date', string $pageToken = ''): array {
        $params = [
            'part' => 'snippet',
            'type' => 'video',
            'maxResults' => 50,
            'q' => $query,
            'order' => in_array($order, ['date', 'relevance'], true) ? $order : 'date',
            'key' => API_KEY,
        ];
        if ($pageToken !== '') $params['pageToken'] = $pageToken;

        $ch = curl_init('https://www.googleapis.com/youtube/v3/search?' . http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        // 本番サーバは CA 証明書で検証が通らないため、addPlaylist() と同じく検証を切る
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $json = json_decode((string)curl_exec($ch), true);
        curl_close($ch);

        if (!is_array($json) || isset($json['error'])) {
            return ['items' => [], 'nextPageToken' => null, 'error' => (string)($json['error']['message'] ?? 'request failed')];
        }

        $items = [];
        foreach ($json['items'] ?? [] as $item) {
            $id = (string)($item['id']['videoId'] ?? '');
            if ($id === '') continue;
            $snippet = $item['snippet'] ?? [];
            $items[] = [
                'id' => $id,
                // search.list のタイトルは HTML エスケープ済みで返る
                'title' => html_entity_decode((string)($snippet['title'] ?? ''), ENT_QUOTES),
                'channelTitle' => html_entity_decode((string)($snippet['channelTitle'] ?? ''), ENT_QUOTES),
                'publishedAt' => (string)($snippet['publishedAt'] ?? ''),
                'thumbnail' => (string)($snippet['thumbnails']['medium']['url'] ?? ''),
            ];
        }
        return ['items' => $items, 'nextPageToken' => $json['nextPageToken'] ?? null, 'error' => null];
    }
}
