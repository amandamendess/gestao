<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'usu_name',
        'usu_email',
        'usu_password',
        'usu_cpf',
        'usu_status',
        'usu_date_created',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'usu_password',
        'remember_token',
    ];

    protected $table = 'users';

    protected $primaryKey = 'usu_cod';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'usu_password' => 'hashed',
            'usu_status' => 'integer',
            'usu_date_created' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->usu_password;
    }

    public function getAuthPasswordName(): string
    {
        return 'usu_password';
    }
}
