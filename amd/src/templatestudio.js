// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Template studio: one-click component and placeholder insert, with a live preview.
 *
 * @module     mod_coursekit/templatestudio
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Start the studio.
 *
 * @param {string} editorId Id of the editor textarea.
 * @param {Object} samples Sample placeholder values for the preview.
 */
export const init = (editorId, samples) => {
    const panel = document.querySelector('[data-coursekit-studio]');
    const textarea = document.getElementById(editorId);
    if (!panel || !textarea) {
        return;
    }
    const preview = panel.querySelector('[data-coursekit-studiopreview]');

    const getEditor = () => (window.tinymce ? window.tinymce.get(editorId) : null);
    const getHtml = () => {
        const editor = getEditor();
        return editor ? editor.getContent() : textarea.value;
    };

    const render = () => {
        let html = getHtml();
        Object.keys(samples).forEach((key) => {
            html = html.split('{' + key + '}').join(samples[key]);
        });
        const doc = new DOMParser().parseFromString(html, 'text/html');
        doc.querySelectorAll('script, style, iframe, object, embed, form').forEach((node) => node.remove());
        doc.querySelectorAll('*').forEach((element) => {
            Array.from(element.attributes).forEach((attribute) => {
                if (attribute.name.toLowerCase().startsWith('on')) {
                    element.removeAttribute(attribute.name);
                }
            });
        });
        preview.replaceChildren(...Array.from(doc.body.childNodes));
        panel.querySelector('[data-coursekit-studioempty]').hidden = preview.textContent.trim() !== '';
    };

    let timer = null;
    const queueRender = () => {
        clearTimeout(timer);
        timer = setTimeout(render, 250);
    };

    const insert = (html) => {
        const editor = getEditor();
        if (editor) {
            editor.focus();
            editor.insertContent(html);
            editor.fire('change');
        } else {
            const start = textarea.selectionStart || textarea.value.length;
            textarea.value = textarea.value.slice(0, start) + html + textarea.value.slice(textarea.selectionEnd || start);
            textarea.dispatchEvent(new Event('change'));
        }
        queueRender();
    };

    panel.querySelectorAll('[data-coursekit-insert]').forEach((button) => {
        button.addEventListener('click', () => {
            const snippet = panel.querySelector('template[data-coursekit-snippet="' + button.dataset.coursekitInsert + '"]');
            if (snippet) {
                insert(snippet.innerHTML.trim() + '<p></p>');
            }
        });
    });
    panel.querySelectorAll('[data-coursekit-placeholder]').forEach((button) => {
        button.addEventListener('click', () => insert('{' + button.dataset.coursekitPlaceholder + '}'));
    });

    textarea.addEventListener('input', queueRender);
    textarea.addEventListener('change', queueRender);
    let tries = 0;
    const attach = () => {
        const editor = getEditor();
        if (editor) {
            editor.on('input change keyup undo redo SetContent', queueRender);
            render();
        } else if (tries++ < 40) {
            setTimeout(attach, 250);
        }
    };
    render();
    attach();
};
