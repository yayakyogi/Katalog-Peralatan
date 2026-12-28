<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Broken = 'broken';
    case Lost = 'lost';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Borrowed => 'Dipinjam',
            self::Maintenance => 'Dalam perawatan',
            self::Broken => 'Rusak',
            self::Lost => 'Hilang',
            self::Inactive => 'Nonaktif',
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
