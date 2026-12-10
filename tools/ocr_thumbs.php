<?php
// tools/ocr_thumbs.php
// 既存の動画のサムネイルから文字を読み取り、data/thumb_text.json に保存する (ローカルで実行する)。
// 読み取り済みの動画は飛ばすため、途中で止めても続きから再開できる。
// 実行後、data/thumb_text.json をサーバの data/ にアップロードする。
// YouTube から取得したサムネイルは cache/thumb/ に保存し、次回からはそれを使う。
//
//   php tools/ocr_thumbs.php [Tesseract の実行ファイルのパス] [言語データ (jpn.traineddata) のフォルダ]
// Windows で Tesseract が PATH に無い場合は、標準のインストール先を使う
chdir(__DIR__ . '/..');
$defaultWindowsPath = 'C:/Program Files/Tesseract-OCR/tesseract.exe';
if (isset($argv[1]) && $argv[1] !== '') define('TESSERACT_PATH', $argv[1]);
else if (PHP_OS_FAMILY === 'Windows' && is_file($defaultWindowsPath)) define('TESSERACT_PATH', $defaultWindowsPath);
if (isset($argv[2]) && $argv[2] !== '') define('TESSDATA_DIR', $argv[2]);
foreach (['mbstring', 'curl'] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, "PHP の {$extension} 拡張が有効ではありません。php.ini で有効にしてください (" . (php_ini_loaded_file() ?: 'php.ini なし') . ")\n");
        exit(1);
    }
}
require_once 'config.ini.php';
// config.ini.php はエラーを表示しない設定にするため、コマンドラインでは表示に戻す
ini_set('display_errors', '1');
// config.ini.php の実行時間の上限 (600秒) では途中で止まるため、上限をなくす
set_time_limit(0);
require_once 'lib/common.php';

if (!ThumbText::isAvailable()) {
    fwrite(STDERR, "Tesseract を実行できません: " . ThumbText::command() . "\n");
    exit(1);
}

Thumbnail::$saveFetched = true;

$queryParams = ['q' => '', 'sort' => 'recent'];
$videos = filterVideos(loadAndSortIndex($queryParams), $queryParams);
$total = count($videos);

// 60秒ごとに保存しながら進める
while (($pending = ThumbText::countPending($videos)) > 0) {
    $done = ThumbText::update($videos, 60);
    printf("%s 読み取り %d件 / 残り %d件 (全 %d件)\n", date('H:i:s'), $done, $pending - $done, $total);
    if ($done === 0) break;
}
echo "完了\n";
