<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary;

/** @internal The items and primary key of a record before it is updated. */
final readonly class MediaLibraryItemSnapshot
{
    /** @param list<string> $items */
    public function __construct(
        public array $items,
        public ?string $modelKey,
    ) {}
}
