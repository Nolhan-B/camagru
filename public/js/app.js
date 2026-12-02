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

    /*
     * Likes and comments without reloading, in the feed and on the image page.
     * One listener on the document: posts added by the infinite scroll work too.
     * Without fetch the forms are submitted normally.
     */
    function initAjaxForms() {
        if (!window.fetch || !window.FormData || !document.documentElement.closest) {
            return;
        }

        function element(tag, className, text) {
            var node = document.createElement(tag);
            if (className) {
                node.className = className;
            }
            if (text !== undefined) {
                node.textContent = text; // never innerHTML: user content
            }
            return node;
        }

        function showFormError(form, message) {
            var box = form.parentNode.querySelector('.ajax-error');
            if (box) {
                box.parentNode.removeChild(box);
            }
            if (message) {
                box = element('p', 'ajax-error', message);
                box.setAttribute('role', 'alert');
                form.parentNode.insertBefore(box, form);
            }
        }

        function updateLike(form, result) {
            var button = form.querySelector('button');
            button.setAttribute('aria-pressed', result.liked ? 'true' : 'false');
            if (form.closest('.post')) {
                button.classList.toggle('is-liked', result.liked);
                button.title = result.liked ? 'Je n\'aime plus' : 'J\'aime';
                button.textContent = '♥ ' + result.likeCount;
            } else {
                button.classList.toggle('btn-outline', !result.liked);
                button.textContent = result.liked ? '♥ Aimé' : '♥ J\'aime';
                document.querySelector('.like-count').textContent = result.likeCount + ' j\'aime';
            }
        }

        function authorLink(result, className) {
            var link = element('a', className, result.author);
            link.href = result.authorUrl;
            return link;
        }

        function addFeedComment(post, form, result) {
            var list = post.querySelector('.post-comments');
            if (!list) {
                list = element('ul', 'post-comments');
                post.insertBefore(list, form);
            }
            var item = element('li');
            item.appendChild(authorLink(result, 'post-comment-author'));
            item.appendChild(document.createTextNode(' '));
            item.appendChild(element('span', 'post-comment-content', result.content));
            list.appendChild(item);

            post.querySelector('.post-comment-count').textContent = '💬 ' + result.commentCount;
            var more = post.querySelector('.post-more');
            if (more) {
                more.textContent = 'Voir les ' + result.commentCount + ' commentaires';
            }
        }

        function addPageComment(section, result) {
            var list = section.querySelector('.comment-list');
            if (!list) {
                list = element('ul', 'comment-list');
                section.replaceChild(list, section.querySelector('.empty-state'));
            }
            var item = element('li', 'comment');
            var meta = element('div', 'comment-meta');
            var time = element('time', '', result.date);
            time.setAttribute('datetime', result.createdAt);
            meta.appendChild(authorLink(result, ''));
            meta.appendChild(time);
            item.appendChild(meta);
            item.appendChild(element('p', 'comment-content', result.content));
            list.appendChild(item);
            section.querySelector('h2').textContent = 'Commentaires (' + result.commentCount + ')';
        }

        function handleResult(form, isLike, result) {
            if (result.redirect) {
                window.location.href = result.redirect;
                return;
            }
            if (result.error) {
                showFormError(form, result.error);
                return;
            }
            if (isLike) {
                updateLike(form, result);
                return;
            }
            var serverError = form.querySelector('.field-error');
            if (serverError) {
                serverError.parentNode.removeChild(serverError);
            }
            var post = form.closest('.post');
            if (post) {
                addFeedComment(post, form, result);
            } else {
                addPageComment(form.closest('.comments'), result);
            }
            form.elements.content.value = '';
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;
            var action = form.getAttribute('action');
            if (action !== '/image/like' && action !== '/image/comment') {
                return;
            }
            event.preventDefault();
            var button = form.querySelector('button');
            if (button.disabled) {
                return; // double click
            }
            button.disabled = true;
            showFormError(form, '');

            fetch(action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            }).then(function (result) {
                button.disabled = false;
                handleResult(form, action === '/image/like', result);
            }).catch(function () {
                button.disabled = false;
                showFormError(form, 'Une erreur est survenue. Recharge la page et réessaie.');
            });
        });
    }

    function initShareCopy() {
        // execCommand: the Clipboard API needs HTTPS and a recent browser
        document.addEventListener('click', function (event) {
            var button = event.target;
            if (!button.classList || !button.classList.contains('share-copy')) {
                return;
            }
            var input = document.createElement('input');
            input.value = button.getAttribute('data-url');
            button.parentNode.appendChild(input);
            input.select();
            var copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (e) {
                copied = false;
            }
            if (copied) {
                input.parentNode.removeChild(input);
                button.textContent = 'Lien copié';
            }
            // Otherwise the selected link stays visible: the user can copy it
        });
    }

    /*
     * Photo editor: choose a source (webcam or file), preview it with the
     * overlay on top, then publish. Both sources end up in the same 800x600
     * canvas, sent as the "photo" file. The overlay here is only a preview:
     * the final image is composed by the server.
     */
    function initEditor() {
        var editor = document.getElementById('editor');
        if (!editor || !window.fetch || !window.FormData || !window.DOMParser) {
            return;
        }

        function byId(id) {
            return document.getElementById('editor-' + id);
        }

        var form = byId('form');
        var video = byId('video');
        var canvas = byId('canvas');
        var overlay = byId('overlay');
        var fileInput = byId('file');
        var captureButton = byId('capture');
        var publishButton = byId('publish');
        var errorBox = byId('error');

        var mode = 'choice'; // choice | webcam | photo
        var photoSource = null; // webcam | file
        var stream = null;
        var sending = false;
        var request = 0; // ignores a webcam/file that answers after the user moved on

        function selectedOverlay() {
            return form.querySelector('input[name="overlay"]:checked');
        }

        function showError(message) {
            errorBox.textContent = message;
            errorBox.hidden = message === '';
        }

        function update() {
            var selected = selectedOverlay();
            var ready = selected !== null && !sending;

            byId('choice').hidden = mode !== 'choice';
            video.hidden = mode !== 'webcam';
            canvas.hidden = mode !== 'photo';
            overlay.hidden = mode === 'choice' || selected === null;
            if (selected) {
                overlay.src = '/overlays/' + encodeURIComponent(selected.value) + '.png';
            }

            captureButton.hidden = mode === 'photo';
            captureButton.disabled = !ready || mode !== 'webcam' || video.videoWidth === 0;
            publishButton.hidden = mode !== 'photo';
            publishButton.disabled = !ready;
            publishButton.textContent = sending ? 'Publication…' : 'Publier';
            byId('retake').hidden = mode !== 'photo';
            byId('retake').disabled = sending;
            byId('retake').textContent = photoSource === 'file' ? 'Choisir une autre photo' : 'Reprendre';
            byId('back').hidden = mode === 'choice';
            byId('back').disabled = sending;
            byId('hint').hidden = selected !== null;
        }

        function stopWebcam() {
            if (stream) {
                stream.getTracks().forEach(function (track) {
                    track.stop();
                });
                stream = null;
            }
        }

        function setMode(newMode) {
            mode = newMode;
            if (mode !== 'webcam') {
                stopWebcam();
            }
            update();
        }

        function getWebcam() {
            var constraints = { video: { width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false };
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                return navigator.mediaDevices.getUserMedia(constraints);
            }
            return new Promise(function (resolve, reject) {
                // Chrome 46 only has the prefixed callback version
                if (!navigator.webkitGetUserMedia) {
                    reject(new Error('unsupported'));
                    return;
                }
                navigator.webkitGetUserMedia({ video: true, audio: false }, resolve, reject);
            });
        }

        function startWebcam() {
            var current = ++request;
            showError('');
            getWebcam().then(function (newStream) {
                if (current !== request) {
                    newStream.getTracks().forEach(function (track) {
                        track.stop();
                    });
                    return;
                }
                stream = newStream;
                photoSource = 'webcam';
                if ('srcObject' in video) {
                    video.srcObject = stream;
                } else {
                    video.src = URL.createObjectURL(stream);
                }
                setMode('webcam');
            }).catch(function () {
                if (current === request) {
                    setMode('choice');
                    showError('Webcam indisponible ou accès refusé. Tu peux importer une photo à la place.');
                }
            });
        }

        // Fills the canvas like CSS object-fit: cover, so the result matches the preview
        function drawCover(source, width, height, mirror) {
            var context = canvas.getContext('2d');
            var scale = Math.max(canvas.width / width, canvas.height / height);
            var w = width * scale;
            var h = height * scale;

            context.save();
            context.fillStyle = '#fff'; // transparent PNGs: JPEG has no alpha
            context.fillRect(0, 0, canvas.width, canvas.height);
            if (mirror) {
                context.translate(canvas.width, 0);
                context.scale(-1, 1);
            }
            context.drawImage(source, (canvas.width - w) / 2, (canvas.height - h) / 2, w, h);
            context.restore();
        }

        function loadFile(file) {
            var current = ++request;
            var url = URL.createObjectURL(file);
            var image = new Image();
            showError('');
            image.onload = function () {
                URL.revokeObjectURL(url);
                if (current === request) {
                    drawCover(image, image.naturalWidth, image.naturalHeight, false);
                    photoSource = 'file';
                    setMode('photo');
                }
            };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                if (current === request) {
                    showError('Ce fichier n\'est pas une image lisible.');
                }
            };
            image.src = url;
        }

        function canvasToBlob(callback) {
            if (canvas.toBlob) {
                canvas.toBlob(callback, 'image/jpeg', 0.92);
                return;
            }
            // Chrome < 50
            var binary = atob(canvas.toDataURL('image/jpeg', 0.92).split(',')[1]);
            var bytes = new Uint8Array(binary.length);
            for (var i = 0; i < binary.length; i++) {
                bytes[i] = binary.charCodeAt(i);
            }
            callback(new Blob([bytes], { type: 'image/jpeg' }));
        }

        // The server redirects to /editor: take the message and thumbnails from that page
        function showResult(html, url, keepMode) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var photos = doc.getElementById('editor-photos');
            if (!photos) {
                window.location.href = url; // e.g. logged out meanwhile
                return;
            }
            var oldFlash = document.querySelector('.flash');
            var flash = doc.querySelector('.flash');
            if (oldFlash) {
                oldFlash.parentNode.removeChild(oldFlash);
            }
            if (flash) {
                editor.parentNode.insertBefore(flash, editor);
                flash.scrollIntoView(false);
            }
            byId('photos').innerHTML = photos.innerHTML;
            // Keep the photo on screen after an error, so the user can retry
            if (!keepMode && (!flash || !flash.classList.contains('alert-error'))) {
                setMode('choice');
            }
        }

        function publish() {
            sending = true;
            showError('');
            update();
            canvasToBlob(function (blob) {
                var data = new FormData();
                data.append('csrf', form.querySelector('input[name="csrf"]').value);
                data.append('overlay', selectedOverlay().value);
                data.append('photo', blob, 'photo.jpg');

                fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin' })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }
                        return response.text().then(function (html) {
                            sending = false;
                            showResult(html, response.url);
                            update();
                        });
                    })
                    .catch(function () {
                        sending = false;
                        showError('La publication a échoué. Recharge la page et réessaie.');
                        update();
                    });
            });
        }

        byId('use-webcam').addEventListener('click', startWebcam);
        byId('use-file').addEventListener('click', function () {
            fileInput.click();
        });
        fileInput.addEventListener('change', function () {
            if (fileInput.files.length > 0) {
                loadFile(fileInput.files[0]);
            }
            fileInput.value = ''; // picking the same file again must fire "change"
        });
        video.addEventListener('loadeddata', update);
        captureButton.addEventListener('click', function () {
            drawCover(video, video.videoWidth, video.videoHeight, true);
            setMode('photo');
        });
        byId('retake').addEventListener('click', function () {
            if (photoSource === 'file') {
                fileInput.click();
            } else {
                startWebcam();
            }
        });
        byId('back').addEventListener('click', function () {
            request++;
            showError('');
            setMode('choice');
        });
        form.addEventListener('change', update);
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (mode === 'photo' && selectedOverlay() && !sending) {
                publish();
            }
        });
        byId('photos').addEventListener('submit', function (event) {
            var deleteForm = event.target;
            var button = deleteForm.querySelector('button');
            event.preventDefault();
            if (button.disabled || !window.confirm('Supprimer cette photo ?')) {
                return;
            }
            button.disabled = true;
            showError('');
            fetch(deleteForm.getAttribute('action'), {
                method: 'POST',
                body: new FormData(deleteForm),
                credentials: 'same-origin'
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text().then(function (html) {
                    // A photo being prepared stays on screen
                    showResult(html, response.url, true);
                });
            }).catch(function () {
                button.disabled = false;
                showError('La suppression a échoué. Recharge la page et réessaie.');
            });
        });
        window.addEventListener('pagehide', stopWebcam);

        update();
    }

    initInfiniteScroll();
    initAjaxForms();
    initShareCopy();
    initEditor();
})();
