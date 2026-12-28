<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserDepartmentRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class UserDepartmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.User::class, only: ['index']),
            new Middleware('can:updateDepartment,user', only: ['edit', 'update']),
        ];
    }

    public function index(): View
    {
        return view('users.departments.index', [
            'users' => User::query()
                ->with('department')
                ->withCount('responsibleEquipment')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function edit(User $user): View
    {
        $departments = Department::query()->where('is_active', true);

        if ($user->department_id !== null) {
            $departments->orWhereKey($user->department_id);
        }

        return view('users.departments.edit', [
            'user' => $user->load('department')->loadCount('responsibleEquipment'),
            'departments' => $departments->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserDepartmentRequest $request, User $user): RedirectResponse
    {
        $departmentId = $request->validated('department_id');
        $departmentId = $departmentId === null ? null : (int) $departmentId;
        $currentDepartmentId = $user->department_id === null ? null : (int) $user->department_id;

        if ($currentDepartmentId !== $departmentId && $user->responsibleEquipment()->exists()) {
            return back()->withErrors([
                'department_id' => 'Departemen tidak dapat diubah sebelum peralatan yang menjadi tanggung jawab pengguna ditetapkan ulang.',
            ]);
        }

        $user->update(['department_id' => $departmentId]);

        return to_route('users.departments.index')
            ->with('success', "Departemen untuk \"{$user->name}\" berhasil diperbarui.");
    }
}
