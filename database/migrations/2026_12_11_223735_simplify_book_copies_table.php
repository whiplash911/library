<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies have no barcode or shelf mark, and their status is free, circulating
 * (on loan) or lost (ADR 17).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The old "circulating" meant "in the lending collection"; those copies are on the shelf.
        DB::table('book_copies')->whereIn('status', ['circulating', 'in-repair'])->update(['status' => 'free']);
        DB::table('book_copies')->where('status', 'withdrawn')->update(['status' => 'lost']);

        Schema::table('book_copies', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropColumn(['barcode', 'shelf_mark']);
            $table->string('status', 20)->default('free')->change();
        });
    }

    /**
     * Reverse the migrations. Barcodes are rebuilt from the copy ids; shelf
     * marks and the old repair and withdrawn statuses can't be restored.
     */
    public function down(): void
    {
        Schema::table('book_copies', function (Blueprint $table) {
            $table->string('barcode', 20)->nullable()->after('book_id');
            $table->string('shelf_mark', 32)->nullable()->after('barcode');
            $table->string('status', 20)->default('circulating')->change();
        });

        DB::table('book_copies')->orderBy('id')->each(function (object $copy): void {
            DB::table('book_copies')->where('id', $copy->id)->update(['barcode' => sprintf('TL%010d', $copy->id)]);
        });
        DB::table('book_copies')->whereIn('status', ['free', 'circulating'])->update(['status' => 'circulating']);

        Schema::table('book_copies', function (Blueprint $table) {
            $table->unique('barcode');
        });
    }
};
