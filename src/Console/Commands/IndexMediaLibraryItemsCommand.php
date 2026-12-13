<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use SkyRaptor\LaravelSitemap\Facades\LaravelSitemap;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts\ShowsMediaLibraryItems;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\MediaLibraryItemUsages;

final class IndexMediaLibraryItemsCommand extends Command
{
    private const int CHUNK_SIZE = 500;

    protected $signature = 'sitemap:index-media-library
        {model?* : Models implementing ShowsMediaLibraryItems; defaults to those tracked by the configured entries}';

    protected $description = 'Index which media library items existing records show, e.g. after adopting ShowsMediaLibraryItems.';

    public function handle(MediaLibraryItemUsages $usages): int
    {
        $models = $this->input->getArgument('model');
        $models = is_array($models) && $models !== []
            ? $models
            : array_values(array_filter(LaravelSitemap::trackedModels(), static fn (string $model): bool => is_subclass_of($model, ShowsMediaLibraryItems::class)));

        foreach ($models as $model) {
            if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_subclass_of($model, ShowsMediaLibraryItems::class)) {
                $this->components->error('Not an Eloquent model implementing '.ShowsMediaLibraryItems::class.': '.(is_string($model) ? $model : gettype($model)));

                return self::FAILURE;
            }

            $count = 0;

            $model::query()->chunkById(self::CHUNK_SIZE, function (Collection $records) use ($usages, &$count): void {
                $this->syncRecords($records, $usages);
                $count += $records->count();
            });

            $this->components->info("Indexed the media library items of {$count} {$model} records.");
        }

        return self::SUCCESS;
    }

    /** @param iterable<Model> $records */
    private function syncRecords(iterable $records, MediaLibraryItemUsages $usages): void
    {
        $recordsToIndex = [];

        foreach ($records as $record) {
            if (! $record instanceof ShowsMediaLibraryItems) {
                throw new LogicException('An indexed record must implement '.ShowsMediaLibraryItems::class.'.');
            }

            $recordsToIndex[] = $record;
        }

        $usages->sync($recordsToIndex);
    }
}
