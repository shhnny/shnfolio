<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->text('description');
            $table->string('category');
            $table->string('year', 20)->nullable();
            $table->string('role')->nullable();
            $table->json('tools')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('project_url', 2048)->nullable();

            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('display_order')->default(0);

            $table->timestamps();

            $table->index(['is_published', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
