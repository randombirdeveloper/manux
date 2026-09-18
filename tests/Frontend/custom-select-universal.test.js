import { describe, it, expect, beforeEach } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('universal custom select conversion and behavior', () => {
    const rawScript = fs.readFileSync(
        path.resolve(__dirname, '../../resources/assets/js/admin-custom-select.js'),
        'utf-8'
    );

    beforeEach(() => {
        document.head.innerHTML = `
            <meta data-swal-config
                  data-select-placeholder="Seçiniz..."
                  data-select-search-placeholder="Arayın..."
                  data-no-options="Sonuç bulunamadı">
        `;
        document.body.innerHTML = `
            <form id="test-form">
                <select id="single-cat" name="category_id">
                    <option value="1">Genel Tartışma</option>
                    <option value="2">Yazılım Geliştirme</option>
                    <option value="3">Oyun Dünyası</option>
                    <option value="4">Donanım & Teknoloji</option>
                </select>

                <select id="multi-tags" name="tags[]" multiple>
                    <option value="php" selected>PHP</option>
                    <option value="javascript">JavaScript</option>
                    <option value="css" selected>CSS</option>
                </select>
            </form>
        `;

        const scriptEl = document.createElement('script');
        scriptEl.textContent = rawScript;
        document.body.appendChild(scriptEl);
        document.dispatchEvent(new Event('DOMContentLoaded'));
    });

    it('converts native single select into custom select container with search', () => {
        const nativeSelect = document.getElementById('single-cat');
        expect(nativeSelect).not.toBeNull();
        expect(nativeSelect.classList.contains('custom-select-native-hidden')).toBe(true);

        const container = nativeSelect.previousElementSibling;
        expect(container).not.toBeNull();
        expect(container.classList.contains('custom-select-container')).toBe(true);
        expect(container.dataset.selectMultiple).toBe('false');
        expect(container.dataset.selectSearchable).toBe('true');

        const trigger = container.querySelector('[data-select-trigger]');
        expect(trigger).not.toBeNull();
        expect(trigger.textContent).toContain('Genel Tartışma');

        const search = container.querySelector('[data-select-search]');
        expect(search).not.toBeNull();
    });

    it('converts multiple select into custom select with tags and tag-remove support', () => {
        const nativeSelect = document.getElementById('multi-tags');
        expect(nativeSelect).not.toBeNull();

        const container = nativeSelect.previousElementSibling;
        expect(container).not.toBeNull();
        expect(container.dataset.selectMultiple).toBe('true');

        const tags = container.querySelectorAll('.custom-select-tag');
        expect(tags.length).toBe(2);
        expect(container.textContent).toContain('PHP');
        expect(container.textContent).toContain('CSS');

        const removeBtn = container.querySelector('[data-tag-remove="php"]');
        expect(removeBtn).not.toBeNull();
        removeBtn.click();

        const remainingTags = container.querySelectorAll('.custom-select-tag');
        expect(remainingTags.length).toBe(1);
        const trigger = container.querySelector('[data-select-trigger]');
        expect(trigger.textContent).not.toContain('PHP');
        expect(trigger.textContent).toContain('CSS');
    });

    it('syncs option selection back to native select and hidden inputs', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;

        let changeFired = false;
        nativeSelect.addEventListener('change', () => {
            changeFired = true;
        });

        const optionToClick = container.querySelector('[data-option-value="2"]');
        expect(optionToClick).not.toBeNull();
        optionToClick.click();

        const hiddenInput = container.querySelector('input[type="hidden"][name="category_id"]');
        expect(hiddenInput).not.toBeNull();
        expect(hiddenInput.value).toBe('2');

        const trigger = container.querySelector('[data-select-trigger]');
        expect(trigger.textContent).toContain('Yazılım Geliştirme');
        expect(changeFired).toBe(true);
    });

    it('filters options with turkish character normalization', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;
        const searchInput = container.querySelector('[data-select-search]');
        expect(searchInput).not.toBeNull();

        searchInput.value = 'tartısma';
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));

        const visibleOptions = Array.from(container.querySelectorAll('[data-select-option]'))
            .filter(opt => !opt.classList.contains('custom-select-option-hidden'));

        expect(visibleOptions.length).toBe(1);
        expect(visibleOptions[0].dataset.optionLabel).toBe('Genel Tartışma');
    });

    it('converts dynamically injected select elements via htmx event', () => {
        const dynamicDiv = document.createElement('div');
        dynamicDiv.innerHTML = `
            <select id="dynamic-select" name="theme_choice">
                <option value="dark">Dark Theme</option>
                <option value="light">Light Theme</option>
            </select>
        `;
        document.getElementById('test-form').appendChild(dynamicDiv);

        document.dispatchEvent(new Event('htmx:afterSwap'));

        const dynamicSelect = document.getElementById('dynamic-select');
        expect(dynamicSelect.classList.contains('custom-select-native-hidden')).toBe(true);
        expect(dynamicSelect.previousElementSibling.classList.contains('custom-select-container')).toBe(true);
    });
});
