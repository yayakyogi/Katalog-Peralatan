<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

it('menolak request tanpa login dengan 401 JSON', function () {
    $this->getJson('/api/equipment')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
});

it('tetap mengembalikan 401 JSON (bukan redirect) walau tanpa header Accept', function () {
    $this->get('/api/equipment')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/json');
});

it('mengembalikan daftar peralatan beserta nama kategori untuk pengguna login', function (string $role) {
    $category = Category::factory()->create(['name' => 'Perangkat IT']);
    $equipment = Equipment::factory()->for($category)->inactive()->create([
        'code' => 'PIT-001',
        'name' => 'Laptop',
    ]);
    Equipment::factory()->count(2)->create();

    $this->actingAs(User::factory()->{$role}()->create())
        ->getJson('/api/equipment')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'code',
                    'name',
                    'image_url',
                    'is_active',
                    'category' => ['id', 'name'],
                    'created_at',
                    'updated_at',
                ],
            ],
        ])
        ->assertJsonFragment([
            'id' => $equipment->id,
            'code' => 'PIT-001',
            'name' => 'Laptop',
            'is_active' => false,
            'category' => ['id' => $category->id, 'name' => 'Perangkat IT'],
        ]);
})->with(['admin', 'viewer']);

it('mengembalikan array kosong jika belum ada data', function () {
    $this->actingAs(User::factory()->viewer()->create())
        ->getJson('/api/equipment')
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

it('memuat relasi kategori dengan eager loading (tanpa N+1)', function () {
    Equipment::factory()->count(10)->create();
    $user = User::factory()->viewer()->create();

    DB::enableQueryLog();
    $this->actingAs($user)->getJson('/api/equipment')->assertOk();
    $selects = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql) => str_contains($sql, 'from "equipment"') || str_contains($sql, 'from "categories"'));

    expect($selects)->toHaveCount(2);
});

describe('Sanctum stateful (cookie session dari halaman sendiri)', function () {
    function frontendRequest(string $url, string $referer): Request
    {
        $request = Request::create($url, 'GET');
        $request->headers->set('Referer', $referer);

        return $request;
    }

    it('menganggap halaman dari host & port aplikasi sendiri sebagai first-party', function (string $origin) {
        $request = frontendRequest("{$origin}/api/equipment", "{$origin}/equipment");

        expect(EnsureFrontendRequestsAreStateful::fromFrontend($request))->toBeTrue();
    })->with([
        'port default .env' => 'http://localhost:8000',
        'port lain (8000 terpakai)' => 'http://localhost:8001',
        'host lain' => 'http://katalog.test',
    ]);

    it('tidak menganggap situs lain sebagai first-party', function () {
        $request = frontendRequest('http://localhost:8001/api/equipment', 'http://evil.example/page');

        expect(EnsureFrontendRequestsAreStateful::fromFrontend($request))->toBeFalse();
    });
});
