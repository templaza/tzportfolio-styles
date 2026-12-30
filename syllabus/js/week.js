/** Syllabus: my week. One subject out of every block; the timetable, the sum and the note for the school follow. */
(() => {
    'use strict';
    const { $, $$, say } = window.TpSyllabus;
    $$('[data-sy-week]').forEach((box) => {
        const words = JSON.parse(box.dataset.syWeek),
            boxes = $$('input[data-block]', box),
            key = 'syllabus.week';
        const facts = new Map(boxes.map((i) => [i, JSON.parse(i.dataset.subject)]));
        const chosen = () => boxes.filter((i) => i.checked);
        const blocks = new Set(boxes.map((i) => i.dataset.block)).size;
        const store = (v) => {
            try {
                if (v === undefined) return JSON.parse(localStorage.getItem(key) || '[]');
                localStorage.setItem(key, JSON.stringify(v));
            } catch (e) {
                // A browser that keeps nothing still shows the week
            }
            return [];
        };
        const show = (fresh) => {
            const list = chosen();
            $$('[data-cell]', box).forEach((td) => {
                const i = list.find((x) => x.dataset.block === td.dataset.cell),
                    was = td.dataset.is || '',
                    now = i ? i.value : '';
                if (was === now) return;
                td.dataset.is = now;
                td.classList.toggle('is-on', !!i);
                td.classList.toggle('is-new', !!i && i === fresh);
                td.style.cssText = i ? facts.get(i).css : '';
                td.firstElementChild.textContent = i ? facts.get(i).title : td.dataset.cell;
            });
            const hours = list.reduce((n, i) => n + facts.get(i).hours, 0),
                names = list.map((i) => facts.get(i).title);
            $('[data-sum]', box).textContent = !list.length ? words.none : say(list.length < blocks ? words.some : words.all, list.length, blocks, hours);
            const send = $('[data-send]', box);
            if (send) {
                send.classList.toggle('disabled', !list.length);
                const text = list.length ? say(words.note, list.map((i) => i.dataset.block + ': ' + facts.get(i).title).join(', '), hours) : '';
                text ? send.setAttribute('data-astroid-form-note', text) : send.removeAttribute('data-astroid-form-note');
            }
            store(list.map((i) => i.value));
        };
        const kept = new Set(store());
        boxes.forEach((i) => {
            i.checked = kept.has(i.value);
            i.addEventListener('change', () => {
                // Two subjects at the same hour do not go together: the new one takes the place of the old one
                if (i.checked) boxes.forEach((o) => o !== i && o.dataset.block === i.dataset.block && (o.checked = false));
                show(i);
            });
        });
        $('[data-print]', box)?.addEventListener('click', () => {
            document.body.classList.add('sy-print-week');
            print();
            document.body.classList.remove('sy-print-week');
        });
        box.hidden = false;
        show();
    });
})();
