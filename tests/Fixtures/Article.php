<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem;
use SkyRaptor\LaravelSitemap\Concerns\TracksSitemapChanges;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts\ShowsMediaLibraryItems;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\RichContentMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

/** Shows a thumbnail picked with MediaPicker, the images embedded in its RichEditor content and a gallery. */
class Article extends Model implements ShowsMediaLibraryItems, Sitemapable
{
    use SoftDeletes;
    use TracksSitemapChanges;

    protected $guarded = [];

    protected $casts = ['content' => 'array'];

    /** @return BelongsToMany<MediaLibraryItem, $this> */
    public function gallery(): BelongsToMany
    {
        return $this->belongsToMany(MediaLibraryItem::class);
    }

    public function sitemapMediaLibraryItems(): iterable
    {
        return [...$this->itemKeys(), ...$this->gallery->modelKeys()];
    }

    public function toSitemapTag(): Url
    {
        $url = Url::create('https://example.test/articles/'.(string) $this->getKey());

        foreach (MediaLibraryItem::query()->whereKey($this->itemKeys())->get() as $item) {
            foreach ($item->getMedia($item->getMediaLibraryCollectionName()) as $media) {
                $url->addImage('https://example.test/media/'.$media->file_name);
            }
        }

        return $url;
    }

    /** @return list<int|string> */
    private function itemKeys(): array
    {
        $thumbnail = $this->getAttribute('thumbnail_id');
        $content = $this->getAttribute('content');

        return [
            ...(is_int($thumbnail) || is_string($thumbnail) ? [$thumbnail] : []),
            ...RichContentMedia::itemKeys(is_array($content) || is_string($content) ? $content : null),
        ];
    }
}
