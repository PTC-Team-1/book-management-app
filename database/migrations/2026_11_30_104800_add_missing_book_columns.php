<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (! Schema::hasColumn('books', 'normalized_isbn')) {
                $table->string('normalized_isbn', 13)->nullable()->unique()->after('isbn');
            }

            if (! Schema::hasColumn('books', 'status')) {
                $table->string('status', 20)->default('available')->after('cover_image_path');
            }
        });

        DB::table('books')
            ->whereNotNull('isbn')
            ->orderBy('id')
            ->select(['id', 'isbn', 'normalized_isbn'])
            ->get()
            ->each(function (object $book): void {
                $normalized = strtoupper(preg_replace('/[\s-]+/', '', trim((string) $book->isbn)) ?? '');

                if ($normalized !== '' && $book->normalized_isbn !== $normalized) {
                    DB::table('books')
                        ->where('id', $book->id)
                        ->update(['normalized_isbn' => $normalized]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (Schema::hasColumn('books', 'normalized_isbn')) {
                $table->dropUnique(['normalized_isbn']);
                $table->dropColumn('normalized_isbn');
            }

            if (Schema::hasColumn('books', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
