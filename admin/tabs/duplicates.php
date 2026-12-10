<?php
// admin/tabs/duplicates.php
// admin/index.php からの include 専用。直接開かれたら何もしない
if (!defined('ADMIN_TABS')) exit;
// タイトルやサムネイルが一致する動画の確認

$videos = Duplicates::videos();
// 表示のしかた。separate: 分けて表示 / title: タイトルのみ / thumb: サムネイルのみ / merged: まとめて表示
$modes = ['separate', 'title', 'thumb', 'merged'];
$mode = in_array($_GET['mode'] ?? '', $modes, true) ? $_GET['mode'] : 'separate';
$titleGroups = $mode === 'thumb' ? [] : Duplicates::titleGroups($videos);
$thumbGroups = $mode === 'title' ? [] : Duplicates::thumbGroups($videos);
switch ($mode) {
    case 'title': $sections = ['duplicate_title' => $titleGroups]; break;
    case 'thumb': $sections = ['duplicate_thumb' => $thumbGroups]; break;
    case 'merged': $sections = ['duplicate_merged' => Duplicates::mergeGroups($titleGroups, $thumbGroups)]; break;
    default: $sections = ['duplicate_title' => $titleGroups, 'duplicate_thumb' => $thumbGroups]; break;
}

$thumbnailUrl = function (string $id, array $data): string {
    if (($data['is_nicovideo'] ?? false) === true || ($data['is_bilibili'] ?? false) === true) return '../cache/thumb/' . rawurlencode($id) . '.jpg';
    return 'https://i.ytimg.com/vi/' . rawurlencode($id) . '/mqdefault.jpg';
};
$embedUrl = function (string $id, array $data): string {
    if (($data['is_nicovideo'] ?? false) === true) return 'https://embed.nicovideo.jp/watch/' . rawurlencode($id);
    if (($data['is_bilibili'] ?? false) === true) return 'https://player.bilibili.com/player.html?bvid=' . rawurlencode($id) . '&autoplay=1';
    return 'https://www.youtube.com/embed/' . rawurlencode($id) . '?autoplay=1';
};
?>
<p><?php echo $adminText['duplicate_help']; ?></p>

<form method="GET" class="duplicate-mode">
    <input type="hidden" name="tab" value="duplicates">
    <?php foreach ($modes as $value): ?>
        <label><input type="radio" name="mode" value="<?php echo $value; ?>" <?php echo $value === $mode ? 'checked' : ''; ?> onchange="this.form.submit()"> <?php echo $adminText['duplicate_mode_' . $value]; ?></label>
    <?php endforeach; ?>
</form>

<p>
    <?php if (Duplicates::isGdAvailable()): ?>
        <?php echo sprintf($adminText['duplicate_hash_status'], Duplicates::countUnhashed($videos)); ?>
        <?php echo AdminView::button('duplicate_hash_update', '', $adminText['duplicate_hash_button']); ?>
        <br><small><?php echo $adminText['duplicate_hash_help']; ?></small>
    <?php else: ?>
        <?php echo $adminText['duplicate_no_gd']; ?>
    <?php endif; ?>
</p>

<?php foreach ($sections as $heading => $groups): ?>
    <h2><?php echo $adminText[$heading]; ?> (<?php echo sprintf($adminText['duplicate_groups'], count($groups)); ?>)</h2>
    <?php if (empty($groups)): ?>
        <p><?php echo $adminText['duplicate_none']; ?></p>
    <?php endif; ?>
    <?php foreach ($groups as $ids): ?>
        <div class="duplicate-group">
            <div class="duplicate-items">
                <?php foreach ($ids as $id): $data = $videos[$id]; ?>
                    <div class="duplicate-item">
                        <div class="duplicate-player">
                            <img src="<?php echo AdminView::e($thumbnailUrl($id, $data)); ?>" width="240" height="135" loading="lazy" alt=""
                                 data-embed="<?php echo AdminView::e($embedUrl($id, $data)); ?>" onclick="playDuplicate(this)">
                        </div>
                        <div><a href="<?php echo AdminView::e(AdminView::videoUrl($id)); ?>" target="_blank" rel="noopener"><?php echo AdminView::e($data['title'] ?? ''); ?></a></div>
                        <small>
                            <?php echo AdminView::e($id); ?> / <?php echo AdminView::e($data['channelTitle'] ?? ''); ?><br>
                            <?php echo is_numeric($data['publishedAt'] ?? null) ? date('Y-m-d', (int)$data['publishedAt']) : ''; ?>
                            / <?php echo number_format((int)($data['view'] ?? 0)); ?> <?php echo AdminView::e($lang['view']); ?>
                            / <?php echo AdminView::e($data['type'] ?? ''); ?>
                        </small><br>
                        <?php echo AdminView::button('blacklist_add', $id, $adminText['report_blacklist_button'], $adminText['duplicate_blacklist_confirm']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php echo AdminView::button('duplicate_ignore', Duplicates::groupKey($ids), $adminText['duplicate_ignore_button'], $adminText['duplicate_ignore_confirm']); ?>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<script>
    // サムネイルをクリックした位置で再生する
    function playDuplicate(img) {
        var iframe = document.createElement('iframe');
        iframe.src = img.getAttribute('data-embed');
        iframe.width = 240;
        iframe.height = 135;
        iframe.frameBorder = '0';
        iframe.allow = 'autoplay; encrypted-media; fullscreen';
        iframe.allowFullscreen = true;
        img.parentNode.replaceChild(iframe, img);
    }
</script>
