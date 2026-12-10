// YouTube動画の埋め込み
function onClickThumb($id) {
    document.getElementById("content_" + $id).innerHTML = '<iframe width="320" height="180" src="https://www.youtube.com/embed/' + $id + '" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
}

// ニコニコ動画の埋め込み
function onClickThumbNC($id) {
    var $script = document.createElement('script');
    $script.setAttribute("type", "application/javascript");
    $script.setAttribute("src", "https://embed.nicovideo.jp/watch/" + $id + "/script?w=320&h=180");
    document.getElementById("content_" + $id).innerHTML = '';
    document.getElementById("content_" + $id).appendChild($script);
}

// bilibili の埋め込み
function onClickThumbBL($id) {
    document.getElementById("content_" + $id).innerHTML = '<iframe width="320" height="180" src="https://player.bilibili.com/player.html?bvid=' + $id + '&autoplay=1" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>';
}

// スマートフォンメニューの開閉
function openSpMenu() {
    var menu = document.getElementById("menu_sp");
    if (menu.getAttribute("data-isopen") === "false" || menu.getAttribute("data-isopen") === null) {
        menu.setAttribute("data-isopen", "true");
    } else {
        menu.setAttribute("data-isopen", "false");
    }
}

// 非ログイン時のお気に入り。ブラウザの localStorage に保存する
var LocalFavorites = {
    KEY: 'guestFavorites',
    list: function () {
        try {
            var items = JSON.parse(localStorage.getItem(this.KEY) || '[]');
            return Array.isArray(items) ? items : [];
        } catch (e) {
            return [];
        }
    },
    save: function (items) {
        localStorage.setItem(this.KEY, JSON.stringify(items));
    },
    has: function (videoId) {
        return this.list().some(function (fav) { return fav.video_id === videoId; });
    },
    add: function (videoId, title, thumbnail) {
        var items = this.list();
        if (items.some(function (fav) { return fav.video_id === videoId; })) return;
        var d = new Date();
        var pad = function (n) { return ('0' + n).slice(-2); };
        items.push({
            video_id: videoId, title: title, description: '', thumbnail: thumbnail,
            added_at: d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' '
                + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds())
        });
        this.save(items);
    },
    remove: function (videoId) {
        this.save(this.list().filter(function (fav) { return fav.video_id !== videoId; }));
    }
};

function setFavoriteButtonState(favoriteBtn, isFavorited) {
    favoriteBtn.classList.toggle('favorited', isFavorited);
    favoriteBtn.textContent = isFavorited ? '★' : '☆';
    favoriteBtn.title = isFavorited ? window.translations.remove_from_favorites : window.translations.add_to_favorites;
}

// お気に入り機能
function toggleFavorite(videoId, title, thumbnail) {
    const favoriteBtn = document.querySelector(`.favorite-btn[onclick*="${videoId}"]`);
    const isFavorited = favoriteBtn.classList.contains('favorited');

    if (!window.isLoggedIn) {
        try {
            if (isFavorited) {
                LocalFavorites.remove(videoId);
            } else {
                LocalFavorites.add(videoId, title, thumbnail);
            }
        } catch (e) {
            showMessage(window.translations.error_occurred, 'error');
            return;
        }
        setFavoriteButtonState(favoriteBtn, !isFavorited);
        showMessage(isFavorited ? window.translations.removed_from_favorites : window.translations.added_to_favorites, 'success');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', isFavorited ? 'remove_favorite' : 'add_favorite');
    formData.append('video_id', videoId);
    formData.append('title', title);
    formData.append('description', '');
    formData.append('thumbnail', thumbnail);
    
    fetch('ajax/action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            setFavoriteButtonState(favoriteBtn, !isFavorited);
            showMessage(data.message, 'success');
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        showMessage(window.translations.error_occurred, 'error');
    });
}

// main.js と同じ階層にある ajax/action.php の URL (matrix/ 配下のページからも届くようにする)
var FAVORITE_ACTION_URL = document.currentScript
    ? new URL('ajax/action.php', document.currentScript.src).href
    : 'ajax/action.php';

// ログイン後、ブラウザに保存していたお気に入りをアカウントへ移す。
// 1件ずつ順に送り、サーバが受け付けたもの(既に登録済みを含む)だけをブラウザから消す
function migrateLocalFavorites() {
    var pending = LocalFavorites.list();
    var moved = 0;
    var next = function () {
        var favorite = pending.shift();
        if (!favorite) {
            if (moved > 0) showMessage(window.translations.added_to_favorites, 'success');
            return;
        }
        var formData = new FormData();
        formData.append('action', 'add_favorite');
        formData.append('video_id', favorite.video_id || '');
        formData.append('title', favorite.title || favorite.video_id || '');
        formData.append('description', favorite.description || '');
        formData.append('thumbnail', favorite.thumbnail || '');
        fetch(FAVORITE_ACTION_URL, { method: 'POST', body: formData })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                // success: false でメッセージが無いのは登録済みの場合
                if (data.success || !data.message) {
                    LocalFavorites.remove(favorite.video_id);
                    if (data.success) moved++;
                }
                next();
            })
            .catch(function () { /* 通信に失敗した分は残し、次回のページ表示で再試行する */ });
    };
    next();
}

// 非ログイン時は、保存済みのお気に入りをボタンに反映する
document.addEventListener('DOMContentLoaded', function () {
    if (window.isLoggedIn) {
        try {
            if (LocalFavorites.list().length > 0) migrateLocalFavorites();
        } catch (e) { /* localStorage が使えない環境では何もしない */ }
        return;
    }
    document.querySelectorAll('.favorite-btn[data-video-id]').forEach(function (btn) {
        if (LocalFavorites.has(btn.getAttribute('data-video-id'))) setFavoriteButtonState(btn, true);
    });
});

// メッセージ表示
function showMessage(message, type) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `favorite-message ${type}`;
    messageDiv.textContent = message;
    document.body.appendChild(messageDiv);
    
    setTimeout(() => {
        messageDiv.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        messageDiv.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(messageDiv);
        }, 300);
    }, 3000);
}

// DOMContentLoaded時の初期化
document.addEventListener("DOMContentLoaded", function() {
    // Dropdown
    var dropdown = document.getElementsByClassName("dropdown");
    var i;

    for (i = 0; i < dropdown.length; i++) {
        dropdown[i].addEventListener("mouseover", function() {
            this.getElementsByClassName("dropdown-content")[0].style.display = "block";
        });
        dropdown[i].addEventListener("mouseout", function() {
            this.getElementsByClassName("dropdown-content")[0].style.display = "none";
        });
    }

    // Lazy Load
    const lazyImages = document.querySelectorAll('img[data-src]');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.onload = () => img.classList.add('loaded');
                observer.unobserve(img);
            }
        });
    });

    lazyImages.forEach(img => {
        imageObserver.observe(img);
    });
});

// スマートフォンメニュー外クリック時の処理
document.addEventListener("click", function(e) {
    if (document.getElementById("menu_sp") && document.getElementById("menu_sp").getAttribute("data-isopen") === "true") {
        if (!document.getElementById("menu_sp").contains(e.target) && (!document.getElementById("menu") || !document.getElementById("menu").contains(e.target))) {
            document.getElementById("menu_sp").setAttribute("data-isopen", "false");
        }
    }
});
