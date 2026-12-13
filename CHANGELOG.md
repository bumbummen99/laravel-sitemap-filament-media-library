# Release Notes

## [Unreleased](https://github.com/bumbummen99/laravel-sitemap-filament-media-library/compare/v0.1.0...1.x)

- Add `RichContentMedia`, moved from `skyraptor/laravel-sitemap`, to read the media library items embedded in `RichEditor` content.
- Add the `ShowsMediaLibraryItems` contract, the `sitemap_media_library_item_usages` index and `sitemap:index-media-library`, so a changed media library item re-renders only the records showing it.
- Fix the `sitemap_media_library_item_usages` migration failing on MySQL because its generated unique index name exceeded 64 characters.

## [v0.1.0](https://github.com/bumbummen99/laravel-sitemap-filament-media-library/compare/...v0.1.0) - 202x-xx-xx

Initial pre-release.
