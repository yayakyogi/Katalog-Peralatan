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
const LOCATION_PARAM = 'lokasi';
const DEPARTMENT_PARAM = 'departemen';
const RESPONSIBLE_USER_PARAM = 'penanggung_jawab';
const STATUS_PARAM = 'status';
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
        activeLocationId: '',
        activeDepartmentId: '',
        activeResponsibleUserId: '',
        activeStatus: '',
        search: '',

        init() {
            // Pulihkan filter dari URL, mis. saat halaman
            // di-refresh atau dibagikan. Kategori divalidasi setelah data dimuat.
            const params = new URLSearchParams(window.location.search);
            this.search = params.get(SEARCH_PARAM) ?? '';
            this.activeCategory = params.get(CATEGORY_PARAM)?.trim() || ALL_CATEGORIES;
            this.activeLocationId = params.get(LOCATION_PARAM) ?? '';
            this.activeDepartmentId = params.get(DEPARTMENT_PARAM) ?? '';
            this.activeResponsibleUserId = params.get(RESPONSIBLE_USER_PARAM) ?? '';
            this.activeStatus = params.get(STATUS_PARAM) ?? '';

            this.$watch('search', (value) => syncParamToUrl(SEARCH_PARAM, value.trim()));
            this.$watch('activeCategory', (value) => {
                syncParamToUrl(CATEGORY_PARAM, value === ALL_CATEGORIES ? '' : value);
            });
            this.$watch('activeLocationId', (value) => syncParamToUrl(LOCATION_PARAM, value));
            this.$watch('activeDepartmentId', (value) => syncParamToUrl(DEPARTMENT_PARAM, value));
            this.$watch('activeResponsibleUserId', (value) => syncParamToUrl(RESPONSIBLE_USER_PARAM, value));
            this.$watch('activeStatus', (value) => syncParamToUrl(STATUS_PARAM, value));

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
                this.normalizeFilters();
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

        get locations() {
            return [...new Map(
                this.items
                    .filter((item) => item.location)
                    .map((item) => [String(item.location.id), item.location]),
            ).values()];
        },

        get departments() {
            return [...new Map(
                this.items
                    .filter((item) => item.department)
                    .map((item) => [String(item.department.id), item.department]),
            ).values()];
        },

        get responsibleUsers() {
            return [...new Map(
                this.items
                    .filter((item) => item.responsible_user)
                    .map((item) => [String(item.responsible_user.id), item.responsible_user]),
            ).values()];
        },

        get statuses() {
            return [...new Map(
                this.items.map((item) => [item.status, item.status_label]),
            )].map(([value, label]) => ({ value, label }));
        },

        get isFiltering() {
            return this.activeCategory !== ALL_CATEGORIES
                || this.activeLocationId !== ''
                || this.activeDepartmentId !== ''
                || this.activeResponsibleUserId !== ''
                || this.activeStatus !== ''
                || this.search.trim() !== '';
        },

        /** Gabungkan seluruh filter katalog dan pencarian teks tanpa membedakan huruf besar/kecil. */
        get filteredItems() {
            const keywords = this.search.toLowerCase().split(/\s+/).filter(Boolean);

            return this.items.filter((item) => {
                if (this.activeCategory !== ALL_CATEGORIES && item.category.name !== this.activeCategory) {
                    return false;
                }

                if (this.activeLocationId && String(item.location?.id ?? '') !== this.activeLocationId) {
                    return false;
                }

                if (this.activeDepartmentId && String(item.department?.id ?? '') !== this.activeDepartmentId) {
                    return false;
                }

                if (this.activeResponsibleUserId && String(item.responsible_user?.id ?? '') !== this.activeResponsibleUserId) {
                    return false;
                }

                if (this.activeStatus && item.status !== this.activeStatus) {
                    return false;
                }

                const searchableValues = [
                    item.location?.name,
                    item.department?.name,
                    item.responsible_user?.name,
                    item.status_label,
                ].filter(Boolean).join(' ');
                const haystack = `${item.name} ${item.code} ${item.category.name} ${searchableValues}`.toLowerCase();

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

        normalizeFilters() {
            if (!this.locations.some((location) => String(location.id) === this.activeLocationId)) {
                this.activeLocationId = '';
            }

            if (!this.departments.some((department) => String(department.id) === this.activeDepartmentId)) {
                this.activeDepartmentId = '';
            }

            if (!this.responsibleUsers.some((user) => String(user.id) === this.activeResponsibleUserId)) {
                this.activeResponsibleUserId = '';
            }

            if (!this.statuses.some((status) => status.value === this.activeStatus)) {
                this.activeStatus = '';
            }
        },

        resetFilters() {
            this.search = '';
            this.activeCategory = ALL_CATEGORIES;
            this.activeLocationId = '';
            this.activeDepartmentId = '';
            this.activeResponsibleUserId = '';
            this.activeStatus = '';
        },

        statusClass(status) {
            return {
                available: 'bg-green-50 text-green-700',
                borrowed: 'bg-blue-50 text-blue-700',
                maintenance: 'bg-amber-50 text-amber-700',
                broken: 'bg-red-50 text-red-700',
                lost: 'bg-gray-100 text-gray-700',
                inactive: 'bg-gray-100 text-gray-600',
            }[status] ?? 'bg-gray-100 text-gray-600';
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
