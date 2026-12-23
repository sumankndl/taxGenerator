// Live results, copy, print and the privacy notice.
// Without JavaScript the form still works by loading a new page.
document.documentElement.classList.add('js');

const form = document.querySelector('main form');
const status = document.querySelector('#status');
const announcer = document.querySelector('#announcer');
const OUT_OF_DATE = 'You are seeing the last result. It could not be updated, so check your connection.';
let latest = 0;
let timer;

function replace(selector, page) {
    const fresh = page.querySelector(selector);
    fresh.querySelectorAll('[autofocus]').forEach((element) => element.removeAttribute('autofocus'));
    document.querySelector(selector).replaceWith(fresh);
}

// Keeps the last result on screen, but marks it as no longer matching the form.
function markOutOfDate(outOfDate) {
    for (const element of document.querySelectorAll('.result, .result-bar')) {
        element.classList.toggle('out-of-date', outOfDate);
    }
    status.textContent = outOfDate ? OUT_OF_DATE : '';
}

// Sends the form and shows the new result, unless a newer request has replaced this one.
async function update() {
    clearTimeout(timer);
    const id = ++latest;
    try {
        const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form) });
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (id !== latest) return;
        if (!page.querySelector('.result')) throw new Error('Unexpected response');
        replace('.result', page);
        replace('.result-bar', page);
        markOutOfDate(false);
        const { summary } = document.querySelector('.result').dataset;
        announcer.textContent = summary ? summary.split('\n')[0] : '';
    } catch {
        if (id === latest) markOutOfDate(true);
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

// Loading a new page while offline would lose the form and the last result.
form.addEventListener('submit', (event) => {
    if (navigator.onLine) return;
    event.preventDefault();
    markOutOfDate(true);
});
window.addEventListener('online', () => {
    if (document.querySelector('.out-of-date')) update();
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('button');
    if (!button) return;

    if (button.matches('[data-copy]')) {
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
