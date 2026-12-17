import * as bootstrap from 'bootstrap';

const Alert = bootstrap.Alert;
const Button = bootstrap.Button;
const Collapse = bootstrap.Collapse;
const Dropdown = bootstrap.Dropdown;
const Tab = bootstrap.Tab;

const initializeTooltips = () => {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        bootstrap.Tooltip.getOrCreateInstance(element);
    });
};

initializeTooltips();
document.addEventListener('turbo:load', initializeTooltips);
