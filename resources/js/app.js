import './bootstrap';

import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

const selects = document.querySelectorAll('select[data-tom-select]');

const instances = new Map();

selects.forEach((element) => {
    instances.set(element, new TomSelect(element, {
        plugins: element.multiple ? ['remove_button'] : [],
        create: false,
        sortField: { field: 'text', direction: 'asc' },
    }));
});

const parentSection = document.querySelector('[data-parent-section]');
const parentRadios = document.querySelectorAll('input[name="has_parents"]');

const toggleParentSection = () => {
    if (!parentSection) {
        return;
    }

    const hasParents = document.querySelector('input[name="has_parents"]:checked')?.value === '1';

    parentSection.hidden = !hasParents;

    parentSection.querySelectorAll('select').forEach((element) => {
        element.disabled = !hasParents;

        const instance = instances.get(element);

        if (!instance) {
            return;
        }

        if (hasParents) {
            instance.enable();
        } else {
            instance.disable();
        }
    });
};

parentRadios.forEach((radio) => radio.addEventListener('change', toggleParentSection));

toggleParentSection();
