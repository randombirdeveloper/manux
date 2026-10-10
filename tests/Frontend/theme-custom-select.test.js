import { describe, it, expect, beforeEach } from 'vitest';
import { initCustomSelects, convertNativeSelectsToCustomSelects, syncCustomSelect, closeAllCustomSelects, refreshCustomSelect } from '../../themes/default/assets/js/core/custom-select.js';

describe('theme core custom-select engine', () => {
    beforeEach(() => {
        document.head.innerHTML = `
            <meta data-swal-config
                  data-select-placeholder="Seçiniz..."
                  data-select-search-placeholder="Arayın..."
                  data-no-options="Sonuç bulunamadı">
        `;
        document.body.innerHTML = `
            <form id="theme-test-form">
                <select id="forum-cat-select" name="category_id">
                    <option value="1">Duyurular & Haberler</option>
                    <option value="2">Genel Sohbet</option>
                    <option value="3">Yazılım & Teknoloji</option>
                    <option value="4">Tasarım & UI/UX</option>
                </select>

                <select id="forum-tags-select" name="tags[]" multiple>
                    <option value="php" selected>PHP</option>
                    <option value="tailwind">Tailwind</option>
                    <option value="vite" selected>Vite</option>
                </select>
            </form>
        `;

        initCustomSelects(document);
    });

    it('converts single select with full search functionality', () => {
        const nativeSelect = document.getElementById('forum-cat-select');
        expect(nativeSelect.classList.contains('custom-select-native-hidden')).toBe(true);

        const container = nativeSelect.previousElementSibling;
        expect(container).not.toBeNull();
        expect(container.dataset.selectSearchable).toBe('true');

        const trigger = container.querySelector('[data-select-trigger]');
        expect(trigger.textContent).toContain('Duyurular & Haberler');

        const searchInput = container.querySelector('[data-select-search]');
        expect(searchInput).not.toBeNull();
        expect(searchInput.getAttribute('placeholder')).toBe('Arayın...');

        searchInput.value = 'yazılım';
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));

        const visibleOptions = Array.from(container.querySelectorAll('[data-select-option]'))
            .filter(opt => !opt.classList.contains('custom-select-option-hidden'));
        expect(visibleOptions.length).toBe(1);
        expect(visibleOptions[0].dataset.optionLabel).toBe('Yazılım & Teknoloji');
    });

    it('handles multiple selection with tags', () => {
        const nativeSelect = document.getElementById('forum-tags-select');
        const container = nativeSelect.previousElementSibling;
        expect(container.dataset.selectMultiple).toBe('true');

        const tags = container.querySelectorAll('.custom-select-tag');
        expect(tags.length).toBe(2);
        expect(container.textContent).toContain('PHP');
        expect(container.textContent).toContain('Vite');
    });

    it('supports dynamic select injection via mutation observer', async () => {
        const dynamicDiv = document.createElement('div');
        dynamicDiv.innerHTML = `
            <select id="ajax-select" name="prefix_id">
                <option value="1">Rehber</option>
                <option value="2">Soru</option>
            </select>
        `;
        document.getElementById('theme-test-form').appendChild(dynamicDiv);

        convertNativeSelectsToCustomSelects(dynamicDiv);

        const ajaxSelect = document.getElementById('ajax-select');
        expect(ajaxSelect.classList.contains('custom-select-native-hidden')).toBe(true);
        expect(ajaxSelect.previousElementSibling.classList.contains('custom-select-container')).toBe(true);
    });

    it('protects modal from custom-select-parent-open and applies has-custom-select-open', () => {
        const modalDiv = document.createElement('div');
        modalDiv.className = 'profile-mod-modal';
        modalDiv.setAttribute('role', 'dialog');
        modalDiv.innerHTML = `
            <div class="profile-mod-modal__body">
                <select id="modal-role-select" class="profile-mod-field__select input-with-icon">
                    <option value="1">Admin</option>
                    <option value="2">Moderator</option>
                </select>
            </div>
        `;
        document.body.appendChild(modalDiv);
        convertNativeSelectsToCustomSelects(modalDiv);

        const select = document.getElementById('modal-role-select');
        const container = select.previousElementSibling;
        expect(container.classList.contains('profile-mod-field__select')).toBe(false);
        expect(container.classList.contains('input-with-icon')).toBe(false);

        const trigger = container.querySelector('[data-select-trigger]');
        trigger.click();

        expect(modalDiv.classList.contains('has-custom-select-open')).toBe(true);
        expect(modalDiv.classList.contains('custom-select-parent-open')).toBe(false);

        const modalBody = modalDiv.querySelector('.profile-mod-modal__body');
        expect(modalBody.classList.contains('has-custom-select-open')).toBe(true);

        trigger.click();
        expect(modalDiv.classList.contains('has-custom-select-open')).toBe(false);
        expect(modalBody.classList.contains('has-custom-select-open')).toBe(false);
    });

    it('dynamically refreshes options when new options are appended to native select', async () => {
        const dynamicSelect = document.createElement('select');
        dynamicSelect.id = 'dynamic-roles';
        dynamicSelect.innerHTML = `<option value="">Select role</option>`;
        document.body.appendChild(dynamicSelect);
        convertNativeSelectsToCustomSelects(document.body);

        const container = dynamicSelect.previousElementSibling;
        expect(container.querySelectorAll('[data-select-option]').length).toBe(1);

        const newOpt = document.createElement('option');
        newOpt.value = '99';
        newOpt.textContent = 'Super Admin';
        dynamicSelect.appendChild(newOpt);

        refreshCustomSelect(dynamicSelect);

        const options = container.querySelectorAll('[data-select-option]');
        expect(options.length).toBe(2);
        expect(options[1].dataset.optionValue).toBe('99');
        expect(options[1].textContent).toContain('Super Admin');
    });
});
