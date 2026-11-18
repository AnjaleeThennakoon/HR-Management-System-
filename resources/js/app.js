import './pages/departments.js';
import './pages/designations.js';
import './pages/employees.js';
import './pages/holiday.js';

// Global HCI Usability Helpers (User Control & Freedom, Error Recovery)
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const openModals = document.querySelectorAll('[role="dialog"]:not(.hidden)');
        openModals.forEach((modal) => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        });
    }
});

// Close modals when clicking directly on the backdrop overlay
document.addEventListener('click', (event) => {
    if (event.target.matches && event.target.matches('[role="dialog"]')) {
        event.target.classList.add('hidden');
        event.target.setAttribute('aria-hidden', 'true');
    }
});
