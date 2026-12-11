<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The fields are #[Fillable(['title', 'author', 'category', 'description', 'prep_time', 'portions', 'ingredients', 'instructions', 'image', 'video'])]

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('title');
            $table->string('display_image')->nullable();
            $table->text('instructions');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('prep_time')->nullable();
            $table->string('portions')->nullable();
            $table->text('ingredients')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
