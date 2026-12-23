// Live results, copy, print and the privacy notice.
// Without JavaScript the form still works by loading a new page.
document.documentElement.classList.add('js');

const form = document.querySelector('main form');
const status = document.querySelector('#status');
const announcer = document.querySelector('#announcer');
let latest = 0;
let timer;

// Sends the form and returns the new page, or null if a newer request has replaced this one.
async function send(button) {
    const id = ++latest;
    const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form, button) });
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    if (id !== latest) return null;
    if (!page.querySelector('.result')) throw new Error('Unexpected response');
    return page;
}

function replace(selector, page) {
    const fresh = page.querySelector(selector);
    fresh.querySelectorAll('[autofocus]').forEach((element) => element.removeAttribute('autofocus'));
    document.querySelector(selector).replaceWith(fresh);
}

async function update(button) {
    clearTimeout(timer);
    try {
        const page = await send(button);
        if (!page) return false;
        if (button) replace('.items', page);
        replace('.result', page);
        if (page.querySelector('.rules')) replace('.rules', page);
        status.textContent = '';
        const result = document.querySelector('.result');
        announcer.textContent = result.dataset.summary ? result.dataset.summary.split('\n')[0] : '';
        return true;
    } catch {
        status.textContent = 'The result could not be updated. Check your connection and try again.';
        return false;
    }
}

form.addEventListener('input', (event) => {
    // Clear the error on a field once it is being corrected.
    const field = event.target.closest('.field');
    field?.classList.remove('invalid');
    field?.querySelectorAll('.error').forEach((error) => error.remove());
    field?.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));

    clearTimeout(timer);
    timer = setTimeout(update, 300);
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('button');
    if (!button) return;

    if (button.name === 'change') {
        event.preventDefault();
        if (!(await update(button))) return;
        const names = document.querySelectorAll('.item input[name$="[description]"]');
        (button.value === 'add' ? names[names.length - 1] : document.querySelector('[value="add"]'))?.focus();
    } else if (button.matches('[data-copy]')) {
        try {
            await navigator.clipboard.writeText(document.querySelector('.result').dataset.summary);
            status.textContent = 'Result copied.';
        } catch {
            status.textContent = 'Your browser blocked copying. Select the result and copy it instead.';
        }
    } else if (button.matches('[data-print]')) {
        window.print();
    } else if (button.matches('[data-open-privacy]')) {
        document.querySelector('#privacy').showModal();
    }
});
