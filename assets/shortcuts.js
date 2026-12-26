/* Pressing a key clicks the element that has it in `aria-keyshortcuts` */
addEventListener('keydown', event => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
    if (event.target.closest('input, select, textarea') || document.querySelector('dialog[open]')) return;
    if (!/^[a-z]$/i.test(event.key)) return;

    const element = document.querySelector(`[aria-keyshortcuts="${event.key.toLowerCase()}"]`);
    if (!element) return;
    event.preventDefault();
    element.click();
});
