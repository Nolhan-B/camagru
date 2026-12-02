/*
 * Camagru front-end. Plain ES5 + feature detection: the subject requires
 * Firefox >= 41 and Chrome >= 46, so every enhancement must degrade to the
 * server-rendered pages.
 */
(function () {
    'use strict';

    /*
     * Infinite scroll on the gallery feed.
     * Fetches the next server page (/?page=N, the same URL as the "Suivant"
     * link), takes its posts and its pagination, and appends them. Without
     * fetch or IntersectionObserver (Firefox < 55, Chrome < 51) or if a request
     * fails, the regular pagination links stay usable.
     */
    function initInfiniteScroll() {
        var feed = document.getElementById('feed');
        var pagination = document.querySelector('.pagination');
        if (!feed || !pagination || !window.fetch || !window.DOMParser || !('IntersectionObserver' in window)) {
            return;
        }

        var loading = false;
        var observer = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting) {
                loadNext();
            }
        }, { rootMargin: '400px 0px' });

        function nextUrl() {
            var link = pagination.querySelector('a[rel="next"]');
            return link ? link.href : null;
        }

        function stop() {
            observer.disconnect();
            pagination.parentNode.removeChild(pagination);
        }

        // Back to plain links: the user can still click "Suivant"
        function fallback() {
            observer.disconnect();
            pagination.classList.remove('is-infinite', 'is-loading');
        }

        function appendPosts(newFeed) {
            var node = newFeed.firstElementChild;
            while (node) {
                var next = node.nextElementSibling;
                // An image published while scrolling shifts the pages by one:
                // never show the same post twice
                if (!node.id || !document.getElementById(node.id)) {
                    feed.appendChild(node);
                }
                node = next;
            }
        }

        function loadNext() {
            var url = nextUrl();
            if (loading) {
                return;
            }
            if (!url) {
                stop();
                return;
            }
            loading = true;
            pagination.classList.add('is-loading');

            fetch(url, { credentials: 'same-origin' })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.text();
                })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var newFeed = doc.getElementById('feed');
                    var newPagination = doc.querySelector('.pagination');

                    if (newFeed) {
                        appendPosts(newFeed);
                    }
                    loading = false;
                    pagination.classList.remove('is-loading');

                    if (!newPagination || !newPagination.querySelector('a[rel="next"]')) {
                        stop();
                        return;
                    }
                    pagination.innerHTML = newPagination.innerHTML;
                    // Re-observe: if the sentinel is still on screen (short
                    // posts, big screen), the callback fires again right away
                    observer.unobserve(pagination);
                    observer.observe(pagination);
                })
                .catch(function () {
                    loading = false;
                    fallback();
                });
        }

        pagination.classList.add('is-infinite');
        observer.observe(pagination);
    }

    initInfiniteScroll();
})();
