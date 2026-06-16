<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->enum('kind', ['pillar', 'lesson'])->default('pillar');
            $table->enum('visibility', ['public', 'subscriber'])->default('public');
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 255)->nullable();
            $table->boolean('is_indexable')->default(true);
            $table->string('canonical_url')->nullable();
            $table->unsignedInteger('reading_time')->nullable();
            $table->string('author', 100)->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
