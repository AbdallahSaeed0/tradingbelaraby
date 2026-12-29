<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // When the discount stops (UTC). Null = the discount stays until an admin removes it.
            // DATETIME, not TIMESTAMP, so MySQL never shifts or auto-updates it.
            $table->dateTime('discount_ends_at')->nullable()->index()->after('original_price');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['discount_ends_at']);
            $table->dropColumn('discount_ends_at');
        });
    }
};
