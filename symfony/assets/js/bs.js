import * as bootstrap from 'bootstrap';

const Alert = bootstrap.Alert;
const Button = bootstrap.Button;
const Collapse = bootstrap.Collapse;
const Dropdown = bootstrap.Dropdown;
const Tab = bootstrap.Tab;

document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
    new bootstrap.Tooltip(element);
});
