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
 * WCAG relative luminance.
 *
 * @param {number[]} rgb
 * @returns {number}
 */
const luminance = (rgb) => {
    const c = rgb.map((v) => {
        const s = v / 255;
        return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
};

/**
 * WCAG contrast ratio.
 *
 * @param {number[]} a
 * @param {number[]} b
 * @returns {number}
 */
const contrast = (a, b) => {
    const la = luminance(a);
    const lb = luminance(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
};

/**
 * The accent, or the nearest shade that reaches 4.5:1 on the background (same rule as the server).
 *
 * @param {string} hex
 * @param {number[]} background
 * @returns {string}
 */
const readableShade = (hex, background) => {
    const rgb = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
    if (contrast(rgb, background) >= 4.5) {
        return hex;
    }
    const towards = luminance(background) > 0.5 ? 0 : 255;
    for (let step = 1; step <= 20; step++) {
        const shade = rgb.map((c) => Math.round(c + (towards - c) * step / 20));
        if (contrast(shade, background) >= 4.5) {
            return '#' + shade.map((c) => c.toString(16).padStart(2, '0')).join('');
        }
    }
    return towards ? '#ffffff' : '#000000';
};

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

    const contrastNote = form.querySelector('[data-coursekit-contrast]');
    const setAccent = (hex) => {
        canvas.style.setProperty('--ck-accent', hex);
        canvas.style.setProperty('--ck-accent-rgb', toRgb(hex));
        const light = readableShade(hex, [255, 255, 255]);
        canvas.style.setProperty('--ck-accent-text', light);
        canvas.style.setProperty('--ck-accent-text-dark', readableShade(hex, [29, 33, 37]));
        if (contrastNote) {
            contrastNote.hidden = light.toLowerCase() === hex.toLowerCase();
        }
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
