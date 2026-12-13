---
name: laravel-sitemap-filament-media-library-development
description: >
  Track Filament Media Library Pro items for skyraptor/laravel-sitemap in Laravel applications.
license: MIT
metadata:
  author: Patrick Henninger
---

# Laravel Sitemap Filament Media Library

Use this skill when a Laravel application uses `skyraptor/laravel-sitemap` with Filament Media Library Pro.

## Primary Goal

- keep sitemap URLs current when a media library item shown by a record changes

## Workflow

### 1. Inspect the Laravel app context

- confirm `skyraptor/laravel-sitemap` is installed and its entries track the affected models
- install `skyraptor/laravel-sitemap-filament-media-library:0.1.0-beta.1` following the README; this beta requires the core `dev-feat/sitemap-change-strategies` branch
- confirm Filament Media Library uses its default `MediaLibraryItemDriver`
- find models showing media library items through `MediaPicker` columns or `RichEditor` content

### 2. Track media library items

- requires `spatie/laravel-medialibrary`
- set `'media_owner' => RalphJSmit\Filament\MediaLibrary\Models\MediaLibraryItem::class` in `config/laravel-sitemap.php`, or your subclass of it
- run `php artisan migrate` (or publish the `laravel-sitemap-filament-media-library-migrations` tag when `laravel-sitemap.load_migrations` is `false`)
- implement `SkyRaptor\LaravelSitemapFilamentMediaLibrary\Contracts\ShowsMediaLibraryItems` on the record model and return `[$this->thumbnail_id, ...SkyRaptor\LaravelSitemapFilamentMediaLibrary\RichContentMedia::itemKeys($this->content)]` from `sitemapMediaLibraryItems()`
- run `php artisan sitemap:index-media-library` once after adopting the contract on existing data
- wrap writes in `DB::transaction()` when the record and the index must be atomic

## Rules, References, and Templates

Read before executing:

- no additional resource files for this skill

## Examples

- a `Post` with a `thumbnail_id` picked by `MediaPicker` and `RichEditor` `content` reports both through `sitemapMediaLibraryItems()`; replacing an item's file re-renders only the posts showing it

## Anti-patterns

- do not parse `RichEditor` HTML or JSON yourself; `RichContentMedia::itemKeys()` decrypts picked file keys and ignores folders
- do not rely on model events for `BelongsToMany` galleries; call `app(SkyRaptor\LaravelSitemapFilamentMediaLibrary\MediaLibraryItemUsages::class)->refresh($record)` after `attach`, `detach` or `sync`
- for Filament table reordering, use `SkyRaptor\LaravelSitemap\Concerns\TracksFilamentReordering` from `skyraptor/laravel-sitemap`, not this package
