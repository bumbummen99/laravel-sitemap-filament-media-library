<?php

declare(strict_types=1);

namespace SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests;

use Filament\FilamentServiceProvider;
use Filament\Panel;
use Filament\PanelRegistry;
use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RalphJSmit\Filament\MediaLibrary\FilamentMediaLibrary;
use RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem;
use SkyRaptor\LaravelSitemap\Providers\LaravelSitemapServiceProvider;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Providers\LaravelSitemapFilamentMediaLibraryServiceProvider;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Tests\Fixtures\ArticlesEntry;
use SkyRaptor\LaravelSitemapSpatieMedialibrary\LaravelSitemapSpatieMedialibraryServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Sitemap\SitemapServiceProvider;

/** Filament Media Library Pro on Spatie Media Library, with an articles table showing its items. */
abstract class TestCase extends Orchestra
{
    use DatabaseMigrations;

    /** Holds every file a test writes, removed after the test. */
    private string $storagePath;

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            FilamentServiceProvider::class,
            MediaLibraryServiceProvider::class,
            SitemapServiceProvider::class,
            LaravelSitemapServiceProvider::class,
            LaravelSitemapSpatieMedialibraryServiceProvider::class,
            LaravelSitemapFilamentMediaLibraryServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $this->storagePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'laravel-sitemap-fml-'.bin2hex(random_bytes(8));

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('filesystems.disks.media', ['driver' => 'local', 'root' => $this->storagePath.'/media']);
        $app['config']->set('filesystems.disks.sitemap-test', ['driver' => 'local', 'root' => $this->storagePath.'/disk']);
        $app['config']->set('media-library.disk_name', 'media');
        $app['config']->set('laravel-sitemap.cache_store', 'array');
        $app['config']->set('laravel-sitemap.disk', 'sitemap-test');
        $app['config']->set('laravel-sitemap.entries', [ArticlesEntry::class]);
        $app['config']->set('laravel-sitemap.generation', 'queue');
        $app['config']->set('laravel-sitemap.local_copy_path', $this->storagePath.'/local');
        $app['config']->set('laravel-sitemap-spatie-medialibrary.media_owner', MediaLibraryItem::class);

        // The MediaLibraryItem model reads its driver from the plugin of the current panel.
        $app->resolving(PanelRegistry::class, function (PanelRegistry $panels): void {
            $panels->register(Panel::make()->id('admin')->default()->plugin(FilamentMediaLibrary::make()));
        });
    }

    protected function setUp(): void
    {
        parent::setUp();

        $vendor = __DIR__.'/../vendor';
        (require "{$vendor}/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub")->up();

        foreach (['create_filament_media_library_table', 'create_filament_media_library_folders_table'] as $migration) {
            (require "{$vendor}/ralphjsmit/laravel-filament-media-library/database/migrations/{$migration}.php.stub")->up();
        }

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thumbnail_id')->nullable();
            $table->json('content')->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('article_media_library_item', function (Blueprint $table): void {
            $table->foreignId('article_id');
            $table->foreignId('media_library_item_id');
            $table->primary(['article_id', 'media_library_item_id']);
        });
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            (new Filesystem)->deleteDirectory($this->storagePath);
        }
    }
}
