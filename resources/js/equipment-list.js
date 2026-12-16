/**
 * Komponen Alpine untuk halaman daftar peralatan.
 * Data diambil lewat HTTP dari GET /api/equipment (Sanctum, session cookie).
 */
const ERROR_MESSAGES = {
    401: 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan login kembali.',
    403: 'Anda tidak memiliki akses untuk melihat data ini.',
    419: 'Sesi Anda telah berakhir. Silakan muat ulang halaman.',
};

const DEFAULT_ERROR = 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.';
const NETWORK_ERROR = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.';

class HttpError extends Error {
    constructor(status) {
        super(ERROR_MESSAGES[status] ?? DEFAULT_ERROR);
        this.status = status;
    }
}

const SEARCH_PARAM = 'q';
const CATEGORY_PARAM = 'kategori';
const ALL_CATEGORIES = 'Semua';

/**
 * Tulis satu parameter ke query string tanpa reload dan tanpa menambah riwayat
 * (replaceState), sehingga tombol Back tidak berisi satu entri per perubahan.
 * Nilai kosong menghapus parameter dari URL.
 */
function syncParamToUrl(name, value) {
    const url = new URL(window.location.href);

    if (value) {
        url.searchParams.set(name, value);
    } else {
        url.searchParams.delete(name);
    }

    if (url.href !== window.location.href) {
        window.history.replaceState(window.history.state, '', url);
    }
}

export default function equipmentList({ endpoint, editUrl, destroyUrl }) {
    return {
        /** @type {'loading' | 'ready' | 'error'} */
        status: 'loading',
        items: [],
        errorMessage: '',
        selected: null,
        deleting: false,
        activeCategory: ALL_CATEGORIES,
        search: '',

        init() {
            // Pulihkan filter dari URL (?q=...&kategori=...), mis. saat halaman
            // di-refresh atau dibagikan. Kategori divalidasi setelah data dimuat.
            const params = new URLSearchParams(window.location.search);
            this.search = params.get(SEARCH_PARAM) ?? '';
            this.activeCategory = params.get(CATEGORY_PARAM)?.trim() || ALL_CATEGORIES;

            this.$watch('search', (value) => syncParamToUrl(SEARCH_PARAM, value.trim()));
            this.$watch('activeCategory', (value) => {
                syncParamToUrl(CATEGORY_PARAM, value === ALL_CATEGORIES ? '' : value);
            });

            this.load();
        },

        async load() {
            this.status = 'loading';
            this.errorMessage = '';

            try {
                const response = await fetch(endpoint, {
                    method: 'GET',
                    credentials: 'same-origin', // kirim cookie session & XSRF-TOKEN
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                });

                if (!response.ok) {
                    throw new HttpError(response.status);
                }

                const payload = await response.json();
                this.items = Array.isArray(payload.data) ? payload.data : [];

                this.normalizeActiveCategory();
                this.status = 'ready';
            } catch (error) {
                this.errorMessage = error instanceof HttpError
                    ? error.message
                    : error instanceof TypeError
                        ? NETWORK_ERROR
                        : DEFAULT_ERROR;
                this.status = 'error';
            }
        },

        /** Daftar kategori unik, urut sesuai kemunculan pertama pada data. */
        get categories() {
            return [...new Set(this.items.map((item) => item.category.name))];
        },

        get isFiltering() {
            return this.activeCategory !== ALL_CATEGORIES || this.search.trim() !== '';
        },

        /** Gabungan filter kategori + pencarian (nama, kode, kategori), tanpa membedakan huruf besar/kecil. */
        get filteredItems() {
            const keywords = this.search.toLowerCase().split(/\s+/).filter(Boolean);

            return this.items.filter((item) => {
                if (this.activeCategory !== ALL_CATEGORIES && item.category.name !== this.activeCategory) {
                    return false;
                }

                const haystack = `${item.name} ${item.code} ${item.category.name}`.toLowerCase();

                return keywords.every((keyword) => haystack.includes(keyword));
            });
        },

        get summary() {
            if (this.status !== 'ready') {
                return this.status === 'loading' ? 'Memuat data…' : '';
            }

            return this.isFiltering
                ? `${this.filteredItems.length} dari ${this.items.length} peralatan`
                : `${this.items.length} peralatan`;
        },

        /**
         * Samakan kategori aktif (mis. dari URL) dengan nama kategori yang ada,
         * tanpa membedakan huruf besar/kecil. Jika tidak ditemukan, kembali ke "Semua".
         */
        normalizeActiveCategory() {
            if (this.activeCategory === ALL_CATEGORIES) {
                return;
            }

            const wanted = this.activeCategory.toLowerCase();
            this.activeCategory = this.categories.find((name) => name.toLowerCase() === wanted) ?? ALL_CATEGORIES;
        },

        resetFilters() {
            this.search = '';
            this.activeCategory = ALL_CATEGORIES;
        },

        /** Inisial kategori untuk placeholder kartu, mis. "Perangkat IT" -> "PE". */
        initials(name) {
            return (name ?? '').replace(/\s+/g, '').slice(0, 2).toUpperCase();
        },

        editUrlFor(item) {
            return editUrl.replace('__ID__', encodeURIComponent(item.id));
        },

        destroyUrlFor(item) {
            return item ? destroyUrl.replace('__ID__', encodeURIComponent(item.id)) : '#';
        },

        confirmDelete(item) {
            this.selected = item;
            this.deleting = false;
            this.$dispatch('open-modal', 'confirm-equipment-deletion');
        },
    };
}
