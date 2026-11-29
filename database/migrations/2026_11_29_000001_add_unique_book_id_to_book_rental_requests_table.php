<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_rental_requests', function (Blueprint $table): void {
            $table->index(['book_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('book_rental_requests', function (Blueprint $table): void {
            $table->dropIndex(['book_id', 'status']);
        });
    }
};
