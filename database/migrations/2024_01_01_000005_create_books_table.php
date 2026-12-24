<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('author', 150);
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('publisher', 150)->nullable();
            $table->smallInteger('published_year')->nullable();
            $table->integer('total_copies')->default(1);
            $table->integer('available_copies')->default(1);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE books ADD CONSTRAINT copies_check CHECK (available_copies >= 0 AND available_copies <= total_copies)');
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
