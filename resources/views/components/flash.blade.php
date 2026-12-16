{{-- Pesan hasil proses (flash) setelah tambah/ubah/hapus. --}}
@foreach (['success' => 'green', 'error' => 'red'] as $type => $color)
    @if (session($type))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition.opacity
            role="{{ $type === 'error' ? 'alert' : 'status' }}"
            @class([
                'mb-6 flex items-start gap-3 rounded-lg border p-4 text-sm shadow-sm',
                'border-green-200 bg-green-50 text-green-800' => $color === 'green',
                'border-red-200 bg-red-50 text-red-800' => $color === 'red',
            ])
        >
            @if ($type === 'success')
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                </svg>
            @else
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
            @endif

            <p class="flex-1">{{ session($type) }}</p>

            <button type="button" @click="show = false" class="rounded p-0.5 opacity-70 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-current" aria-label="Tutup pesan">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>
    @endif
@endforeach
