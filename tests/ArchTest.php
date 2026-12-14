<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('it will not use dd(), ddd(), env(), or exit()')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('the package source declares strict types')
    ->expect('SkyRaptor\LaravelSitemapFilamentMediaLibrary')
    ->toUseStrictTypes();

arch('the package uses only public core APIs')
    ->expect('SkyRaptor\LaravelSitemapFilamentMediaLibrary')
    ->not->toUse([
        'SkyRaptor\LaravelSitemap\Services',
        'SkyRaptor\LaravelSitemap\Support',
        'SkyRaptor\LaravelSitemapSpatieMedialibrary\Support',
    ]);
