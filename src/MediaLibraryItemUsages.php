<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;
use RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem;
use SkyRaptor\LaravelSitemap\Contracts\RelatedModelUsageIndex;
use SkyRaptor\LaravelSitemap\Facades\LaravelSitemap;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts\ShowsMediaLibraryItems;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Models\MediaLibraryItemUsage;
use WeakMap;

/** Index of the media library items each ShowsMediaLibraryItems record shows. */
final class MediaLibraryItemUsages implements RelatedModelUsageIndex
{
    private const int BATCH_SIZE = 1000;

    /** Length of the index's key columns. */
    private const int MAX_KEY_LENGTH = 191;

    /** @var WeakMap<Model, MediaLibraryItemSnapshot> */
    private WeakMap $beforeUpdate;

    public function __construct()
    {
        $this->beforeUpdate = new WeakMap;
    }

    /**
     * Refreshes the indexed items of a record and re-renders its URLs, e.g. after changing its
     * items through a pivot table, which fires no model events.
     */
    public function refresh(Model&ShowsMediaLibraryItems $record): void
    {
        $key = $this->storableKey($record->getKey())
            ?? throw new LogicException('A persisted record with a supported key is required to refresh its media library items.');

        $this->sync([$record]);
        LaravelSitemap::modelsChanged($record::class, [$key], $record->getConnectionName());
    }

    public function recordsShowing(string $owner, array $keys): array
    {
        if (! is_a($owner, MediaLibraryItem::class, true)) {
            return [];
        }

        $records = [];

        foreach (array_chunk(array_map(strval(...), $keys), self::BATCH_SIZE) as $chunk) {
            foreach (MediaLibraryItemUsage::query()->whereIn('item_key', $chunk)->distinct()->get(['model', 'model_key']) as $usage) {
                $model = $usage->getAttribute('model');
                $key = $usage->getAttribute('model_key');

                if (is_string($model) && is_a($model, Model::class, true) && is_string($key)) {
                    $records[$model][$key] = $key;
                }
            }
        }

        return array_map(array_values(...), $records);
    }

    /** @internal */
    public function rememberBeforeUpdate(Model&ShowsMediaLibraryItems $record): void
    {
        $before = clone $record;
        $before->setRawAttributes($record->getRawOriginal(), true);
        $before->unsetRelations();

        $this->beforeUpdate[$record] = new MediaLibraryItemSnapshot(
            $this->itemKeys($before),
            $this->storableKey($before->getKey()),
        );
    }

    /** @internal */
    public function syncIfChanged(Model&ShowsMediaLibraryItems $record): void
    {
        $before = $this->beforeUpdate[$record] ?? null;
        unset($this->beforeUpdate[$record]);

        if ($before === null || $this->wasRestored($record)) {
            $this->sync([$record]);

            return;
        }

        if ($before->items !== $this->itemKeys($record) || $before->modelKey !== $this->storableKey($record->getKey())) {
            $this->sync([$record], $before->modelKey === null ? [] : [$before->modelKey]);
        }
    }

    /**
     * Replaces the indexed items of the given records with the items they currently show.
     *
     * @internal
     *
     * @param  iterable<Model&ShowsMediaLibraryItems>  $records
     * @param  list<string>  $previousKeys  Former keys of a record whose primary key changed.
     */
    public function sync(iterable $records, array $previousKeys = []): void
    {
        $wanted = [];
        $keysByModel = [];

        foreach ($records as $record) {
            $this->ensureDefaultConnection($record);

            if (($key = $this->storableKey($record->getKey())) === null) {
                continue;
            }

            $keysByModel[$record::class] = [...($keysByModel[$record::class] ?? []), ...$previousKeys, $key];

            foreach ($this->itemKeys($record) as $item) {
                $row = ['model' => $record::class, 'model_key' => $key, 'item_key' => $item];
                $wanted[serialize($row)] = $row;
            }
        }

        foreach ($keysByModel as $model => $keys) {
            foreach (array_chunk(array_values(array_unique($keys)), self::BATCH_SIZE) as $chunk) {
                $stale = [];

                foreach (MediaLibraryItemUsage::query()->where('model', $model)->whereIn('model_key', $chunk)->get() as $usage) {
                    $row = serialize($usage->only(['model', 'model_key', 'item_key']));

                    if (isset($wanted[$row])) {
                        unset($wanted[$row]);
                    } else {
                        $stale[] = $usage->getKey();
                    }
                }

                if ($stale !== []) {
                    MediaLibraryItemUsage::query()->whereKey($stale)->delete();
                }
            }
        }

        foreach (array_chunk(array_values($wanted), self::BATCH_SIZE) as $rows) {
            MediaLibraryItemUsage::query()->insertOrIgnore($rows);
        }
    }

    /** @internal */
    public function forget(Model&ShowsMediaLibraryItems $record): void
    {
        unset($this->beforeUpdate[$record]);
        $this->ensureDefaultConnection($record);

        $keys = array_filter([
            $this->storableKey($record->getKey()),
            $this->storableKey($record->getRawOriginal($record->getKeyName())),
        ], static fn (?string $key): bool => $key !== null);

        if ($keys !== []) {
            MediaLibraryItemUsage::query()->where('model', $record::class)->whereIn('model_key', array_unique($keys))->delete();
        }
    }

    /** @return list<string> Sorted, distinct item keys the record shows, read from its own attributes. */
    private function itemKeys(Model&ShowsMediaLibraryItems $record): array
    {
        $record = clone $record;
        $record->unsetRelations();
        $keys = [];

        foreach ($record->sitemapMediaLibraryItems() as $item) {
            if (($item = $this->storableKey($item)) !== null) {
                $keys[$item] = $item;
            }
        }

        ksort($keys);

        return array_values($keys);
    }

    private function wasRestored(Model $record): bool
    {
        return method_exists($record, 'getDeletedAtColumn')
            && method_exists($record, 'trashed')
            && $record->wasChanged($record->getDeletedAtColumn())
            && ! $record->trashed();
    }

    private function storableKey(mixed $key): ?string
    {
        if (is_int($key) || (is_string($key) && $key !== '' && strlen($key) <= self::MAX_KEY_LENGTH)) {
            return (string) $key;
        }

        return null;
    }

    private function ensureDefaultConnection(Model $record): void
    {
        if ($record->getConnection()->getName() !== DB::getDefaultConnection()) {
            throw new LogicException('Records showing media library items must use the default database connection.');
        }
    }
}
