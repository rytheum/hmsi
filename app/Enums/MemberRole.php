<?php

namespace App\Enums;

enum MemberRole: string
{
    case Ketua = 'ketua';
    case Wakil = 'wakil';
    case Sekretaris = 'sekretaris';
    case Bendahara = 'bendahara';
    case Koordinator = 'koordinator';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::Ketua => 'Ketua HMSI',
            self::Wakil => 'Wakil Ketua',
            self::Sekretaris => 'Sekretaris',
            self::Bendahara => 'Bendahara',
            self::Koordinator => 'Koordinator Divisi',
            self::Anggota => 'Anggota',
        };
    }

    public function isExecutive(): bool
    {
        return in_array($this, [self::Ketua, self::Wakil, self::Sekretaris, self::Bendahara], true);
    }

    public function isTopLeadership(): bool
    {
        return in_array($this, [self::Ketua, self::Wakil], true);
    }
}
