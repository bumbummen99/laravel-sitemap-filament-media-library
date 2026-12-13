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
            $table->unique(['model', 'model_key', 'item_key']);
            $table->index('item_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_media_library_item_usages');
    }
};
