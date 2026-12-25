import { createApp } from 'vue';
import Planner from './Planner.vue';
import { hangCloths } from './weave';

const read = (id) => JSON.parse(document.getElementById(id).textContent);

if (document.getElementById('planner')) {
    createApp(Planner, { data: read('planner-data'), text: read('planner-text') }).mount('#planner');
}

hangCloths();

// Pop-up messages leave on their own, but not while someone is reading them.
document.querySelectorAll('[data-notice]').forEach((notice) => {
    let timer;
    const close = () => {
        notice.classList.add('gone');
        setTimeout(() => notice.remove(), 200);
    };
    const wait = () => (timer = setTimeout(close, 6000));
    const stay = () => clearTimeout(timer);
    notice.querySelector('button').addEventListener('click', close);
    ['pointerenter', 'focusin'].forEach((event) => notice.addEventListener(event, stay));
    ['pointerleave', 'focusout'].forEach((event) => notice.addEventListener(event, () => (stay(), wait())));
    wait();
});

document.querySelectorAll('input[data-go-week]').forEach((input) => {
    // On a phone only an icon shows, so a tap anywhere on it opens the calendar.
    input.addEventListener('click', () => input.showPicker?.());
    input.addEventListener('change', () => {
        if (input.value) window.location.href = `/week/${input.value}`;
    });
});

// Keeps the open week in sight when the list of weeks scrolls sideways.
document.querySelector('.weeks [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

// A second click must not send a form twice.
document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        requestAnimationFrame(() => form.querySelectorAll('button[type=submit]').forEach((b) => (b.disabled = true)));
    });
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('button[type=submit]').forEach((b) => (b.disabled = false));
});
