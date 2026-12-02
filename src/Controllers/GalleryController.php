<?php

declare(strict_types=1);

final class GalleryController
{
    // Comments shown under each post in the feed; the rest is on the image page
    public const PREVIEW_COMMENTS = 2;

    // The subject requires at least 5 images per page
    public const PER_PAGE = 5;

    public static function index(): void
    {
        $rawPage = input_string($_GET, 'page');
        $page = $rawPage === '' ? 1 : parse_page($rawPage);
        $totalPages = max(1, (int) ceil(ImageRepository::countAll() / self::PER_PAGE));

        // Checked before computing the offset: a huge ?page= can't overflow it
        if ($page === null || $page > $totalPages) {
            not_found();
        }

        $images = ImageRepository::findPage(self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        render('gallery', [
            'title' => $page === 1 ? 'Galerie' : "Galerie · page $page",
            'posts' => self::posts($images),
            'page' => $page,
            'totalPages' => $totalPages,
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
