<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'registration_status',
        'phone',
        'photo',
        'require_password_change',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'enrollments');
    }

    public function turmas()
    {
        return $this->belongsToMany(Turma::class, 'turma_user')->withTimestamps();
    }

    public function tuitions()
    {
        return $this->hasMany(Tuition::class);
    }

    /**
     * Garante que registration_status existe e email é nullable mesmo que php artisan migrate ainda não tenha corrido.
     */
    public static function ensureRegistrationColumnsExist(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('users')) {
                return;
            }

            if (!Schema::hasColumn('users', 'registration_status')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('registration_status', 20)->default('approved');
                });
            }

            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'])) {
                $col = DB::selectOne("SHOW COLUMNS FROM `users` LIKE 'email'");
                if ($col && strtoupper((string) ($col->Null ?? '')) === 'NO') {
                    DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(255) NULL');
                }
            }
        } catch (\Throwable $e) {
            // Ignora silenciosamente se já estiver atualizado ou sem permissão ALTER
        }
    }
}
