document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
const photoDialog = document.getElementById('photo-dialog');
document.querySelectorAll('[data-photo]').forEach(button => {
    button.addEventListener('click', () => {
        photoDialog.querySelector('img').src = button.dataset.photo;
        photoDialog.showModal();
    });
});
photoDialog?.querySelector('.close-dialog').addEventListener('click', () => photoDialog.close());
photoDialog?.addEventListener('click', event => {
    if (event.target === photoDialog) photoDialog.close();
});
