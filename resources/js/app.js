// قوائم <details> المنسدلة: تُغلق عند النقر خارجها أو بزر Escape.
const closeMenus = (except = null) => {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (menu !== except) {
            menu.removeAttribute('open');
        }
    });
};

document.addEventListener('click', (event) => {
    closeMenus(event.target.closest('details[data-menu]'));
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const open = document.querySelector('details[data-menu][open]');
        closeMenus();
        open?.querySelector('summary')?.focus();
    }
});
