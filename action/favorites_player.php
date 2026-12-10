<?php // お気に入りのサムネイルをクリックした位置で動画を再生する ?>
<script>
    function playVideoInPlace(imgElement, videoId) {
        // YouTube形式のIDかチェック
        if (videoId.match(/^[a-zA-Z0-9_-]{11}$/)) {
            // YouTube埋め込みiframeを作成
            const iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube.com/embed/' + videoId + '?autoplay=1';
            iframe.width = 320;
            iframe.height = 180;
            iframe.frameBorder = '0';
            iframe.allowFullscreen = true;
            iframe.allow = 'autoplay; encrypted-media';
            
            // 画像をiframeに置き換え
            imgElement.parentNode.replaceChild(iframe, imgElement);
            
        } else if (/^BV[0-9A-Za-z]{10}$/.test(videoId)) {
            // bilibili埋め込み
            const iframe = document.createElement('iframe');
            iframe.src = 'https://player.bilibili.com/player.html?bvid=' + videoId + '&autoplay=1';
            iframe.width = imgElement.width || 320;
            iframe.height = (imgElement.height || 180);
            iframe.frameBorder = '0';
            iframe.allowFullscreen = true;
            iframe.allow = 'autoplay; fullscreen';
            imgElement.parentNode.replaceChild(iframe, imgElement);

        } else if (videoId.startsWith('sm') || videoId.startsWith('so') || videoId.startsWith('nm')) {
            // ニコニコ動画埋め込み
            const iframe = document.createElement('iframe');
            iframe.src = 'https://embed.nicovideo.jp/watch/' + videoId;
            iframe.width = imgElement.width || 320;
            iframe.height = (imgElement.height || 180);
            iframe.frameBorder = '0';
            iframe.allowFullscreen = true;
            iframe.className = 'favorite-';
            
            // 画像をiframeに置き換え
            imgElement.parentNode.replaceChild(iframe, imgElement);
            
        } else {
            // その他の場合はニコニコ動画として試行
            const iframe = document.createElement('iframe');
            iframe.src = 'https://embed.nicovideo.jp/watch/' + videoId;
            iframe.width = imgElement.width || 320;
            iframe.height = (imgElement.height || 180);
            iframe.frameBorder = '0';
            iframe.allowFullscreen = true;
            
            // 画像をiframeに置き換え
            imgElement.parentNode.replaceChild(iframe, imgElement);
        }
    }
</script>
