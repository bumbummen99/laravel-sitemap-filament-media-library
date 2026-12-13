<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts;

/**
 * A model whose sitemap URLs show Filament Media Library items, such as a post with a picked
 * thumbnail and embedded images. The package indexes these keys when the model is saved, so a
 * changed item re-renders only the records showing it.
 */
interface ShowsMediaLibraryItems
{
    /** @return iterable<int|string|null> MediaLibraryItem keys; null keys are ignored. */
    public function sitemapMediaLibraryItems(): iterable;
}
