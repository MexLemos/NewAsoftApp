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
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'link')) {
                $table->string('link', 500)->nullable()->after('icon');
            }
            if (!Schema::hasColumn('services', 'price')) {
                $table->decimal('price', 10, 2)->nullable()->after('link');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('services', 'link')) {
                $cols[] = 'link';
            }
            if (Schema::hasColumn('services', 'price')) {
                $cols[] = 'price';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
