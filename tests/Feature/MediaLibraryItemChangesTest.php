<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RalphJSmit\Filament\Explore\Data\FileData;
use RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem;
use SkyRaptor\LaravelSitemap\Jobs\GenerateSitemap;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\MediaLibraryItemUsages;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\Fixtures\Article;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\Fixtures\ArticlesEntry;

function replaceItemFile(MediaLibraryItem $item, string $fileName): void
{
    $item->addMediaFromString('image')->usingFileName($fileName)->toMediaCollection($item->getMediaLibraryCollectionName());
}

/** @return list<string> The articles with a pending sitemap change. */
function changedArticles(): array
{
    // Runs deferred work as the end of a request or job would.
    app(DeferredCallbackCollection::class)->invoke();

    /** @var list<string> */
    return DB::table('sitemap_changes')->whereNull('batch')->where('model', Article::class)
        ->orderBy('model_key')->pluck('model_key')->map(fn (mixed $key): string => (string) $key)->all();
}

/** @return list<string> Indexed usages as "article uses item". */
function usages(): array
{
    /** @var list<string> */
    return DB::table('sitemap_media_library_item_usages')->orderBy('model_key')->orderBy('item_key')->get()
        ->map(function (object $usage): string {
            expect($usage->model)->toBe(Article::class);

            return $usage->model_key.' uses '.$usage->item_key;
        })->all();
}

/** @return list<string> The usage index queries the operation runs. */
function usageQueries(Closure $operation): array
{
    $active = true;
    $queries = [];

    DB::listen(static function (QueryExecuted $query) use (&$active, &$queries): void {
        if ($active && str_contains($query->sql, 'sitemap_media_library_item_usages')) {
            $queries[] = $query->sql;
        }
    });

    try {
        $operation();
    } finally {
        $active = false;
    }

    return $queries;
}

beforeEach(function (): void {
    Queue::fake([GenerateSitemap::class]);

    foreach (range(1, 3) as $item) {
        replaceItemFile(MediaLibraryItem::query()->withoutGlobalScopes()->create(), "item-{$item}.jpg");
    }

    // A thumbnail picked with MediaPicker, a picked image in HTML content and an uploaded image in JSON content.
    Article::query()->create(['thumbnail_id' => 1]);
    Article::query()->create(['content' => '<p><img src="x" data-id="'.FileData::encryptKeyHash('media-library-item:1').'|thumb"></p>']);
    Article::query()->create(['thumbnail_id' => 3, 'content' => ['type' => 'doc', 'content' => [
        ['type' => 'image', 'attrs' => ['id' => '2']],
    ]]]);

    app(DeferredCallbackCollection::class)->invoke();
    Bus::dispatchNow(new GenerateSitemap);
    ArticlesEntry::$rendered = [];
});

it('re-renders only the articles showing a replaced item', function (): void {
    replaceItemFile(MediaLibraryItem::query()->findOrFail(1), 'item-1-v2.jpg');

    expect(changedArticles())->toBe(['1', '2']);

    Bus::dispatchNow(new GenerateSitemap);

    expect(ArticlesEntry::$rendered)->toBe([['1', '2']]);
    expect($this->get('/sitemap.xml')->assertOk()->streamedContent())->toContain('https://example.test/media/item-1-v2.jpg');
});

it('re-renders the articles showing an updated or deleted item', function (): void {
    MediaLibraryItem::query()->findOrFail(2)->update(['alt_text' => 'Renamed']);
    expect(changedArticles())->toBe(['3']);

    Bus::dispatchNow(new GenerateSitemap);

    MediaLibraryItem::query()->findOrFail(3)->delete();
    expect(changedArticles())->toBe(['3']);
});

it('follows article saves and deletes', function (): void {
    Article::query()->findOrFail(1)->update(['thumbnail_id' => 2]);
    Article::query()->findOrFail(3)->delete();

    expect(usages())->toBe(['1 uses 2', '2 uses 1']);
});

it('restores the usages of a restored article', function (): void {
    $article = Article::query()->findOrFail(1);
    $article->delete();

    expect(usages())->toBe(['2 uses 1', '3 uses 2', '3 uses 3']);

    $article->restore();

    expect(usages())->toBe(['1 uses 1', '2 uses 1', '3 uses 2', '3 uses 3']);
});

it('keeps the usages deleted when a restore rolls back', function (): void {
    $article = Article::query()->findOrFail(1);
    $article->delete();

    expect(fn () => DB::transaction(function () use ($article): void {
        $article->restore();

        throw new RuntimeException('Roll back the restore.');
    }))->toThrow(RuntimeException::class);

    expect(usages())->toBe(['2 uses 1', '3 uses 2', '3 uses 3']);
});

it('leaves the usages unchanged when a save rolls back', function (): void {
    DB::beginTransaction();
    Article::query()->findOrFail(1)->update(['thumbnail_id' => 3]);
    Article::query()->create(['thumbnail_id' => 1]);
    DB::rollBack();

    expect(usages())->toBe(['1 uses 1', '2 uses 1', '3 uses 2', '3 uses 3']);
});

it('moves the usages when the article primary key changes', function (): void {
    $article = Article::query()->findOrFail(1);
    $article->setAttribute($article->getKeyName(), 10);
    $article->save();

    expect(usages())->toBe(['10 uses 1', '2 uses 1', '3 uses 2', '3 uses 3']);
});

it('refreshes the usages and re-renders the article after a pivot change', function (): void {
    $article = Article::query()->findOrFail(1);

    DB::transaction(function () use ($article): void {
        $article->gallery()->attach(3);
        app(MediaLibraryItemUsages::class)->refresh($article);
    });

    expect(usages())->toBe(['1 uses 1', '1 uses 3', '2 uses 1', '3 uses 2', '3 uses 3']);
    expect(changedArticles())->toBe(['1']);

    $article->gallery()->detach(3);
    app(MediaLibraryItemUsages::class)->refresh($article);

    expect(usages())->toBe(['1 uses 1', '2 uses 1', '3 uses 2', '3 uses 3']);
});

it('does not query the usages when fields unrelated to media change', function (): void {
    $article = Article::query()->findOrFail(1);

    expect(usageQueries(fn () => $article->update(['published' => false])))->toBe([]);
});

it('skips index writes when the usages are unchanged or empty', function (): void {
    $article = Article::query()->findOrFail(1);

    $queries = usageQueries(fn () => app(MediaLibraryItemUsages::class)->sync([$article]));
    expect($queries)->toHaveCount(1)->and(strtolower($queries[0]))->toStartWith('select');

    $queries = usageQueries(fn () => Article::query()->create());
    expect($queries)->toHaveCount(1)->and(strtolower($queries[0]))->toStartWith('select');
});

it('indexes existing articles with the index command', function (): void {
    DB::table('articles')->insert(['thumbnail_id' => 3, 'content' => json_encode(['type' => 'doc', 'content' => [
        ['type' => 'image', 'attrs' => ['id' => '2']],
    ]])]);
    DB::table('sitemap_media_library_item_usages')->where('model_key', '1')->delete();

    $this->artisan('sitemap:index-media-library')->assertSuccessful();

    expect(usages())->toBe(['1 uses 1', '2 uses 1', '3 uses 2', '3 uses 3', '4 uses 2', '4 uses 3']);
});

it('rejects models that do not show media library items', function (): void {
    $this->artisan('sitemap:index-media-library', ['model' => [MediaLibraryItem::class]])->assertFailed();
});
