import Alpine from 'alpinejs';
import equipmentList from './equipment-list';

window.Alpine = Alpine;

Alpine.data('equipmentList', equipmentList);

Alpine.start();
