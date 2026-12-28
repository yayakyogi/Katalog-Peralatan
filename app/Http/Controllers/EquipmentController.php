<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Http\Requests\EquipmentRequest;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class EquipmentController extends Controller implements HasMiddleware
{
    /**
     * Otorisasi di backend lewat EquipmentPolicy. Dijalankan sebelum Form Request,
     * sehingga viewer langsung mendapat 403 tanpa melewati validasi.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.Equipment::class, only: ['index']),
            new Middleware('can:create,'.Equipment::class, only: ['create', 'store']),
            new Middleware('can:update,equipment', only: ['edit', 'update']),
            new Middleware('can:delete,equipment', only: ['destroy']),
        ];
    }

    /**
     * Hanya kerangka halaman; data diambil JavaScript dari GET /api/equipment.
     */
    public function index(): View
    {
        return view('equipment.index');
    }

    public function create(): View
    {
        return view('equipment.create', [
            'equipment' => new Equipment,
            'categories' => $this->categoryOptions(),
            'locations' => $this->locationOptions(),
            'departments' => $this->departmentOptions(),
            'responsibleUsersByDepartment' => $this->responsibleUsersByDepartment(),
            'statuses' => EquipmentStatus::cases(),
        ]);
    }

    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        $data = $request->equipmentData();

        if ($request->hasFile('image')) {
            $data['image_disk'] = $this->imageDisk();
            $data['image_path'] = $this->storeImage($request->file('image'));

            if (! $data['image_path']) {
                return back()->withInput()->with('error', 'Gambar gagal disimpan. Silakan coba lagi.');
            }
        }

        try {
            $equipment = Equipment::create($data);
        } catch (UniqueConstraintViolationException) {
            Equipment::deleteImage($data['image_path'] ?? null, $data['image_disk'] ?? null);

            return $this->duplicateCodeResponse();
        } catch (QueryException $e) {
            Equipment::deleteImage($data['image_path'] ?? null, $data['image_disk'] ?? null);
            Log::error('Gagal menambah peralatan', ['exception' => $e]);

            return back()->withInput()->with('error', 'Peralatan gagal ditambahkan. Silakan coba lagi.');
        }

        return to_route('equipment.index')
            ->with('success', "Peralatan \"{$equipment->name}\" berhasil ditambahkan.");
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipment.edit', [
            'equipment' => $equipment,
            'categories' => $this->categoryOptions(),
            'locations' => $this->locationOptions($equipment),
            'departments' => $this->departmentOptions($equipment),
            'responsibleUsersByDepartment' => $this->responsibleUsersByDepartment($equipment),
            'statuses' => EquipmentStatus::cases(),
        ]);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $data = $request->equipmentData();
        $oldImage = $equipment->image_path;
        $oldImageDisk = $equipment->image_disk;

        if ($request->hasFile('image')) {
            $data['image_disk'] = $this->imageDisk();
            $data['image_path'] = $this->storeImage($request->file('image'));

            if (! $data['image_path']) {
                return back()->withInput()->with('error', 'Gambar gagal disimpan. Silakan coba lagi.');
            }
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
            $data['image_disk'] = null;
        }

        $imageChanged = array_key_exists('image_path', $data)
            && ($data['image_path'] !== $oldImage || $data['image_disk'] !== $oldImageDisk);

        try {
            $equipment->update($data);
        } catch (UniqueConstraintViolationException) {
            if ($imageChanged) {
                Equipment::deleteImage($data['image_path'], $data['image_disk']);
            }

            return $this->duplicateCodeResponse();
        } catch (QueryException $e) {
            // Buang file baru yang sudah terunggah; file lama tetap dipakai.
            if ($imageChanged) {
                Equipment::deleteImage($data['image_path'], $data['image_disk']);
            }
            Log::error('Gagal mengubah peralatan', ['id' => $equipment->id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Perubahan gagal disimpan. Silakan coba lagi.');
        }

        // File lama baru dihapus setelah data berhasil disimpan.
        if ($imageChanged) {
            Equipment::deleteImage($oldImage, $oldImageDisk);
        }

        return to_route('equipment.index')
            ->with('success', "Peralatan \"{$equipment->name}\" berhasil diperbarui.");
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        try {
            $equipment->delete();
        } catch (QueryException $e) {
            Log::error('Gagal menghapus peralatan', ['id' => $equipment->id, 'exception' => $e]);

            return to_route('equipment.index')
                ->with('error', "Peralatan \"{$equipment->name}\" gagal dihapus. Silakan coba lagi.");
        }

        Equipment::deleteImage($equipment->image_path, $equipment->image_disk);

        return to_route('equipment.index')
            ->with('success', "Peralatan \"{$equipment->name}\" berhasil dihapus.");
    }

    /**
     * Code bentrok yang lolos validasi (dua request menyimpan code yang sama
     * bersamaan) tetap ditolak oleh constraint UNIQUE di database. Tampilkan
     * sebagai error di field code, sama seperti hasil validasi biasa.
     */
    private function duplicateCodeResponse(): RedirectResponse
    {
        return back()->withInput()->withErrors(['code' => EquipmentRequest::DUPLICATE_CODE_MESSAGE]);
    }

    private function imageDisk(): string
    {
        return (string) config('filesystems.equipment_images_disk', 'public');
    }

    private function storeImage(UploadedFile $file): ?string
    {
        return $file->store('equipment', $this->imageDisk()) ?: null;
    }

    /**
     * @return Collection<int, string>
     */
    private function categoryOptions(): Collection
    {
        return Category::orderBy('name')->pluck('name', 'id');
    }

    /**
     * @return Collection<int, Location>
     */
    private function locationOptions(?Equipment $equipment = null): Collection
    {
        $query = Location::query()->where('is_active', true);

        if ($equipment?->location_id !== null) {
            $query->orWhereKey($equipment->location_id);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Department>
     */
    private function departmentOptions(?Equipment $equipment = null): Collection
    {
        $query = Department::query()->where('is_active', true);

        if ($equipment?->department_id !== null) {
            $query->orWhereKey($equipment->department_id);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * @return array<int|string, list<array{id: int, name: string, email: string}>>
     */
    private function responsibleUsersByDepartment(?Equipment $equipment = null): array
    {
        return User::query()
            ->whereNotNull('department_id')
            ->where(function (Builder $query) use ($equipment): void {
                $query->whereHas('department', fn (Builder $query) => $query->where('is_active', true));

                if ($equipment?->responsible_user_id !== null) {
                    $query->orWhereKey($equipment->responsible_user_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'department_id'])
            ->groupBy('department_id')
            ->map(fn (Collection $users): array => $users
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])
                ->values()
                ->all())
            ->all();
    }
}
