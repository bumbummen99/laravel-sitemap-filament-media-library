<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem;
use SkyRaptor\LaravelSitemap\Contracts\MediaUsageIndex;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Console\Commands\IndexMediaLibraryItemsCommand;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts\ShowsMediaLibraryItems;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\MediaLibraryItemUsages;

class LaravelSitemapFilamentMediaLibraryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance remembers each record's items from updating until updated.
        $this->app->singleton(MediaLibraryItemUsages::class);
        $this->app->tag([MediaLibraryItemUsages::class], MediaUsageIndex::class);
    }

    public function boot(): void
    {
        if ($this->libraryItemsAreMediaOwners()) {
            $this->trackRecordsShowingItems();
        }

        if (! $this->app->runningInConsole()) {
            return;
        }

        $migrations = __DIR__.'/../../database/migrations';

        if (config('laravel-sitemap.load_migrations')) {
            $this->loadMigrationsFrom($migrations);
        } else {
            $this->publishesMigrations([
                $migrations => database_path('migrations'),
            ], ['laravel-sitemap-filament-media-library', 'laravel-sitemap-filament-media-library-migrations']);
        }

        $this->commands([IndexMediaLibraryItemsCommand::class]);
    }

    private function libraryItemsAreMediaOwners(): bool
    {
        $owners = config('laravel-sitemap.media_owner');

        foreach (is_array($owners) ? $owners : [$owners] as $owner) {
            if (is_string($owner) && is_a($owner, MediaLibraryItem::class, true)) {
                return true;
            }
        }

        return false;
    }

    private function trackRecordsShowingItems(): void
    {
        Event::listen('eloquent.updating: *', function (string $name, array $payload): void {
            $record = $payload[0] ?? null;

            if ($record instanceof Model && $record instanceof ShowsMediaLibraryItems) {
                $this->app->make(MediaLibraryItemUsages::class)->rememberBeforeUpdate($record);
            }
        });

        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event): void {
                $record = $payload[0] ?? null;

                if (! $record instanceof Model || ! $record instanceof ShowsMediaLibraryItems) {
                    return;
                }

                $usages = $this->app->make(MediaLibraryItemUsages::class);

                match ($event) {
                    'created' => $usages->sync([$record]),
                    'updated' => $usages->syncIfChanged($record),
                    'deleted' => $usages->forget($record),
                };
            });
        }
    }
}
