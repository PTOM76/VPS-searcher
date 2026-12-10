<?php
// admin/tabs/debug.php
// admin/index.php からの include 専用。直接開かれたら何もしない
if (!defined('ADMIN_TABS')) exit;
// 試験的な機能 (?debug=1 のときだけ表示する)

$search = $_SESSION['debug_search'] ?? null;
$index = file_exists(FilePaths::INDEX_JSON) ? (json_decode(file_get_contents(FilePaths::INDEX_JSON), true) ?: []) : [];
$blacklist = array_flip(Blacklist::all());
$order = $search['order'] ?? 'date';
?>
<div class="account-section">
    <h2><?php echo $adminText['debug_search_heading']; ?></h2>
    <p><?php echo $adminText['debug_search_help']; ?></p>
    <form method="POST">
        <?php echo AdminView::csrfField(); ?>
        <input type="hidden" name="action" value="debug_search">
        <input type="text" name="target" size="30" value="<?php echo AdminView::e($search['query'] ?? 'ボイパ対決'); ?>" required>
        <label><input type="radio" name="order" value="date" <?php echo $order === 'date' ? 'checked' : ''; ?>> <?php echo $adminText['debug_order_date']; ?></label>
        <label><input type="radio" name="order" value="relevance" <?php echo $order === 'relevance' ? 'checked' : ''; ?>> <?php echo $adminText['debug_order_relevance']; ?></label>
        <input type="submit" value="<?php echo AdminView::e($adminText['debug_search_button']); ?>">
    </form>
</div>

<?php if ($search !== null): ?>
    <h2><?php echo sprintf($adminText['debug_result_heading'], AdminView::e($search['query'])); ?></h2>
    <p>
        <label><input type="checkbox" onchange="filterDebugResults(this.checked)"> <?php echo $adminText['debug_unregistered_only']; ?></label>
        <?php if (!empty($search['nextPageToken'])): ?>
            <form method="POST" style="display:inline">
                <?php echo AdminView::csrfField(); ?>
                <input type="hidden" name="action" value="debug_search">
                <input type="hidden" name="target" value="<?php echo AdminView::e($search['query']); ?>">
                <input type="hidden" name="order" value="<?php echo AdminView::e($order); ?>">
                <input type="hidden" name="page_token" value="<?php echo AdminView::e($search['nextPageToken']); ?>">
                <input type="submit" value="<?php echo AdminView::e($adminText['debug_next_button']); ?>">
            </form>
        <?php endif; ?>
    </p>

    <div class="duplicate-items">
        <?php foreach ($search['items'] as $item): ?>
            <?php
            $id = $item['id'];
            if (isset($blacklist[$id])) $status = 'debug_blacklisted';
            else if (isset($index[$id])) $status = 'debug_registered';
            else $status = 'debug_unregistered';
            ?>
            <div class="duplicate-item" data-status="<?php echo $status; ?>">
                <div class="duplicate-player">
                    <img src="<?php echo AdminView::e($item['thumbnail']); ?>" width="240" height="135" loading="lazy" alt=""
                         data-embed="https://www.youtube.com/embed/<?php echo rawurlencode($id); ?>?autoplay=1" onclick="playDebugVideo(this)">
                </div>
                <div><a href="https://www.youtube.com/watch?v=<?php echo rawurlencode($id); ?>" target="_blank" rel="noopener"><?php echo AdminView::e($item['title']); ?></a></div>
                <small>
                    <?php echo AdminView::e($item['channelTitle']); ?><br>
                    <?php echo AdminView::e(substr($item['publishedAt'], 0, 10)); ?>
                    / <strong><?php echo $adminText[$status]; ?></strong>
                </small><br>
                <?php if ($status === 'debug_unregistered'): ?>
                    <?php foreach (['vps' => 'debug_add_vps', 'material' => 'debug_add_material'] as $type => $label): ?>
                        <form method="POST" style="display:inline">
                            <?php echo AdminView::csrfField(); ?>
                            <input type="hidden" name="action" value="data_add">
                            <input type="hidden" name="target" value="https://www.youtube.com/watch?v=<?php echo AdminView::e($id); ?>">
                            <input type="hidden" name="type" value="<?php echo $type; ?>">
                            <input type="submit" value="<?php echo AdminView::e($adminText[$label]); ?>">
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
    function playDebugVideo(img) {
        var iframe = document.createElement('iframe');
        iframe.src = img.getAttribute('data-embed');
        iframe.width = 240;
        iframe.height = 135;
        iframe.frameBorder = '0';
        iframe.allow = 'autoplay; encrypted-media; fullscreen';
        iframe.allowFullscreen = true;
        img.parentNode.replaceChild(iframe, img);
    }

    function filterDebugResults(unregisteredOnly) {
        document.querySelectorAll('.duplicate-item[data-status]').forEach(function (item) {
            item.hidden = unregisteredOnly && item.getAttribute('data-status') !== 'debug_unregistered';
        });
    }
</script>
