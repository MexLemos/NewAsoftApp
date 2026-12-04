<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Service extends Model
{
    use HasFactory;
    protected $guarded = [];

    /**
     * Garante que as colunas link e price existem em ambientes onde php artisan migrate não foi corrido manualmente.
     */
    public static function ensureColumnsExist(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('services')) {
                return;
            }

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
        } catch (\Throwable $e) {
            // Ignora silenciosamente se já existir ou se o utilizador DB não tiver permissão ALTER
        }
    }
}
