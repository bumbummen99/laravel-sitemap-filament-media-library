<?php

declare(strict_types=1);

use RalphJSmit\Filament\Explore\Data\FileData;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\RichContentMedia;

it('reads the item keys of images in stored HTML', function (): void {
    $picked = FileData::encryptKeyHash('media-library-item:7');
    $folder = FileData::encryptKeyHash('media-library-folder:8');

    expect(RichContentMedia::itemKeys(
        "<img data-id=\"{$picked}\"><img alt='' data-id='9|thumb,webp'><img data-id=\"{$folder}\"><img src=\"7.jpg\"><img data-id=\"{$picked}|thumb\">",
    ))->toBe(['7', '9']);
});

it('reads the item keys of images in a stored JSON document', function (): void {
    $picked = FileData::encryptKeyHash('media-library-item:7');
    $folder = FileData::encryptKeyHash('media-library-folder:8');

    expect(RichContentMedia::itemKeys(['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'image', 'attrs' => ['id' => $picked]]]],
        ['type' => 'image', 'attrs' => ['id' => '9']],
        ['type' => 'image', 'attrs' => ['id' => $folder]],
        ['type' => 'text', 'attrs' => ['id' => '10']],
    ]]))->toBe(['7', '9']);
});

it('reads no item keys from empty content', function (): void {
    expect(RichContentMedia::itemKeys(null))->toBe([])
        ->and(RichContentMedia::itemKeys(''))->toBe([]);
});
