<?php
// lib/admin/Duplicates.php

require_once __DIR__ . '/../Thumbnail.php';

/**
 * タイトルやサムネイルが一致する動画を探す (管理画面の「重複」タブ)
 */
class Duplicates {
    const HASH_FILE = 'cache/thumb_hash.json';
    const IGNORED_FILE = 'data/duplicate_ignored.json';

    /** サイトの検索で既定で表示される動画 (削除済み・非公開を除く) */
    public static function videos(): array {
        $queryParams = ['q' => '', 'sort' => 'recent'];
        return filterVideos(loadAndSortIndex($queryParams), $queryParams);
    }

    /**
     * 正規化したタイトルが同じ動画をまとめる
     *
     * @return array<int, string[]> 動画IDのグループ (2件以上のものだけ)
     */
    public static function titleGroups(array $videos): array {
        $groups = [];
        foreach ($videos as $id => $data) {
            $title = trim(normalizeSearchText($data['title'] ?? ''));
            if ($title !== '') $groups[$title][] = (string)$id;
        }
        return self::onlyDuplicates($groups);
    }

    /**
     * サムネイルの dHash が同じ動画をまとめる。ハッシュ未計算の動画は対象外
     *
     * @return array<int, string[]>
     */
    public static function thumbGroups(array $videos): array {
        $hashes = self::hashes();
        $groups = [];
        foreach ($videos as $id => $data) {
            $hash = $hashes[(string)$id] ?? null;
            // 単色の画像はどれも 0 になり、別の動画どうしが一致してしまうため除く
            if (is_string($hash) && $hash !== '0000000000000000') $groups[$hash][] = (string)$id;
        }
        return self::onlyDuplicates($groups);
    }

    /**
     * 複数の一致の結果をまとめる。どれかの一致でつながる動画を1つのグループにする
     *
     * @param array<int, string[]> ...$groupLists titleGroups() や thumbGroups() の結果
     * @return array<int, string[]>
     */
    public static function mergeGroups(array ...$groupLists): array {
        $parent = [];
        $find = function ($id) use (&$parent, &$find) {
            if ($parent[$id] === $id) return $id;
            return $parent[$id] = $find($parent[$id]);
        };
        foreach ($groupLists as $groups) {
            foreach ($groups as $ids) {
                foreach ($ids as $id) if (!isset($parent[$id])) $parent[$id] = $id;
                $root = $find($ids[0]);
                foreach ($ids as $id) $parent[$find($id)] = $root;
            }
        }
        $merged = [];
        foreach (array_keys($parent) as $id) $merged[$find($id)][] = (string)$id;
        // まとめた組を「問題なし」にした場合も除く
        return self::onlyDuplicates($merged);
    }

    /** グループの識別子。並び順によらず同じ値になる */
    public static function groupKey(array $ids): string {
        sort($ids, SORT_STRING);
        return implode(',', $ids);
    }

    public static function ignore(string $key): bool {
        if ($key === '' || preg_match('/^[A-Za-z0-9_,-]+$/', $key) !== 1) return false;
        $ignored = self::ignored();
        $ignored[$key] = true;
        file_put_contents(self::IGNORED_FILE, json_encode($ignored));
        return true;
    }

    public static function isGdAvailable(): bool {
        return function_exists('imagecreatefromstring');
    }

    /** @return array<string, string|false> 動画ID => dHash (取得できなかった動画は false) */
    public static function hashes(): array {
        if (!file_exists(self::HASH_FILE)) return [];
        return json_decode(file_get_contents(self::HASH_FILE), true) ?: [];
    }

    /** @return int 未計算の動画の数 */
    public static function countUnhashed(array $videos): int {
        $hashes = self::hashes();
        $count = 0;
        foreach ($videos as $id => $data) {
            if (!array_key_exists((string)$id, $hashes)) $count++;
        }
        return $count;
    }

    /**
     * 未計算のサムネイルのハッシュを、時間の上限まで計算して保存する
     *
     * @return int 計算した数
     */
    public static function updateHashes(array $videos, int $seconds = 25): int {
        if (!self::isGdAvailable()) return 0;

        $hashes = self::hashes();
        $deadline = microtime(true) + $seconds;
        $done = 0;
        foreach ($videos as $id => $data) {
            $id = (string)$id;
            if (array_key_exists($id, $hashes)) continue;
            if (microtime(true) > $deadline) break;

            $image = Thumbnail::fetch($id, $data);
            // 取得できなかった動画も記録し、次回から飛ばす
            $hashes[$id] = $image === null ? false : self::dHash($image);
            $done++;
        }
        FilePaths::ensureDirectoryExists(dirname(self::HASH_FILE));
        file_put_contents(self::HASH_FILE, json_encode($hashes));
        return $done;
    }

    /** @return array<string, true> */
    private static function ignored(): array {
        if (!file_exists(self::IGNORED_FILE)) return [];
        return json_decode(file_get_contents(self::IGNORED_FILE), true) ?: [];
    }

    /** 2件以上あり、問題なしとしたものを除いたグループ */
    private static function onlyDuplicates(array $groups): array {
        $ignored = self::ignored();
        $result = [];
        foreach ($groups as $ids) {
            if (count($ids) >= 2 && !isset($ignored[self::groupKey($ids)])) $result[] = $ids;
        }
        return $result;
    }

    /** 9x8 に縮小した濃淡の、横に隣り合う画素の大小を 64 ビットにしたもの */
    private static function dHash(string $binary) {
        $source = @imagecreatefromstring($binary);
        if ($source === false) return false;
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $source, 0, 0, 0, 0, 9, 8, imagesx($source), imagesy($source));
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            $prev = null;
            for ($x = 0; $x < 9; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $gray = (($rgb >> 16) & 0xFF) * 0.299 + (($rgb >> 8) & 0xFF) * 0.587 + ($rgb & 0xFF) * 0.114;
                if ($prev !== null) $bits .= $gray > $prev ? '1' : '0';
                $prev = $gray;
            }
        }
        imagedestroy($source);
        imagedestroy($small);
        $hex = '';
        foreach (str_split($bits, 4) as $nibble) $hex .= dechex(bindec($nibble));
        return $hex;
    }
}
