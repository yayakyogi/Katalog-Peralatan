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
#[Fillable(['code', 'name', 'image_path', 'category_id', 'is_active'])]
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
        // asset() mengikuti host & port request saat ini, jadi URL tetap benar
        // walaupun aplikasi tidak dibuka di APP_URL (mis. port 8001).
        return Attribute::get(
            fn (): ?string => $this->image_path
                ? asset('storage/'.$this->image_path)
                : null,
        );
    }

    /**
     * Hapus file gambar dari disk "public" (jika ada).
     */
    public static function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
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
