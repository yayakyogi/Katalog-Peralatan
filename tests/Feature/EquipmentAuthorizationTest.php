<?php

use App\Enums\EquipmentStatus;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;

beforeEach(function () {
    $this->category = Category::factory()->create();
    $this->equipment = Equipment::factory()->for($this->category)->create(['code' => 'EQ-001']);
});

function validPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'code' => 'EQ-NEW',
        'name' => 'Monitor 24 inci',
        'category_id' => $category->id,
        'status' => 'available',
    ], $overrides);
}

describe('tamu (belum login)', function () {
    it('diarahkan ke halaman login saat membuka halaman web', function (string $method, string $uri) {
        $this->{$method}(str_replace('{id}', $this->equipment->id, $uri))
            ->assertRedirect(route('login'));
    })->with([
        ['get', '/equipment'],
        ['get', '/equipment/create'],
        ['post', '/equipment'],
        ['get', '/equipment/{id}/edit'],
        ['put', '/equipment/{id}'],
        ['delete', '/equipment/{id}'],
    ]);
});

describe('viewer', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->viewer()->create());
    });

    it('boleh melihat halaman daftar', function () {
        $this->get(route('equipment.index'))->assertOk();
    });

    it('boleh membuka halaman daftar dengan kata kunci pencarian di URL', function () {
        $this->get(route('equipment.index', ['q' => 'laptop <b>']))
            ->assertOk()
            ->assertSee('equipment-search')
            ->assertDontSee('laptop <b>', escape: false);
    });

    it('tidak melihat tombol tambah, ubah, dan hapus', function () {
        $this->get(route('equipment.index'))
            ->assertDontSee('Tambah peralatan')
            ->assertDontSee('confirm-equipment-deletion');
    });

    it('mendapat 403 saat membuka form tambah', function () {
        $this->get(route('equipment.create'))->assertForbidden();
    });

    it('melihat halaman 403 berbahasa Indonesia', function () {
        $this->get(route('equipment.create'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Katalog Peralatan');
    });

    it('mendapat 403 saat menyimpan (store)', function () {
        $this->post(route('equipment.store'), validPayload($this->category))
            ->assertForbidden();

        $this->assertDatabaseMissing('equipment', ['code' => 'EQ-NEW']);
    });

    it('mendapat 403 saat store walaupun data tidak valid (otorisasi sebelum validasi)', function () {
        $this->post(route('equipment.store'), [])->assertForbidden();
    });

    it('mendapat 403 saat membuka form ubah', function () {
        $this->get(route('equipment.edit', $this->equipment))->assertForbidden();
    });

    it('mendapat 403 saat mengubah (update)', function () {
        $this->put(route('equipment.update', $this->equipment), validPayload($this->category, [
            'name' => 'Nama Diubah Viewer',
        ]))->assertForbidden();

        expect($this->equipment->fresh()->name)->not->toBe('Nama Diubah Viewer');
    });

    it('mendapat 403 saat menghapus (destroy)', function () {
        $this->delete(route('equipment.destroy', $this->equipment))->assertForbidden();

        $this->assertModelExists($this->equipment);
    });
});

describe('admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    it('melihat tombol tambah dan modal hapus di halaman daftar', function () {
        $this->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Tambah peralatan')
            ->assertSee('confirm-equipment-deletion');
    });

    it('dapat membuka form tambah dan ubah', function () {
        $this->get(route('equipment.create'))->assertOk();
        $this->get(route('equipment.edit', $this->equipment))
            ->assertOk()
            ->assertSee('EQ-001');
    });

    it('dapat menambah peralatan', function () {
        $this->post(route('equipment.store'), validPayload($this->category))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('equipment', [
            'code' => 'EQ-NEW',
            'name' => 'Monitor 24 inci',
            'category_id' => $this->category->id,
            'status' => 'available',
        ]);
    });

    it('menyimpan status nonaktif yang dipilih', function () {
        $this->post(route('equipment.store'), validPayload($this->category, ['status' => 'inactive']))
            ->assertRedirect(route('equipment.index'));

        expect(Equipment::firstWhere('code', 'EQ-NEW')->status->value)->toBe('inactive');
    });

    it('dapat mengubah peralatan', function () {
        $this->put(route('equipment.update', $this->equipment), validPayload($this->category, [
            'code' => 'EQ-001-B',
            'name' => 'Nama Baru',
            'status' => 'inactive',
        ]))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHas('success');

        expect($this->equipment->fresh())
            ->code->toBe('EQ-001-B')
            ->name->toBe('Nama Baru')
            ->status->toBe(EquipmentStatus::Inactive);
    });

    it('dapat menghapus peralatan', function () {
        $this->delete(route('equipment.destroy', $this->equipment))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($this->equipment);
    });

    it('tidak memiliki halaman detail', function () {
        $this->get('/equipment/'.$this->equipment->id)->assertStatus(405);
    });
});
