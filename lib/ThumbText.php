<?php
// lib/ThumbText.php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Thumbnail.php';

/**
 * サムネイルから読み取った文字 (Tesseract による OCR)。
 * 検索で説明文を対象にしたときに、画面には出さずに照合する
 */
class ThumbText {
    const FILE = 'data/thumb_text.json';

    /** @var array<string, string|false>|null 読み込んだ内容。update() で保存した内容もここに反映する */
    private static $texts = null;

    /** @return array<string, string|false> 動画ID => 読み取った文字 (読み取れなかった動画は false) */
    public static function all(): array {
        if (self::$texts === null) {
            self::$texts = file_exists(self::FILE) ? (json_decode(file_get_contents(self::FILE), true) ?: []) : [];
        }
        return self::$texts;
    }

    public static function of(string $id): string {
        $text = self::all()[$id] ?? '';
        return is_string($text) ? $text : '';
    }

    /** 検索のキャッシュを作り直すかの判定に使う */
    public static function version(): string {
        return file_exists(self::FILE) ? filemtime(self::FILE) . ':' . filesize(self::FILE) : '0';
    }

    public static function command(): string {
        return defined('TESSERACT_PATH') ? TESSERACT_PATH : 'tesseract';
    }

    public static function isAvailable(): bool {
        static $available = null;
        if ($available === null) {
            $output = [];
            $code = 1;
            if (function_exists('exec')) @exec(escapeshellarg(self::command()) . ' --version 2>&1', $output, $code);
            $available = $code === 0;
        }
        return $available;
    }

    /**
     * 新しく追加された動画のサムネイルを読み取る。
     * 既存の動画はローカルで tools/ocr_thumbs.php を実行して読み取り、thumb_text.json をアップロードしておく。
     * thumb_text.json が無い間は、全件を読み取りに行かないよう何もしない
     *
     * @return int 読み取った数
     */
    public static function updateNew(int $seconds = 30): int {
        if (!file_exists(self::FILE) || !self::isAvailable()) return 0;
        $queryParams = ['q' => '', 'sort' => 'recent'];
        return self::update(filterVideos(loadAndSortIndex($queryParams), $queryParams), $seconds);
    }

    /** @return int 未読み取りの動画の数 */
    public static function countPending(array $videos): int {
        $texts = self::all();
        $count = 0;
        foreach ($videos as $id => $data) {
            if (!array_key_exists((string)$id, $texts)) $count++;
        }
        return $count;
    }

    /**
     * 未読み取りのサムネイルを、時間の上限まで読み取って保存する
     *
     * @return int 読み取った数
     */
    public static function update(array $videos, int $seconds = 25): int {
        $texts = self::all();
        $deadline = microtime(true) + $seconds;
        $done = 0;
        foreach ($videos as $id => $data) {
            $id = (string)$id;
            if (array_key_exists($id, $texts)) continue;
            if (microtime(true) > $deadline) break;

            // 文字は大きいほうが読み取りやすいため、YouTube は大きめの画像を使う
            $image = Thumbnail::fetch($id, $data, 'hqdefault') ?? Thumbnail::fetch($id, $data);
            // 取得できなかった動画も記録し、次回から飛ばす
            $texts[$id] = $image === null ? false : self::recognize($image);
            $done++;
        }
        file_put_contents(self::FILE, json_encode($texts, JSON_UNESCAPED_UNICODE));
        self::$texts = $texts;
        return $done;
    }

    /** @return string|false 読み取った文字 (空白・改行は1つの空白にまとめる)。失敗したら false */
    private static function recognize(string $image) {
        $file = tempnam(sys_get_temp_dir(), 'vps_ocr_');
        if ($file === false) return false;
        file_put_contents($file, $image);

        $output = [];
        $code = 1;
        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $tessdata = defined('TESSDATA_DIR') ? ' --tessdata-dir ' . escapeshellarg(TESSDATA_DIR) : '';
        exec(escapeshellarg(self::command()) . $tessdata . ' ' . escapeshellarg($file) . ' stdout -l jpn+eng --psm 11 2>' . $nullDevice, $output, $code);
        @unlink($file);
        if ($code !== 0) return false;

        // サムネイルの文字は画像のあちこちに散らばるため、まばらな文字を探すモード (--psm 11) で読み取る。
        // 出力は1行に1か所ずつ並ぶ。日本語は1文字ずつ空白で区切られることが多いため、行の中の日本語の前後の空白は詰める
        $words = [];
        foreach ($output as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line));
            $line = preg_replace('/(?<=[^\x00-\x7F]) | (?=[^\x00-\x7F])/u', '', $line);
            foreach (explode(' ', $line) as $word) {
                // 背景の模様を文字と誤認した断片 (「|」「ーー」や1文字だけのもの) は、短い検索語に誤って一致するため捨てる。
                // 長音記号「ー」は線の模様から出やすいため、文字として数えない
                if (preg_match_all('/[^\P{L}ー]|\p{N}/u', $word) >= 2) $words[] = $word;
            }
        }
        return implode(' ', $words);
    }
}
