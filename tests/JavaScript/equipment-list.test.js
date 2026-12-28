import assert from 'node:assert/strict';
import test from 'node:test';
import equipmentList from '../../resources/js/equipment-list.js';

test('combines catalog filters with the existing search', () => {
    const catalog = equipmentList({ endpoint: '', editUrl: '', destroyUrl: '' });
    catalog.items = [
        {
            id: 1,
            name: 'Laptop Lenovo',
            code: 'PIT-001',
            category: { name: 'Perangkat IT' },
            location: { id: 101, name: 'Ruang 203' },
            department: { id: 10, name: 'Teknologi' },
            responsible_user: { id: 3, name: 'Rina Contoh' },
            status: 'borrowed',
            status_label: 'Dipinjam',
        },
        {
            id: 2,
            name: 'Laptop Dell',
            code: 'PIT-002',
            category: { name: 'Perangkat IT' },
            location: { id: 101, name: 'Ruang 203' },
            department: { id: 10, name: 'Teknologi' },
            responsible_user: { id: 4, name: 'Budi Contoh' },
            status: 'available',
            status_label: 'Tersedia',
        },
        {
            id: 3,
            name: 'Proyektor',
            code: 'ELK-001',
            category: { name: 'Elektronik' },
            location: { id: 102, name: 'Aula' },
            department: { id: 20, name: 'Administrasi' },
            responsible_user: { id: 3, name: 'Rina Contoh' },
            status: 'borrowed',
            status_label: 'Dipinjam',
        },
    ];
    catalog.activeCategory = 'Perangkat IT';
    catalog.activeLocationId = '101';
    catalog.activeDepartmentId = '10';
    catalog.activeResponsibleUserId = '3';
    catalog.activeStatus = 'borrowed';
    catalog.search = 'rina laptop';

    assert.deepEqual(catalog.filteredItems.map((item) => item.id), [1]);

    catalog.activeStatus = 'available';
    assert.deepEqual(catalog.filteredItems, []);
});
