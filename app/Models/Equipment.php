<?php

namespace App\Models;

use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Table('equipment')]
#[Fillable(['code', 'name', 'image_path', 'image_disk', 'category_id', 'is_active'])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * URL publik gambar, atau null jika peralatan belum punya gambar.
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(
            function (): ?string {
                if (! $this->image_path) {
                    return null;
                }

                $disk = $this->image_disk ?: 'public';

                return $disk === 'public'
                    ? asset('storage/'.$this->image_path)
                    : Storage::disk($disk)->url($this->image_path);
            },
        );
    }

    /**
     * Hapus file gambar dari disk-nya (atau disk "public" untuk data lama).
     */
    public static function deleteImage(?string $path, ?string $disk = null): void
    {
        if ($path) {
            Storage::disk($disk ?: 'public')->delete($path);
        }
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
