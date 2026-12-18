<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('folders')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('stored_name', 255);
            $table->string('path', 1024);
            $table->string('thumbnail_path', 1024)->nullable();
            $table->string('mime_type', 127);
            $table->string('media_type', 24)->index();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->boolean('is_starred')->default(false);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['user_id', 'folder_id', 'deleted_at']);
            $table->index(['user_id', 'is_starred', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
