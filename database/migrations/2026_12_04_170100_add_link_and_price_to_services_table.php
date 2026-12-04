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
        if (!Schema::hasColumn('services', 'link')) {
            Schema::table('services', function (Blueprint $table) {
                $table->string('link', 500)->nullable();
            });
        }

        if (!Schema::hasColumn('services', 'price')) {
            Schema::table('services', function (Blueprint $table) {
                $table->decimal('price', 10, 2)->nullable();
            });
        }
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
