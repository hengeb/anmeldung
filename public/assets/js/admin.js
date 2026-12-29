'use strict';

document.addEventListener('change', ({ target }) => {
    const name = target.dataset?.checkAll;
    if (name) {
        for (const box of document.querySelectorAll(`input[type=checkbox][name="${CSS.escape(name)}[]"]`)) {
            box.checked = target.checked;
        }
    }
});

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

    textarea.replaceWith(input, editor);
    document.getElementById('html-label').addEventListener('click', () => editor.focus());
});
