<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Karyawan => 'Karyawan',
        };
    }

    /** Nama route halaman pertama setelah login. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::SuperAdmin => 'admin.dashboard',
            self::Karyawan => 'sales.home',
        };
    }
}
