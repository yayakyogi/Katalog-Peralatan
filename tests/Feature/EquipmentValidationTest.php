<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->category = Category::factory()->create();
    $this->actingAs(User::factory()->admin()->create());
});

it('menolak code duplikat saat tambah', function () {
    Equipment::factory()->for($this->category)->create(['code' => 'DUP-001']);

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'DUP-001',
            'name' => 'Barang Lain',
            'category_id' => $this->category->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors(['code' => 'Kode sudah dipakai peralatan lain.'])
        ->assertSessionHasInput('name', 'Barang Lain');

    expect(Equipment::where('code', 'DUP-001')->count())->toBe(1);
});

it('menolak code yang sudah dipakai peralatan lain saat ubah', function () {
    Equipment::factory()->for($this->category)->create(['code' => 'TAKEN']);
    $equipment = Equipment::factory()->for($this->category)->create(['code' => 'MINE']);

    $this->put(route('equipment.update', $equipment), [
        'code' => 'TAKEN',
        'name' => $equipment->name,
        'category_id' => $this->category->id,
        'status' => 'available',
    ])->assertSessionHasErrors('code');

    expect($equipment->fresh()->code)->toBe('MINE');
});

it('tetap berhasil update tanpa mengubah code', function () {
    $equipment = Equipment::factory()->for($this->category)->create([
        'code' => 'SAME-001',
        'name' => 'Nama Lama',
    ]);

    $this->put(route('equipment.update', $equipment), [
        'code' => 'SAME-001',
        'name' => 'Nama Baru',
        'category_id' => $this->category->id,
        'status' => 'available',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('equipment.index'))
        ->assertSessionHas('success');

    expect($equipment->fresh())
        ->code->toBe('SAME-001')
        ->name->toBe('Nama Baru');
});

it('mewajibkan code, nama, dan kategori dengan pesan berbahasa Indonesia', function () {
    $this->post(route('equipment.store'), [])
        ->assertSessionHasErrors([
            'code' => 'Kode wajib diisi.',
            'name' => 'Nama peralatan wajib diisi.',
            'category_id' => 'Kategori wajib dipilih.',
            'status' => 'Status peralatan wajib dipilih.',
        ]);
});

it('menolak kategori yang tidak ada', function () {
    $this->post(route('equipment.store'), [
        'code' => 'EQ-X',
        'name' => 'Barang',
        'category_id' => 999999,
        'status' => 'available',
    ])->assertSessionHasErrors(['category_id' => 'Kategori yang dipilih tidak ditemukan.']);
});

it('menjaga keunikan code di level database', function () {
    Equipment::factory()->for($this->category)->create(['code' => 'DB-UNIQUE']);

    Equipment::factory()->for($this->category)->create(['code' => 'DB-UNIQUE']);
})->throws(UniqueConstraintViolationException::class);

it('menyeragamkan code menjadi huruf besar tanpa spasi di awal/akhir', function () {
    $this->post(route('equipment.store'), [
        'code' => '  elk-099 ',
        'name' => 'Proyektor Baru',
        'category_id' => $this->category->id,
        'status' => 'available',
    ])->assertSessionHasNoErrors();

    expect(Equipment::sole()->code)->toBe('ELK-099');
});

it('menolak code yang sama walaupun beda huruf besar/kecil', function () {
    Equipment::factory()->for($this->category)->create(['code' => 'DUP-002']);
    $other = Equipment::factory()->for($this->category)->create(['code' => 'OTHER-1']);

    $this->post(route('equipment.store'), [
        'code' => 'dup-002',
        'name' => 'Duplikat',
        'category_id' => $this->category->id,
        'status' => 'available',
    ])->assertSessionHasErrors(['code' => 'Kode sudah dipakai peralatan lain.']);

    $this->put(route('equipment.update', $other), [
        'code' => 'Dup-002',
        'name' => $other->name,
        'category_id' => $this->category->id,
        'status' => 'available',
    ])->assertSessionHasErrors(['code' => 'Kode sudah dipakai peralatan lain.']);

    expect(Equipment::count())->toBe(2)
        ->and($other->fresh()->code)->toBe('OTHER-1');
});

it('menampilkan error di field code bila code bentrok saat disimpan bersamaan', function () {
    // Simulasi request lain yang menyimpan code yang sama tepat setelah
    // validasi lolos: baris pesaing disisipkan sesaat sebelum INSERT.
    Equipment::creating(function (Equipment $equipment) {
        DB::table('equipment')->insert([
            'code' => $equipment->code,
            'name' => 'Disimpan request lain',
            'category_id' => $equipment->category_id,
            'status' => 'available',
        ]);
    });

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'RACE-001',
            'name' => 'Peralatan',
            'category_id' => $this->category->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors(['code' => 'Kode sudah dipakai peralatan lain.'])
        ->assertSessionHasInput('code', 'RACE-001');

    expect(Equipment::where('code', 'RACE-001')->count())->toBe(1);
});
