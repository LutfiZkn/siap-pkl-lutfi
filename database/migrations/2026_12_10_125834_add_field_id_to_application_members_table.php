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
        Schema::table('application_members', function (Blueprint $table) {
            $table->foreignId('field_id')
                ->nullable()
                ->after('application_id')
                ->constrained('fields')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('application_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('field_id');
        });
    }
};
