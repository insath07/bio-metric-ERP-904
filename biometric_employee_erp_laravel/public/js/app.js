document.addEventListener('DOMContentLoaded', () => {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (!input.value && input.name !== 'from' && input.name !== 'to') {
            input.value = new Date().toISOString().slice(0, 10);
        }
    });
});
