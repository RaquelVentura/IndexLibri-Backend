<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('loan_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->string('status', 20)->default('solicitado');
            $table->timestamps();

            $table->index('status');
        });

        DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_status_check CHECK (status IN ('solicitado', 'prestado', 'devuelto', 'atrasado', 'cancelado'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
