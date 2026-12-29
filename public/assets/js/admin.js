'use strict';

// Dialogs open with the command attribute of their buttons. This is only for browsers that do not know it yet.
if (!('command' in HTMLButtonElement.prototype)) {
    document.addEventListener('click', ({ target }) => {
        const button = target.closest('button[commandfor]');
        const dialog = button && document.getElementById(button.getAttribute('commandfor'));
        if (dialog) {
            button.getAttribute('command') === 'show-modal' ? dialog.showModal() : dialog.close();
        }
    });
}

// The server marks a dialog with errors as open. Here it becomes modal.
const failed = document.querySelector('dialog[open]');
if (failed) {
    failed.removeAttribute('open');
    failed.showModal();
    failed.querySelector('[aria-invalid=true]')?.focus();
}

// Filter of the slot list. It is kept in this tab only and forgotten at logout, because it may contain names.
const filter = document.querySelector('form[data-filter]');
if (!document.querySelector('.site-header')) {
    sessionStorage.removeItem('filter');
}
if (filter) {
    const normalize = (text) => text.toLocaleLowerCase('de').replace(/\s+/g, ' ').trim();
    const rows = [...document.querySelectorAll('section[data-day] tbody[data-id]')].map((row) => ({
        row,
        section: row.closest('section'),
        text: normalize([...row.querySelectorAll('td:not(.row-actions)')].map((cell) => cell.textContent).join(' ')),
    }));
    const count = document.querySelector('[data-shown-count]');

    const apply = () => {
        const values = Object.fromEntries(new FormData(filter));
        sessionStorage.setItem('filter', JSON.stringify(values));
        const { tag, typ, status, q, alle } = values;
        const words = normalize(q).split(' ');
        const sections = new Set();
        let shown = 0;
        for (const { row, section, text } of rows) {
            const { day, past } = section.dataset;
            const isShown = (tag ? day === tag : alle || past === undefined)
                && (!typ || row.dataset.types.includes(` ${typ} `))
                && (!status || row.dataset.status.split(' ').includes(status))
                && words.every((word) => text.includes(word));
            row.hidden = !isShown;
            if (isShown) {
                shown++;
                sections.add(section);
            } else {
                row.querySelector('.pick input').checked = false; // nobody should change what they do not see
            }
        }
        for (const section of document.querySelectorAll('section[data-day]')) {
            section.hidden = !sections.has(section);
        }
        if (count) {
            count.textContent = shown === 0 ? 'Keine passenden Termine.' : shown === 1 ? '1 Termin' : `${shown} Termine`;
        }
        document.dispatchEvent(new Event('change')); // updates the selection bar
    };

    for (const [name, value] of Object.entries(JSON.parse(sessionStorage.getItem('filter') ?? '{}'))) {
        const field = filter.elements[name];
        if (field?.type === 'checkbox') {
            field.checked = true;
        } else if (field) {
            field.value = value;
            if (field.selectedIndex === -1) {
                field.value = ''; // e.g. the last slot of this day was deleted
            }
        }
    }
    apply();
    filter.addEventListener('input', apply);
    filter.addEventListener('reset', () => setTimeout(apply));
    document.addEventListener('formdata', ({ target, formData }) => {
        if (target.matches('[data-shown]')) {
            formData.set('ids', rows.filter(({ row }) => !row.hidden).map(({ row }) => row.dataset.id).join());
        }
    });
    // New slots should be visible, whatever was filtered before.
    document.querySelector('#create-dialog form').addEventListener('submit', () => sessionStorage.removeItem('filter'));
}

// Selection of slots: click a slot, or drag over several with the mouse. The bar appears from two slots on.
const boxes = [...document.querySelectorAll('.pick input[type=checkbox]')];
if (boxes.length > 0) {
    const bar = document.querySelector('.selection-bar');
    const visible = () => boxes.filter((box) => !box.closest('tbody').hidden);
    const boxOf = (element) => element.closest('tbody')?.querySelector('.pick input[type=checkbox]');
    const update = () => {
        const count = boxes.filter((box) => box.checked).length;
        bar.hidden = count < 2;
        for (const element of document.querySelectorAll('[data-selection-count]')) {
            element.textContent = count;
        }
    };
    let drag = null;

    /** Selects or deselects everything between the first row and the one at the pointer. */
    const dragTo = (element) => {
        const end = element ? drag.boxes.indexOf(boxOf(element)) : -1;
        if (end < 0 || (end === drag.start && !drag.moved)) {
            return;
        }
        drag.moved = true;
        const [from, to] = [Math.min(drag.start, end), Math.max(drag.start, end)];
        drag.boxes.forEach((box, index) => {
            box.checked = index >= from && index <= to ? drag.value : drag.before[index];
        });
        update();
    };
    /** Scrolls while the pointer is held at the upper or lower edge. */
    const scroll = () => {
        if (!drag?.active) {
            return;
        }
        const bottom = bar.hidden ? innerHeight : bar.getBoundingClientRect().top;
        const step = drag.y < 40 ? -10 : drag.y > bottom - 40 ? 10 : 0;
        if (drag.moved && step !== 0) {
            scrollBy(0, step);
            dragTo(document.elementFromPoint(drag.x, Math.max(5, Math.min(drag.y, bottom - 5))));
        }
        requestAnimationFrame(scroll);
    };

    document.addEventListener('pointerdown', ({ target, pointerType, button, clientX: x, clientY: y }) => {
        const shown = visible();
        const start = pointerType !== 'touch' && button === 0 && target.closest('.pick') ? shown.indexOf(boxOf(target)) : -1;
        drag = null;
        if (start >= 0) {
            drag = {
                start, x, y, active: true, moved: false, boxes: shown,
                value: !shown[start].checked,
                before: shown.map((box) => box.checked),
            };
            scroll();
        }
    });
    document.addEventListener('pointermove', ({ target, buttons, clientX: x, clientY: y }) => {
        if (drag?.active) {
            Object.assign(drag, { x, y, active: (buttons & 1) === 1 });
            if (drag.active && target instanceof Element) {
                dragTo(target);
            }
        }
    });
    for (const type of ['pointerup', 'pointercancel']) {
        document.addEventListener(type, () => {
            if (drag) {
                drag.active = false;
            }
        });
    }
    document.addEventListener('click', (event) => {
        const { target } = event;
        const wasDragged = drag?.moved && event.detail > 0;
        drag = null;
        const all = target.closest('[data-select]')?.dataset.select;
        if (all) {
            visible().forEach((box) => { box.checked = all === 'all'; });
            update();
        } else if (wasDragged) {
            event.preventDefault(); // otherwise the checkbox would toggle once more
        } else if (!target.closest('a, button, input')) {
            const cell = target.closest('td');
            const box = cell && boxOf(cell);
            // Text of the booking can still be marked and copied.
            if (box && !cell.querySelector('a, button') && (cell.matches('.pick') || getSelection().isCollapsed)) {
                box.checked = !box.checked;
                update();
            }
        }
    });
    document.addEventListener('change', update);
    window.addEventListener('pageshow', update); // browsers may restore the checkboxes
    document.addEventListener('formdata', ({ target, formData }) => {
        if (target.matches('[data-selection]')) {
            boxes.filter((box) => box.checked).forEach((box) => formData.append('ids[]', box.value));
        }
    });
}

// Deferred scripts further down the page (Trix) have run by the time of DOMContentLoaded.
document.addEventListener('DOMContentLoaded', () => {
    const textarea = document.querySelector('textarea[data-editor]');
    if (!textarea || !window.Trix) {
        return;
    }

    const { config } = window.Trix;
    Object.assign(config.lang, {
        bold: 'Fett', link: 'Link', unlink: 'Entfernen', bullets: 'Aufzählung', numbers: 'Nummerierte Liste',
        undo: 'Rückgängig', redo: 'Wiederholen', urlPlaceholder: 'Adresse eingeben, z. B. https://…',
    });
    const lang = config.lang;
    const button = (icon, label, data) => `<button type="button" class="trix-button trix-button--icon trix-button--icon-${icon}" ${data} title="${label}" tabindex="-1">${label}</button>`;
    const group = (...buttons) => `<span class="trix-button-group">${buttons.join('')}</span>`;
    config.toolbar.getDefaultHTML = () => `
        <div class="trix-button-row">
            ${group(
                button('bold', lang.bold, 'data-trix-attribute="bold" data-trix-key="b"'),
                button('link', lang.link, 'data-trix-attribute="href" data-trix-action="link" data-trix-key="k"'),
            )}
            ${group(
                button('bullet-list', lang.bullets, 'data-trix-attribute="bullet"'),
                button('number-list', lang.numbers, 'data-trix-attribute="number"'),
            )}
            ${group(
                button('undo', lang.undo, 'data-trix-action="undo" data-trix-key="z"'),
                button('redo', lang.redo, 'data-trix-action="redo" data-trix-key="shift+z"'),
            )}
        </div>
        <div class="trix-dialogs" data-trix-dialogs>
            <div class="trix-dialog trix-dialog--link" data-trix-dialog="href" data-trix-dialog-attribute="href">
                <div class="trix-dialog__link-fields">
                    <input type="url" name="href" class="trix-input trix-input--dialog" placeholder="${lang.urlPlaceholder}" aria-label="${lang.link}" required data-trix-input>
                    <div class="trix-button-group">
                        <input type="button" class="trix-button trix-button--dialog" value="${lang.link}" data-trix-method="setAttribute">
                        <input type="button" class="trix-button trix-button--dialog" value="${lang.unlink}" data-trix-method="removeAttribute">
                    </div>
                </div>
            </div>
        </div>`;

    const input = document.createElement('input');
    input.type = 'hidden';
    input.id = 'html-value';
    input.name = textarea.name;
    // Trix knows no paragraphs. HtmlSanitizer turns the empty lines back into <p>.
    input.value = textarea.value.replace(/<\/p>\s*<p>/g, '<br><br>').replace(/<(\/?)p>/g, '<$1div>');

    const editor = document.createElement('trix-editor');
    editor.setAttribute('input', input.id);
    editor.setAttribute('aria-labelledby', 'html-label');
    editor.className = 'prose';
    editor.lang = textarea.lang;
    editor.dir = textarea.dir;
    editor.addEventListener('trix-file-accept', (event) => event.preventDefault());

    // Switching the language must not silently drop a changed text.
    let saved = null;
    editor.addEventListener('trix-initialize', () => { saved = input.value; });
    textarea.form.addEventListener('submit', () => { saved = null; });
    window.addEventListener('beforeunload', (event) => {
        if (saved !== null && input.value !== saved) {
            event.preventDefault();
        }
    });

    textarea.replaceWith(input, editor);
    document.getElementById('html-label').addEventListener('click', () => editor.focus());
});
