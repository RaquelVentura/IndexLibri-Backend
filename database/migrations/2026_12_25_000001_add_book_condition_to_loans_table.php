<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('condition_out', 20)->nullable();
            $table->string('condition_out_notes', 500)->nullable();
            $table->string('condition_in', 20)->nullable();
            $table->string('condition_in_notes', 500)->nullable();
            $table->boolean('damaged')->default(false);
        });

        foreach (['condition_out', 'condition_in'] as $column) {
            DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_{$column}_check CHECK ({$column} IN ('como_nuevo', 'bueno', 'desgastado', 'rayado', 'roto'))");
        }

        Schema::table('users', function (Blueprint $table) {
            $table->text('notes')->nullable();
            $table->string('lending_block_reason', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['condition_out', 'condition_out_notes', 'condition_in', 'condition_in_notes', 'damaged']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notes', 'lending_block_reason']);
        });
    }
};
