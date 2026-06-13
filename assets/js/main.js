var currentGenre = '';

function searchGames() {
    var query = document.getElementById('searchInput').value;
    fetchGames(query, currentGenre);
}

function filterGenre(genre, el) {
    currentGenre = genre;
    var buttons = document.querySelectorAll('.filter-btn');
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].classList.remove('active');
    }
    el.classList.add('active');
    fetchGames(document.getElementById('searchInput').value, genre);
}

function fetchGames(query, genre) {
    var container = document.getElementById('gamesContainer');
    if (!container) return;
    container.style.opacity = '0.3';

    var xhr = new XMLHttpRequest();
    var url = '/gamevault/ajax/search-games.php?q=' + encodeURIComponent(query) + '&genre=' + encodeURIComponent(genre);

    xhr.open('GET', url, true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            container.innerHTML = xhr.responseText;
            container.style.opacity = '1';
        }
    };
    xhr.send();
}

window.onload = function () {
    var searchInput = document.getElementById('searchInput');
    if (searchInput) {
        var timeout = null;
        searchInput.onkeyup = function () {
            clearTimeout(timeout);
            var val = this.value;
            timeout = setTimeout(function () {
                fetchGames(val, currentGenre);
            }, 400);
        };
    }
};