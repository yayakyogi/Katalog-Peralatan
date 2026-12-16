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
        'is_active' => '1',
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

it('menolak upload gambar dari viewer dengan 403', function () {
    $this->actingAs(User::factory()->viewer()->create())
        ->post(route('equipment.store'), equipmentPayload($this->category, [
            'image' => UploadedFile::fake()->image('a.jpg'),
        ]))->assertForbidden();

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});
