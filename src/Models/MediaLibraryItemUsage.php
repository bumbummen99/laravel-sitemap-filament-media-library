<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Models;

use Illuminate\Database\Eloquent\Model;

/** @internal One media library item shown by one record, maintained from ShowsMediaLibraryItems. */
final class MediaLibraryItemUsage extends Model
{
    public $timestamps = false;

    protected $table = 'sitemap_media_library_item_usages';

    protected $guarded = [];
}
