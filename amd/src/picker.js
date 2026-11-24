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
 * Visual template picker for the activity settings form. The standard selects stay as the source of truth.
 *
 * @module     mod_coursekit/picker
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Hide the form row that holds a select.
 *
 * @param {HTMLElement} select
 */
const hideRow = (select) => {
    const row = select.closest('.fitem, .form-group');
    if (row) {
        row.classList.add('d-none');
    }
};

/**
 * Start the picker.
 */
export const init = () => {
    const picker = document.querySelector('[data-coursekit-templatepicker]');
    const templateSelect = document.getElementById('id_templateid');
    const modeSelect = document.getElementById('id_mode');
    if (!picker || !templateSelect || !modeSelect) {
        return;
    }
    hideRow(templateSelect);
    hideRow(modeSelect);

    const preview = picker.querySelector('[data-coursekit-pickerpreview]');
    const empty = picker.querySelector('[data-coursekit-pickerempty]');
    const modeCards = picker.querySelector('[data-coursekit-modecards]');

    const setSelect = (select, value) => {
        select.value = value;
        select.dispatchEvent(new Event('change', {bubbles: true}));
    };
    const showPreview = (id) => {
        const source = picker.querySelector('template[data-coursekit-previewfor="' + id + '"]');
        preview.replaceChildren();
        if (source) {
            preview.appendChild(source.content.cloneNode(true));
        }
        empty.hidden = !!source;
        modeCards.hidden = !source;
    };

    // A blank block has no template to follow, so it is always an editable copy. This also shows the editor.
    let forcedCopy = false;
    const syncBlankMode = () => {
        if (templateSelect.value === '0' && modeSelect.value !== '1') {
            setSelect(modeSelect, '1');
            forcedCopy = true;
        } else if (templateSelect.value !== '0' && forcedCopy) {
            setSelect(modeSelect, '0');
            forcedCopy = false;
        }
    };

    picker.querySelectorAll('input[name="coursekit_pick"]').forEach((input) => {
        input.addEventListener('change', () => {
            setSelect(templateSelect, input.value);
            showPreview(input.value);
            syncBlankMode();
            picker.querySelectorAll('input[name="coursekit_mode"]').forEach((mode) => {
                mode.checked = mode.value === modeSelect.value;
            });
        });
    });
    picker.querySelectorAll('input[name="coursekit_mode"]').forEach((input) => {
        input.checked = input.value === modeSelect.value;
        input.addEventListener('change', () => setSelect(modeSelect, input.value));
    });
    const current = picker.querySelector('input[name="coursekit_pick"][value="' + templateSelect.value + '"]');
    if (current) {
        current.checked = true;
    }
    showPreview(templateSelect.value);
    syncBlankMode();

    // Filter the template cards by name or description.
    const search = picker.querySelector('[data-coursekit-pickersearch]');
    if (search) {
        search.addEventListener('input', () => {
            const term = search.value.trim().toLowerCase();
            picker.querySelectorAll('[data-coursekit-pickergroup]').forEach((group) => {
                let shown = 0;
                group.querySelectorAll('[data-coursekit-pickercard]').forEach((card) => {
                    const match = term === '' || card.textContent.toLowerCase().includes(term);
                    card.hidden = !match;
                    shown += match ? 1 : 0;
                });
                group.hidden = shown === 0;
            });
        });
    }
};
