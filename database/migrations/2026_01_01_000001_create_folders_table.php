<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('folders')->cascadeOnDelete();
            $table->string('name', 255);
            $table->boolean('is_starred')->default(false);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['user_id', 'parent_id', 'deleted_at']);
            $table->index(['user_id', 'is_starred', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folders');
    }
};
