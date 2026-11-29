<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->string('normalized_isbn', 13)->nullable()->after('isbn');
        });

        DB::table('books')
            ->orderBy('id')
            ->eachById(function (object $book): void {
                $normalizedIsbn = strtoupper(preg_replace('/[\s-]+/', '', trim((string) $book->isbn)) ?? '');

                DB::table('books')
                    ->where('id', $book->id)
                    ->update(['normalized_isbn' => $normalizedIsbn === '' ? null : $normalizedIsbn]);
            });

        Schema::table('books', function (Blueprint $table): void {
            $table->unique('normalized_isbn');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropUnique(['normalized_isbn']);
            $table->dropColumn('normalized_isbn');
        });
    }
};
