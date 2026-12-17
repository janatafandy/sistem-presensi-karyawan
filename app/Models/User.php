<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'age',
        'division',
        'profile_photo_path',
        'email',
        'password',
        'role',
    ];

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || strtolower(trim((string) $this->email)) === 'admin@equityworld.com';
    }

    protected $hidden = [
        'password',
        'face_template',
        'profile_photo_path',
    ];

    protected $casts = [
        'age' => 'integer',
        'email_verified_at' => 'datetime',
        'face_enrolled_at' => 'datetime',
        'face_template' => 'encrypted:array',
        'password' => 'hashed',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}
