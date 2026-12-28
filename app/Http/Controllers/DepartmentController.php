<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class DepartmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.Department::class, only: ['index']),
            new Middleware('can:create,'.Department::class, only: ['create', 'store']),
            new Middleware('can:update,department', only: ['edit', 'update']),
        ];
    }

    public function index(): View
    {
        return view('departments.index', [
            'departments' => Department::query()
                ->withCount(['users', 'equipment'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('departments.create', [
            'department' => new Department,
        ]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        try {
            $department = Department::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors(['name' => DepartmentRequest::DUPLICATE_NAME_MESSAGE]);
        }

        return to_route('departments.index')
            ->with('success', "Departemen \"{$department->name}\" berhasil ditambahkan.");
    }

    public function edit(Department $department): View
    {
        return view('departments.edit', [
            'department' => $department,
        ]);
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        try {
            $department->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors(['name' => DepartmentRequest::DUPLICATE_NAME_MESSAGE]);
        }

        return to_route('departments.index')
            ->with('success', "Departemen \"{$department->name}\" berhasil diperbarui.");
    }
}
