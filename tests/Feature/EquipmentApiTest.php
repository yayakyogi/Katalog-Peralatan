<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Location;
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
    $department = Department::factory()->create(['name' => 'Teknologi']);
    $location = Location::factory()->create(['name' => 'Ruang 203']);
    $responsibleUser = User::factory()->for($department)->create(['name' => 'Rina Contoh']);
    $equipment = Equipment::factory()
        ->for($category)
        ->for($department)
        ->for($location)
        ->for($responsibleUser, 'responsibleUser')
        ->inactive()
        ->create([
            'code' => 'PIT-001',
            'name' => 'Laptop',
        ]);
    Equipment::factory()->count(2)
        ->for($category)
        ->for($department)
        ->for($location)
        ->for($responsibleUser, 'responsibleUser')
        ->create();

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
                    'status',
                    'status_label',
                    'category' => ['id', 'name'],
                    'location' => ['id', 'name'],
                    'department' => ['id', 'name'],
                    'responsible_user' => ['id', 'name'],
                    'created_at',
                    'updated_at',
                ],
            ],
        ])
        ->assertJsonFragment([
            'id' => $equipment->id,
            'code' => 'PIT-001',
            'name' => 'Laptop',
            'status' => 'inactive',
            'status_label' => 'Nonaktif',
            'category' => ['id' => $category->id, 'name' => 'Perangkat IT'],
            'location' => ['id' => $location->id, 'name' => 'Ruang 203'],
            'department' => ['id' => $department->id, 'name' => 'Teknologi'],
            'responsible_user' => ['id' => $responsibleUser->id, 'name' => 'Rina Contoh'],
        ]);
})->with(['admin', 'viewer']);

it('mengembalikan array kosong jika belum ada data', function () {
    $this->actingAs(User::factory()->viewer()->create())
        ->getJson('/api/equipment')
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

it('mengembalikan lokasi dan penugasan bernilai null untuk peralatan yang belum ditetapkan', function () {
    $equipment = Equipment::factory()->create();
    $this->actingAs(User::factory()->viewer()->create());

    $this->getJson('/api/equipment')
        ->assertOk()
        ->assertJsonFragment([
            'id' => $equipment->id,
            'location' => null,
            'department' => null,
            'responsible_user' => null,
            'status' => 'available',
            'status_label' => 'Tersedia',
        ]);
});

it('memuat relasi kategori dengan eager loading (tanpa N+1)', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create();
    $location = Location::factory()->create();
    $responsibleUser = User::factory()->for($department)->create();
    Equipment::factory()->count(10)
        ->for($category)
        ->for($department)
        ->for($location)
        ->for($responsibleUser, 'responsibleUser')
        ->create();
    $user = User::factory()->viewer()->create();

    DB::enableQueryLog();
    $this->actingAs($user)->getJson('/api/equipment')->assertOk();
    $selects = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql) => collect(['equipment', 'categories', 'locations', 'departments', 'users'])
            ->contains(fn (string $table) => str_contains($sql, 'from "'.$table.'"')));

    expect($selects)->toHaveCount(5);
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
