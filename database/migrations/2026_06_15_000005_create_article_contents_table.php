<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_contents', function (Blueprint $table) {
            $table->foreignId('article_id')
                ->constrained('articles')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->string('content_id', 20);
            $table->unsignedInteger('sort_order')->default(0);

            $table->primary(['article_id', 'content_id']);

            $table->foreign('content_id')
                ->references('id')->on('contents')
                ->onUpdate('cascade')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_contents');
    }
};
