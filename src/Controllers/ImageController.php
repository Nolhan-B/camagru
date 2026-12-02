<?php

declare(strict_types=1);

final class ImageController
{
    public static function show(): void
    {
        $image = self::findImage(input_string($_GET, 'id'));
        if ($image === null) {
            not_found();
        }
        self::renderImage($image);
    }

    public static function toggleLike(): void
    {
        $user = require_login();
        csrf_check();

        $image = self::findImage(input_string($_POST, 'id'));
        if ($image === null) {
            not_found();
        }
        $liked = LikeRepository::toggle($user->id, $image->id);
        if ($liked) {
            self::notifyLike($image, $user);
        }
        if (wants_json()) {
            json_response([
                'liked' => $liked,
                'likeCount' => ImageRepository::findByUuid($image->uuid)?->likeCount ?? 0,
            ]);
        }
        redirect(self::backUrl($image));
    }

    public static function comment(): void
    {
        $user = require_login();
        csrf_check();

        $image = self::findImage(input_string($_POST, 'id'));
        if ($image === null) {
            not_found();
        }

        $content = trim(input_string($_POST, 'content'));
        $error = CommentValidator::content($content);
        if ($error !== null) {
            if (wants_json()) {
                json_response(['error' => $error]);
            }
            http_response_code(422);
            self::renderImage($image, $error, $content);
            return;
        }

        CommentRepository::create($image->id, $user->id, $content);
        self::notifyAuthor($image, $user, $content);

        if (wants_json()) {
            // Raw text: app.js inserts it with textContent, never as HTML
            $now = date('Y-m-d H:i:s');
            json_response([
                'author' => $user->username,
                'authorUrl' => '/users?id=' . $user->uuid,
                'content' => $content,
                'createdAt' => $now,
                'date' => format_date($now),
                'commentCount' => ImageRepository::findByUuid($image->uuid)?->commentCount ?? 0,
            ]);
        }

        flash('success', 'Commentaire publié.');
        redirect(self::backUrl($image, '#comments'));
    }

    public static function delete(): void
    {
        $user = require_login();
        csrf_check();

        $uuid = input_string($_POST, 'id');
        // Same 404 for an unknown image and for someone else's
        if (!is_uuid($uuid) || !ImageRepository::deleteOwned($uuid, $user->id)) {
            not_found();
        }
        $path = image_path($uuid);
        if (is_file($path)) {
            unlink($path);
        }

        flash('success', 'Photo supprimée.');
        redirect('/editor');
    }

    /**
     * One email per image and per session: like/unlike/like must not flood the author.
     */
    private static function notifyLike(Image $image, User $liker): void
    {
        $author = UserRepository::findById($image->userId);
        if ($author === null || !$author->notifyComments || $author->id === $liker->id) {
            return;
        }
        if (isset($_SESSION['like_notified'][$image->id])) {
            return;
        }
        $_SESSION['like_notified'][$image->id] = true;
        if (!Mailer::sendLikeNotification($author->email, $author->username, $liker->username, $image->uuid)) {
            error_log('Like notification email could not be sent');
        }
    }

    private static function notifyAuthor(Image $image, User $commenter, string $content): void
    {
        $author = UserRepository::findById($image->userId);
        if ($author === null || !$author->notifyComments || $author->id === $commenter->id) {
            return;
        }
        // The comment is saved: a mail failure must not turn it into an error page
        if (!Mailer::sendCommentNotification($author->email, $author->username, $commenter->username, $content, $image->uuid)) {
            error_log('Comment notification email could not be sent');
        }
    }

    /**
     * Back to the post in the feed when the form came from there, otherwise
     * to the image page. Only these two targets: never redirect to a URL
     * taken from the request (open redirect).
     */
    private static function backUrl(Image $image, string $imageAnchor = ''): string
    {
        if (input_string($_POST, 'from') === 'feed') {
            // Back to the page the post was on; only a validated integer goes in the URL
            $page = parse_page(input_string($_POST, 'page'));
            $query = $page !== null && $page > 1 ? '?page=' . $page : '';
            return '/' . $query . '#post-' . $image->uuid;
        }
        return '/image?id=' . $image->uuid . $imageAnchor;
    }

    private static function findImage(string $uuid): ?Image
    {
        return is_uuid($uuid) ? ImageRepository::findByUuid($uuid) : null;
    }

    private static function renderImage(Image $image, ?string $commentError = null, string $oldComment = ''): void
    {
        $user = current_user();
        render('image', [
            'title' => 'Photo de ' . $image->authorUsername,
            // Open Graph: the preview social networks show for a shared link
            'og' => [
                'og:type' => 'article',
                'og:site_name' => 'Camagru',
                'og:title' => 'Photo de ' . $image->authorUsername . ' sur Camagru',
                'og:url' => absolute_url('/image?id=' . $image->uuid),
                'og:image' => absolute_url($image->url()),
            ],
            'image' => $image,
            'comments' => CommentRepository::findByImage($image->id),
            'liked' => $user !== null && LikeRepository::exists($user->id, $image->id),
            'loggedIn' => $user !== null,
            'commentError' => $commentError,
            'oldComment' => $oldComment,
        ]);
    }
}
