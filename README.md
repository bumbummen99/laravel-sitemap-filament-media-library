<div align="center">
    <h1>Laravel Sitemap Filament Media Library</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/skyraptor/laravel-sitemap-filament-media-library"><img src="https://img.shields.io/packagist/v/skyraptor/laravel-sitemap-filament-media-library.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/skyraptor/laravel-sitemap-filament-media-library"><img src="https://img.shields.io/packagist/php-v/skyraptor/laravel-sitemap-filament-media-library.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/skyraptor/laravel-sitemap-filament-media-library"><img src="https://badge.laravel.cloud/badge/skyraptor/laravel-sitemap-filament-media-library?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/bumbummen99/laravel-sitemap-filament-media-library/actions"><img alt="GitHub Workflow Status (master)" src="https://img.shields.io/github/actions/workflow/status/bumbummen99/laravel-sitemap-filament-media-library/tests.yml?branch=master&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/skyraptor/laravel-sitemap-filament-media-library"><img src="https://img.shields.io/packagist/dt/skyraptor/laravel-sitemap-filament-media-library.svg?style=flat-square" alt="Total Downloads"></a>
</p>

[Filament Media Library Pro](https://filamentphp.com/plugins/ralphjsmit-media-library-manager) integration for [Laravel Sitemap](https://github.com/bumbummen99/laravel-sitemap): re-renders the sitemap URLs of records showing a changed media library item.

## Installation

Filament Media Library Pro is a commercial package. With a license, configure your credentials for `satis.ralphjsmit.com` as described in the plugin's installation guide. While the sitemap packages are unreleased, register their Git repositories in your application and require the development branches explicitly:

```bash
composer config repositories.ralphjsmit composer https://satis.ralphjsmit.com
composer config repositories.laravel-sitemap vcs https://github.com/bumbummen99/laravel-sitemap.git
composer config repositories.laravel-sitemap-filament-media-library vcs https://github.com/bumbummen99/laravel-sitemap-filament-media-library.git
composer require skyraptor/laravel-sitemap:dev-feat/sitemap-change-strategies skyraptor/laravel-sitemap-filament-media-library:dev-master
```

Set up [Laravel Sitemap](https://github.com/bumbummen99/laravel-sitemap#installation) as described in its documentation. The package adds one table, `sitemap_media_library_item_usages`, and follows Laravel Sitemap's `load_migrations` option: its migration runs with `php artisan migrate`, or is published with the `laravel-sitemap-filament-media-library-migrations` tag when `load_migrations` is `false`.

## Usage

### Filament Media Library

Media tracking requires `spatie/laravel-medialibrary`. With Filament Media Library's default `MediaLibraryItemDriver`, every file is a `MediaLibraryItem` that owns its Spatie media. Set it as Laravel Sitemap's media owner and implement `ShowsMediaLibraryItems` on the records showing items: a `MediaPicker` with a `BelongsTo` relationship stores the item key in a column, and `RichContentMedia::itemKeys()` reads the items embedded in `RichEditor` content (HTML or JSON) with the library's file plugin:

```php
// config/laravel-sitemap.php
'media_owner' => \RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem::class,
```

```php
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts\ShowsMediaLibraryItems;
use SkyRaptor\LaravelSitemapFilamentMediaLibrary\RichContentMedia;

class Post extends Model implements ShowsMediaLibraryItems
{
    public function sitemapMediaLibraryItems(): iterable
    {
        return [$this->thumbnail_id, ...RichContentMedia::itemKeys($this->content)];
    }
}
```

The package keeps an index of the items each record shows in sync when such a record is created, changed, restored or deleted. Uploads, replacements, image edits, renames and deletions in the library then re-render only the posts showing the item, with one indexed lookup per batch of changed items. Use your own model class if you extend `MediaLibraryItem`. While no configured media owner is a `MediaLibraryItem`, the package registers no model listeners and runs no queries.

Index writes participate in an active database transaction, but plain Eloquent saves are not transactional by default; wrap writes in `DB::transaction()` when the record and index must be atomic. After adopting `ShowsMediaLibraryItems` on existing data, or after writing records without Eloquent events, index them once:

```bash
php artisan sitemap:index-media-library            # models tracked by the configured entries
php artisan sitemap:index-media-library "App\Models\Post"
```

The index sees only what `sitemapMediaLibraryItems()` returns. Galleries picked with a `BelongsToMany` relationship are stored in a pivot table, which fires no model events; after `attach`, `detach` or `sync`, call `app(MediaLibraryItemUsages::class)->refresh($post)` (`SkyRaptor\LaravelSitemapFilamentMediaLibrary\MediaLibraryItemUsages`) to refresh the index and re-render the post.

With the library's Spatie driver, files are Spatie media of the edited record and are tracked by Laravel Sitemap as owner media without this package, except file replacement: it saves the media quietly, so it is only detected when the file has conversions.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Laravel Sitemap Filament Media Library! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Patrick Henninger](https://github.com/skyraptor)
- [All Contributors](../../contributors)

## License

Laravel Sitemap Filament Media Library is licensed under [AGPL-3.0-only](LICENSE.md) with a
[Library Integration Exception](COPYING.EXCEPTION). The exception permits
independently written applications to use the package under their own license,
including proprietary terms; the package and its covered modifications remain
subject to the AGPL.

Skills retain their existing MIT license notices.
