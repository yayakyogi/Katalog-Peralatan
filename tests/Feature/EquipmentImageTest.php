<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->category = Category::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
});

function equipmentPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'code' => 'IMG-001',
        'name' => 'Monitor',
        'category_id' => $category->id,
        'status' => 'available',
    ], $overrides);
}

it('menyimpan gambar saat tambah peralatan', function () {
    $this->post(route('equipment.store'), equipmentPayload($this->category, [
        'image' => UploadedFile::fake()->image('monitor.jpg', 640, 480),
    ]))->assertRedirect(route('equipment.index'))->assertSessionHas('success');

    $equipment = Equipment::firstWhere('code', 'IMG-001');

    expect($equipment->image_path)->toStartWith('equipment/');
    Storage::disk('public')->assertExists($equipment->image_path);
});

it('boleh menambah peralatan tanpa gambar', function () {
    $this->post(route('equipment.store'), equipmentPayload($this->category))
        ->assertSessionHasNoErrors();

    expect(Equipment::firstWhere('code', 'IMG-001')->image_path)->toBeNull();
});

it('menolak file yang bukan gambar', function () {
    $this->post(route('equipment.store'), equipmentPayload($this->category, [
        'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasErrors(['image' => 'File harus berupa gambar.']);

    $this->assertDatabaseMissing('equipment', ['code' => 'IMG-001']);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('menolak gambar lebih dari 2 MB', function () {
    $this->post(route('equipment.store'), equipmentPayload($this->category, [
        'image' => UploadedFile::fake()->image('besar.jpg')->size(2049),
    ]))->assertSessionHasErrors(['image' => 'Ukuran gambar maksimal 2 MB.']);
});

it('mengganti gambar lama dan menghapus file lamanya saat ubah', function () {
    $old = UploadedFile::fake()->image('lama.jpg')->store('equipment', 'public');
    $equipment = Equipment::factory()->for($this->category)->create(['image_path' => $old]);

    $this->put(route('equipment.update', $equipment), equipmentPayload($this->category, [
        'code' => $equipment->code,
        'image' => UploadedFile::fake()->image('baru.png'),
    ]))->assertSessionHasNoErrors();

    $new = $equipment->fresh()->image_path;

    expect($new)->not->toBe($old);
    Storage::disk('public')->assertExists($new);
    Storage::disk('public')->assertMissing($old);
});

it('mempertahankan gambar jika tidak mengunggah gambar baru saat ubah', function () {
    $old = UploadedFile::fake()->image('lama.jpg')->store('equipment', 'public');
    $equipment = Equipment::factory()->for($this->category)->create(['image_path' => $old]);

    $this->put(route('equipment.update', $equipment), equipmentPayload($this->category, [
        'code' => $equipment->code,
        'name' => 'Nama Baru',
    ]))->assertSessionHasNoErrors();

    expect($equipment->fresh()->image_path)->toBe($old);
    Storage::disk('public')->assertExists($old);
});

it('menghapus gambar saat opsi hapus gambar dicentang', function () {
    $old = UploadedFile::fake()->image('lama.jpg')->store('equipment', 'public');
    $equipment = Equipment::factory()->for($this->category)->create(['image_path' => $old]);

    $this->put(route('equipment.update', $equipment), equipmentPayload($this->category, [
        'code' => $equipment->code,
        'remove_image' => '1',
    ]))->assertSessionHasNoErrors();

    expect($equipment->fresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($old);
});

it('menghapus file gambar saat peralatan dihapus', function () {
    $path = UploadedFile::fake()->image('lama.jpg')->store('equipment', 'public');
    $equipment = Equipment::factory()->for($this->category)->create(['image_path' => $path]);

    $this->delete(route('equipment.destroy', $equipment))->assertSessionHas('success');

    $this->assertModelMissing($equipment);
    Storage::disk('public')->assertMissing($path);
});

it('mengembalikan image_url di API (null jika tanpa gambar)', function () {
    $path = UploadedFile::fake()->image('a.jpg')->store('equipment', 'public');
    $withImage = Equipment::factory()->for($this->category)->create(['image_path' => $path]);
    $withoutImage = Equipment::factory()->for($this->category)->create();

    $this->getJson('/api/equipment')
        ->assertOk()
        ->assertJsonFragment(['id' => $withImage->id, 'image_url' => asset('storage/'.$path)])
        ->assertJsonFragment(['id' => $withoutImage->id, 'image_url' => null]);
});

it('menyimpan gambar baru ke disk R2 dan menggunakan URL publiknya', function () {
    config([
        'filesystems.equipment_images_disk' => 'r2',
    ]);
    Storage::fake('r2', ['url' => 'https://images.example.com']);

    $this->post(route('equipment.store'), equipmentPayload($this->category, [
        'image' => UploadedFile::fake()->image('monitor.jpg'),
    ]))->assertRedirect(route('equipment.index'));

    $equipment = Equipment::firstWhere('code', 'IMG-001');

    expect($equipment->image_disk)->toBe('r2')
        ->and($equipment->image_url)->toBe('https://images.example.com/'.$equipment->image_path);
    Storage::disk('r2')->assertExists($equipment->image_path);
});

it('keeps legacy images on the public disk when R2 is selected', function () {
    $path = UploadedFile::fake()->image('lama.jpg')->store('equipment', 'public');
    $equipment = Equipment::factory()->for($this->category)->create(['image_path' => $path]);
    config(['filesystems.equipment_images_disk' => 'r2']);
    Storage::fake('r2');

    expect($equipment->image_url)->toBe(asset('storage/'.$path));

    $this->put(route('equipment.update', $equipment), equipmentPayload($this->category, [
        'code' => $equipment->code,
        'image' => UploadedFile::fake()->image('baru.jpg'),
    ]))->assertSessionHasNoErrors();

    $updated = $equipment->fresh();

    expect($updated->image_disk)->toBe('r2');
    Storage::disk('public')->assertMissing($path);
    Storage::disk('r2')->assertExists($updated->image_path);

    $this->put(route('equipment.update', $equipment), equipmentPayload($this->category, [
        'code' => $equipment->code,
        'remove_image' => '1',
    ]))->assertSessionHasNoErrors();

    expect($equipment->fresh()->image_path)->toBeNull();
    Storage::disk('r2')->assertMissing($updated->image_path);
});

it('menolak upload gambar dari viewer dengan 403', function () {
    $this->actingAs(User::factory()->viewer()->create())
        ->post(route('equipment.store'), equipmentPayload($this->category, [
            'image' => UploadedFile::fake()->image('a.jpg'),
        ]))->assertForbidden();

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});
