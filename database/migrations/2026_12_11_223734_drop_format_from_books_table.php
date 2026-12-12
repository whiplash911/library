<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every book is a physical book, so a catalogue record has no format (ADR 17).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['format']);
            $table->dropColumn('format');
        });
    }

    /**
     * Reverse the migrations. Every book comes back as a print book.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('format', 20)->default('print')->index()->after('language');
        });
    }
};
