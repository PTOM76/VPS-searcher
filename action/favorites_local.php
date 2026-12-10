<?php
// action/favorites_local.php
// 非ログイン時のお気に入り一覧。データは localStorage にあるため、表示は JavaScript で組み立てる
$langQuery = $useLang !== 'ja' ? '&lang=' . $useLang : '';
$localText = [
    'count' => $lang['favorites_count'],
    'thumbnail_title' => $lang['favorites_desc'],
    'added_date' => $lang['added_date'],
    'search_view' => $lang['search_view'],
    'remove' => $lang['remove'],
    'confirm_remove' => $lang['confirm_remove'],
];
?>

<div class="favorites-container">
    <div class="favorites-header">
        <h1><?php echo $lang['favorites']; ?></h1>
        <p>
            <span id="local-favorites-count"></span>
            | <a href="?do=login<?php echo $langQuery; ?>"><?php echo $lang['login']; ?></a>
            | <a href="?compare<?php echo $langQuery; ?>"><?php echo $lang['compare']; ?></a>
        </p>
        <p><?php echo $lang['favorites_local_notice']; ?></p>
    </div>

    <div class="empty-message" id="local-favorites-empty" hidden>
        <h3><?php echo $lang['no_favorites']; ?></h3>
        <p><?php echo $lang['no_favorites_desc']; ?></p>
    </div>

    <div class="favorites-grid" id="local-favorites-grid"></div>
</div>

<?php include __DIR__ . '/favorites_player.php'; ?>
<script>
    (function () {
        var TEXT = <?php echo json_encode($localText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP); ?>;

        function el(tag, className, text) {
            var node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        function render() {
            var favorites = LocalFavorites.list();
            var grid = document.getElementById('local-favorites-grid');
            grid.textContent = '';
            document.getElementById('local-favorites-count').textContent = TEXT.count.replace('%d', favorites.length);
            document.getElementById('local-favorites-empty').hidden = favorites.length > 0;

            favorites.forEach(function (favorite) {
                var videoId = String(favorite.video_id || '');
                var item = el('div', 'favorite-item');

                // サムネイルが無い場合、YouTube なら ID から導く
                var thumbnail = favorite.thumbnail || '';
                if (!thumbnail && /^[A-Za-z0-9_-]{11}$/.test(videoId)) thumbnail = 'https://i.ytimg.com/vi/' + videoId + '/mqdefault.jpg';
                if (/^https?:\/\//.test(thumbnail)) {
                    var img = el('img', 'favorite-thumbnail');
                    img.src = thumbnail;
                    img.loading = 'lazy';
                    img.title = TEXT.thumbnail_title;
                    img.alt = 'Thumbnail';
                    img.width = 320;
                    img.height = 180;
                    img.style.cssText = 'width:320px;height:180px;object-fit:cover;';
                    img.addEventListener('click', function () { playVideoInPlace(img, videoId); });
                    item.appendChild(img);
                }

                item.appendChild(el('div', 'favorite-title', favorite.title || ''));
                item.appendChild(el('div', 'favorite-date', TEXT.added_date + ': ' + (favorite.added_at || '')));

                var actions = el('div', 'favorite-actions');
                var link = el('a', '', TEXT.search_view);
                link.href = './?title=1&q=' + encodeURIComponent(favorite.title || '');
                actions.appendChild(link);
                var removeBtn = el('input');
                removeBtn.type = 'button';
                removeBtn.value = TEXT.remove;
                removeBtn.addEventListener('click', function () {
                    if (!confirm(TEXT.confirm_remove)) return;
                    LocalFavorites.remove(videoId);
                    render();
                });
                actions.appendChild(removeBtn);
                item.appendChild(actions);

                grid.appendChild(item);
            });
        }

        render();
    })();
</script>
