<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\Location;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class LocationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.Location::class, only: ['index']),
            new Middleware('can:create,'.Location::class, only: ['create', 'store']),
            new Middleware('can:update,location', only: ['edit', 'update']),
        ];
    }

    public function index(): View
    {
        return view('locations.index', [
            'locations' => Location::query()
                ->withCount('equipment')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('locations.create', [
            'location' => new Location,
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        try {
            $location = Location::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors(['name' => LocationRequest::DUPLICATE_NAME_MESSAGE]);
        }

        return to_route('locations.index')
            ->with('success', "Lokasi \"{$location->name}\" berhasil ditambahkan.");
    }

    public function edit(Location $location): View
    {
        return view('locations.edit', [
            'location' => $location,
        ]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        try {
            $location->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors(['name' => LocationRequest::DUPLICATE_NAME_MESSAGE]);
        }

        return to_route('locations.index')
            ->with('success', "Lokasi \"{$location->name}\" berhasil diperbarui.");
    }
}
