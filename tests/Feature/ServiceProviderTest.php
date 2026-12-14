<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Providers\LaravelSitemapFilamentMediaLibraryServiceProvider;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\Fixtures\Article;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\TestCase;

/** Media library items are not media owners here, e.g. while the app configures another owner. */
class ServiceProviderTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('laravel-sitemap-spatie-medialibrary.media_owner', null);
    }

    public function test_records_are_not_indexed_while_media_library_items_are_not_media_owners(): void
    {
        $queries = [];
        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        Article::query()->create(['thumbnail_id' => 1])->update(['thumbnail_id' => 2]);

        $this->assertSame([], array_filter($queries, static fn (string $sql): bool => str_contains($sql, 'sitemap_media_library_item_usages')));
    }

    public function test_the_usage_index_names_fit_mysql_identifier_limits(): void
    {
        $names = array_column(Schema::getIndexes('sitemap_media_library_item_usages'), 'name');

        $this->assertNotSame([], $names);
        foreach ($names as $name) {
            $this->assertLessThanOrEqual(64, strlen($name), $name);
        }
    }

    #[DefineEnvironment('withLegacyMigrationsDisabled')]
    public function test_the_migration_is_loaded_and_not_published_when_the_legacy_setting_is_disabled(): void
    {
        $this->assertTrue(Schema::hasTable('sitemap_media_library_item_usages'));

        $published = ServiceProvider::pathsToPublish(LaravelSitemapFilamentMediaLibraryServiceProvider::class, 'laravel-sitemap-filament-media-library-migrations');

        $this->assertSame([], $published);
    }

    /** @param  Application  $app */
    protected function withLegacyMigrationsDisabled($app): void
    {
        $app['config']->set('laravel-sitemap.load_migrations', false);
    }
}
