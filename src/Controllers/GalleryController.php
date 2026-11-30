<?php

declare(strict_types=1);

final class GalleryController
{
    public static function index(): void
    {
        render('gallery', ['title' => 'Galerie', 'images' => ImageRepository::findAll()]);
    }
}
