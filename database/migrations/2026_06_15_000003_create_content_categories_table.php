<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_categories', function (Blueprint $table) {
            $table->string('content_id', 20);
            $table->string('category_id', 20);

            $table->primary(['content_id', 'category_id']);
            $table->index('category_id');

            $table->foreign('content_id')
                ->references('id')->on('contents')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('category_id')
                ->references('id')->on('categories')
                ->onUpdate('cascade')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_categories');
    }
};
