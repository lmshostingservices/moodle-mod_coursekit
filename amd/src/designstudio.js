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
 * Live preview for the Course Kit design studio.
 *
 * @module     mod_coursekit/designstudio
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Convert #rrggbb to "r, g, b".
 *
 * @param {string} hex
 * @returns {string}
 */
const toRgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(', ');

/**
 * Start the live preview.
 */
export const init = () => {
    const form = document.getElementById('coursekit-designstudio');
    if (!form) {
        return;
    }
    const canvas = form.querySelector('[data-coursekit-canvas]');
    const picker = form.querySelector('[data-coursekit-picker]');
    const custom = form.querySelector('[data-coursekit-custom]');
    const dirty = form.querySelector('[data-coursekit-dirty]');

    const setAccent = (hex) => {
        canvas.style.setProperty('--ck-accent', hex);
        canvas.style.setProperty('--ck-accent-rgb', toRgb(hex));
    };
    const markDirty = () => {
        if (dirty) {
            dirty.hidden = false;
        }
    };

    form.querySelectorAll('[data-coursekit-accent]').forEach((input) => {
        input.addEventListener('change', () => {
            setAccent(input.value);
            if (picker && input !== custom) {
                picker.value = input.value;
            }
            markDirty();
        });
    });
    if (picker) {
        picker.addEventListener('input', () => {
            custom.value = picker.value;
            custom.checked = true;
            setAccent(picker.value);
            markDirty();
        });
    }
    form.querySelectorAll('[data-coursekit-radius]').forEach((input) => {
        input.addEventListener('change', () => {
            canvas.style.setProperty('--ck-radius', input.dataset.coursekitRadius + 'px');
            markDirty();
        });
    });
    const copyButton = form.querySelector('[data-coursekit-copyprompt]');
    if (copyButton) {
        copyButton.addEventListener('click', async() => {
            const text = form.querySelector('[data-coursekit-prompttext]').value;
            try {
                await navigator.clipboard.writeText(text);
            } catch (e) {
                const area = form.querySelector('[data-coursekit-prompttext]');
                area.select();
                document.execCommand('copy');
            }
            form.querySelector('[data-coursekit-copied]').hidden = false;
        });
    }
    form.querySelectorAll('[data-coursekit-component]').forEach((input) => {
        input.addEventListener('change', () => {
            const item = canvas.querySelector('[data-coursekit-item="' + input.dataset.coursekitComponent + '"]');
            if (item) {
                item.hidden = !input.checked;
            }
            markDirty();
        });
    });
};
