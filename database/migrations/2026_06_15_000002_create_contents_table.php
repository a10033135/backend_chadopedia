<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->string('slug', 160)->unique();
            $table->string('reading_kana', 100)->nullable();
            $table->string('reading_romaji', 160)->nullable();
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 255)->nullable();
            $table->boolean('is_indexable')->default(true);
            $table->string('canonical_url')->nullable();
            $table->enum('status', ['draft', 'published'])->default('published');
            $table->timestamp('published_at')->nullable();
            $table->boolean('has_image')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
