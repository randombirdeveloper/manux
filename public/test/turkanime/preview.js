document.addEventListener('submit', (event) => {
    event.preventDefault();
    event.stopImmediatePropagation();
}, true);

const submitButton = document.getElementById('btn-submit-bid');

if (submitButton) {
    submitButton.disabled = true;
    submitButton.setAttribute('aria-disabled', 'true');
}
