import { defineStore } from 'pinia';
import { ref } from 'vue';

let nextId = 1;

export const useToastStore = defineStore('toast', () => {
    const items = ref([]);

    function add({ type = 'info', title = '', message = '', duration = 4500 }) {
        const id = nextId++;
        items.value.push({ id, type, title, message });

        if (duration > 0) {
            setTimeout(() => remove(id), duration);
        }

        return id;
    }

    function remove(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    function success(title, message = '') {
        return add({ type: 'success', title, message });
    }

    function error(title, message = '') {
        return add({ type: 'error', title, message, duration: 6000 });
    }

    function warning(title, message = '') {
        return add({ type: 'warning', title, message, duration: 5000 });
    }

    function info(title, message = '') {
        return add({ type: 'info', title, message });
    }

    return { items, add, remove, success, error, warning, info };
});
