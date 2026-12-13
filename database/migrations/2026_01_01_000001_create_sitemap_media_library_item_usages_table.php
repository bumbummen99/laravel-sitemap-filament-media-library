<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which records show which media library items, so a changed item re-renders only those records.
        Schema::create('sitemap_media_library_item_usages', function (Blueprint $table): void {
            $table->id();
            $table->string('model', 191);
            $table->string('model_key', 191);
            $table->string('item_key', 191);
            // Named explicitly because the generated names exceed MySQL's 64-character identifier limit.
            $table->unique(['model', 'model_key', 'item_key'], 'sitemap_mli_usages_record_item_unique');
            $table->index('item_key', 'sitemap_mli_usages_item_key_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_media_library_item_usages');
    }
};
