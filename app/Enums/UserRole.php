<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Bidang = 'bidang';
    case Pimpinan = 'pimpinan';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin (Renbang)',
            self::Bidang => 'Bidang',
            self::Pimpinan => 'Pimpinan',
        };
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::SuperAdmin => '/super-admin/dashboard',
            self::Admin => '/admin/dashboard',
            self::Bidang => '/bidang/dashboard',
            self::Pimpinan => '/pimpinan/dashboard',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
