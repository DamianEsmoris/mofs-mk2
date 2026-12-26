/* The main accounts are chosen in /accounts and only live in this browser */
const preferences = () => ({
    account: localStorage.getItem('account') ?? '',
    expense: localStorage.getItem('expense') ?? '',
});

addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('preferences');
    if (!form) return;

    for (const [name, id] of Object.entries(preferences())) {
        const select = form.elements[name];
        // A saved account may not exist anymore
        if ([...select.options].some(option => option.value === id)) select.value = id;
    }
    form.addEventListener('input', () => form.querySelector('[role=status]').textContent = '');
    form.addEventListener('submit', event => {
        event.preventDefault();
        for (const name in preferences()) localStorage.setItem(name, form.elements[name].value);
        form.querySelector('[role=status]').textContent = 'saved in this browser';
    });
});
