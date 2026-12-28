<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Departemen Pengguna</h1>
            <p class="mt-0.5 text-sm text-gray-500">
                Tetapkan departemen agar pengguna dapat dipilih sebagai penanggung jawab peralatan.
            </p>
        </div>

        <div class="mt-6">
            <x-flash />
        </div>

        @if ($users->isEmpty())
            <div class="mt-6 rounded-2xl border border-gray-200 bg-white px-6 py-14 text-center">
                <h2 class="text-base font-semibold text-gray-900">Belum ada pengguna</h2>
            </div>
        @else
            <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Pengguna</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Peran</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Departemen</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Peralatan yang dipegang</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($users as $user)
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-medium text-gray-900">{{ $user->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $user->email }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ $user->role->label() }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ $user->department?->name ?? 'Belum ditentukan' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-600">{{ $user->responsible_equipment_count }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold">
                                        <a href="{{ route('users.department.edit', $user) }}"
                                           class="rounded text-brand-700 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                            Atur departemen
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-6 py-3">
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
