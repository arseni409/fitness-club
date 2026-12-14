const menuButton = document.querySelector('.menu-toggle');
const menu = document.querySelector('#menu');
menuButton.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    menuButton.setAttribute('aria-expanded', String(open));
});
menu.addEventListener('click', () => {
    menu.classList.remove('open');
    menuButton.setAttribute('aria-expanded', 'false');
});

const carousel = document.querySelector('.carousel');
if (carousel) {
    const controls = document.querySelector('.controls');
    const [prev, next] = controls.querySelectorAll('button');

    function updateControls() {
        controls.hidden = carousel.scrollWidth <= carousel.clientWidth;
        prev.disabled = carousel.scrollLeft <= 1;
        next.disabled = carousel.scrollLeft + carousel.clientWidth >= carousel.scrollWidth - 1;
    }

    function slide(step) {
        const [first, second] = carousel.children;
        carousel.scrollBy({ left: step * (second.offsetLeft - first.offsetLeft) });
    }

    prev.addEventListener('click', () => slide(-1));
    next.addEventListener('click', () => slide(1));
    carousel.addEventListener('scroll', updateControls);
    new ResizeObserver(updateControls).observe(carousel);
    updateControls();
}

const direction = document.querySelector('#direction');
const weeks = document.querySelectorAll('.week');
const weekButtons = document.querySelectorAll('.weeks button');

function showWeek(index) {
    weeks.forEach((week, i) => {
        week.hidden = i !== index;
        weekButtons[i].setAttribute('aria-pressed', String(i === index));
    });
    let count = 0;
    for (const day of weeks[index].querySelectorAll('.day')) {
        for (const lesson of day.querySelectorAll('.lesson')) {
            lesson.hidden = Boolean(direction.value && direction.value !== lesson.dataset.title);
            if (!lesson.hidden) count++;
        }
        day.hidden = !day.querySelector('.lesson:not([hidden])');
    }
    document.querySelector('#empty').hidden = count > 0;
}

weekButtons.forEach((button, index) => button.addEventListener('click', () => showWeek(index)));
direction.addEventListener('change', () => showWeek(weeks[0].hidden ? 1 : 0));
document.querySelectorAll('.card').forEach(card => {
    card.addEventListener('click', () => {
        direction.value = card.dataset.title;
        const hasClass = [...weeks[0].querySelectorAll('.lesson')].some(row => row.dataset.title === direction.value);
        showWeek(hasClass ? 0 : 1);
    });
});
document.querySelectorAll('a[href="#schedule"]:not(.card)').forEach(link => {
    link.addEventListener('click', () => {
        direction.value = '';
        showWeek(0);
    });
});
showWeek(0);

const dialog = document.querySelector('#lesson');
const form = dialog.querySelector('form');
const submit = form.querySelector('button');
const message = dialog.querySelector('#message');
const details = dialog.querySelector('#details');
const formatDate = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric', month: 'long', weekday: 'long', hour: '2-digit', minute: '2-digit',
    timeZone: document.querySelector('body').dataset.timezone,
});

function renderLesson(row, training) {
    const seats = 'Свободно ' + training.seats_left + ' из ' + training.capacity;
    const status = training.is_past ? 'Запись закрыта' : training.is_full ? 'Мест нет' : '';
    row.classList.toggle('closed', Boolean(status));
    row.querySelector('.seats').textContent = seats;
    row.querySelector('.action').textContent = status || 'Записаться';
    dialog.querySelector('#lesson-title').textContent = training.title;
    dialog.querySelector('#date').textContent = [
        formatDate.format(new Date(training.starts_at)), training.duration_minutes + ' мин',
        training.hall?.replaceAll(' ', '\u00a0'),
    ].filter(Boolean).join(' · ');
    dialog.querySelector('#description').textContent = training.description;
    dialog.querySelector('#trainer').textContent = 'Тренер — ' + training.trainer_name;
    dialog.querySelector('#remaining').textContent = seats;
    details.hidden = false;
    message.textContent = status;
    form.hidden = Boolean(status);
}

let selected;
let pendingDetails;
dialog.querySelector('.dismiss').addEventListener('click', () => dialog.close());
dialog.addEventListener('close', () => pendingDetails.abort());
dialog.addEventListener('cancel', event => {
    if (submit.disabled) event.preventDefault();
});

async function selectLesson(row) {
    selected = row;
    pendingDetails = new AbortController();
    form.hidden = true;
    form.reset();
    details.hidden = true;
    dialog.querySelector('#lesson-title').textContent = row.dataset.title;
    dialog.querySelector('#date').textContent = '';
    dialog.querySelector('#description').textContent = '';
    message.textContent = 'Загружаем занятие…';
    dialog.showModal();
    try {
        const response = await fetch(row.dataset.details, {
            headers: { Accept: 'application/json' },
            signal: pendingDetails.signal,
        });
        if (!response.ok) throw new Error();
        const result = await response.json();
        renderLesson(row, result.data);
        form.action = row.dataset.enroll;
    } catch (error) {
        if (error.name !== 'AbortError') message.textContent = 'Не удалось загрузить занятие. Обновите страницу.';
    }
}

document.querySelectorAll('.lesson').forEach(row => row.addEventListener('click', () => selectLesson(row)));

form.addEventListener('submit', async event => {
    event.preventDefault();
    submit.disabled = true;
    dialog.querySelector('.dismiss').disabled = true;
    message.textContent = 'Подтверждаем запись…';
    try {
        const response = await fetch(form.action, {
            method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' },
        });
        const result = await response.json();
        if (response.ok) {
            renderLesson(selected, result.data);
            form.hidden = true;
            message.textContent = 'Вы записаны на занятие!';
        } else if (response.status === 422 || response.status === 409) {
            if (['TRAINING_FULL', 'TRAINING_STARTED'].includes(result.code)) {
                form.hidden = true;
                selected.classList.add('closed');
                selected.querySelector('.action').textContent = 'Запись закрыта';
                if (result.code === 'TRAINING_FULL') {
                    selected.querySelector('.seats').textContent = 'Мест нет';
                    dialog.querySelector('#remaining').textContent = 'Мест нет';
                }
            }
            message.textContent = result.message;
        } else if (response.status === 429) {
            message.textContent = 'Слишком много попыток. Попробуйте через минуту.';
        } else {
            message.textContent = 'Обновите страницу и проверьте расписание.';
        }
    } catch {
        message.textContent = 'Не удалось проверить результат записи. Уточните его у администратора.';
    } finally {
        submit.disabled = false;
        dialog.querySelector('.dismiss').disabled = false;
    }
});
