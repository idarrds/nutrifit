<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = ['nama_lengkap', 'email', 'password_hash', 'syarat_disetujui_pada'];

    protected $hidden = ['password_hash'];

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function namaDepan(): string
    {
        return explode(' ', trim($this->nama_lengkap))[0];
    }
}