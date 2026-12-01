<?php

declare(strict_types=1);

final class GalleryController
{
    // Comments shown under each post in the feed; the rest is on the image page
    public const PREVIEW_COMMENTS = 2;

    public static function index(): void
    {
        render('gallery', [
            'title' => 'Galerie',
            'posts' => self::posts(ImageRepository::findAll()),
        ]);
    }

    /**
     * Everything views/partials/post.php needs for each image, fetched in
     * 2 queries whatever the number of images. Reusable to render the next
     * batch of posts (infinite scroll).
     *
     * @param Image[] $images
     * @return array<int, array{image: Image, liked: bool, comments: Comment[]}>
     */
    public static function posts(array $images): array
    {
        $ids = array_map(fn (Image $image) => $image->id, $images);
        $user = current_user();
        $liked = $user !== null ? LikeRepository::likedAmong($user->id, $ids) : [];
        $comments = CommentRepository::latestByImages($ids, self::PREVIEW_COMMENTS);

        return array_map(fn (Image $image) => [
            'image' => $image,
            'liked' => isset($liked[$image->id]),
            'comments' => $comments[$image->id] ?? [],
        ], $images);
    }
}
