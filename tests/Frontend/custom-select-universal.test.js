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

        document.dispatchEvent(new Event('htmx:after:swap'));

        const dynamicSelect = document.getElementById('dynamic-select');
        expect(dynamicSelect.classList.contains('custom-select-native-hidden')).toBe(true);
        expect(dynamicSelect.previousElementSibling.classList.contains('custom-select-container')).toBe(true);
    });

    it('adds custom-select--dropup when space below trigger is smaller than dropdown height', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;
        const trigger = container.querySelector('[data-select-trigger]');

        trigger.getBoundingClientRect = () => ({
            top: 700,
            bottom: 742,
            left: 50,
            right: 250,
            width: 200,
            height: 42,
        });

        trigger.click();

        expect(container.classList.contains('custom-select-open')).toBe(true);
        expect(container.classList.contains('custom-select--dropup')).toBe(true);
    });

    it('scrolls only options list when navigating options via keyboard', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;
        const trigger = container.querySelector('[data-select-trigger]');
        const list = container.querySelector('[data-select-options-list]');

        list.scrollTop = 0;
        Object.defineProperty(list, 'clientHeight', { value: 100, configurable: true });

        const options = container.querySelectorAll('[data-select-option]');
        const lastOption = options[options.length - 1];
        Object.defineProperty(lastOption, 'offsetTop', { value: 180, configurable: true });
        Object.defineProperty(lastOption, 'offsetHeight', { value: 30, configurable: true });

        trigger.click();

        const downArrowEvent = new KeyboardEvent('keydown', { key: 'End', bubbles: true });
        container.dispatchEvent(downArrowEvent);

        expect(list.scrollTop).toBeGreaterThanOrEqual(110);
    });

    it('renders search wrapper structure with search icon and proper classes', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;
        const searchWrap = container.querySelector('.custom-select-search-wrap');
        expect(searchWrap).not.toBeNull();

        const searchInner = searchWrap.querySelector('.custom-select-search-wrap__inner');
        expect(searchInner).not.toBeNull();

        const searchIcon = searchInner.querySelector('.custom-select-search-wrap__icon');
        expect(searchIcon).not.toBeNull();

        const searchInput = searchInner.querySelector('.custom-select-search');
        expect(searchInput).not.toBeNull();
        expect(searchInput.getAttribute('placeholder')).toBe('Arayın...');
    });

    it('manages is-selected class on checkmark elements only for active options', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;

        const options = container.querySelectorAll('[data-select-option]');
        expect(options.length).toBe(4);

        const firstCheck = options[0].querySelector('.custom-select-check');
        expect(firstCheck).not.toBeNull();
        expect(firstCheck.classList.contains('is-selected')).toBe(true);

        const secondCheck = options[1].querySelector('.custom-select-check');
        expect(secondCheck).not.toBeNull();
        expect(secondCheck.classList.contains('is-selected')).toBe(false);

        options[1].click();

        expect(firstCheck.classList.contains('is-selected')).toBe(false);
        expect(secondCheck.classList.contains('is-selected')).toBe(true);
    });

    it('renders search clear button and clears search input on click', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;
        const searchInput = container.querySelector('[data-select-search]');
        const clearBtn = container.querySelector('[data-select-search-clear]');
        expect(searchInput).not.toBeNull();
        expect(clearBtn).not.toBeNull();
        expect(clearBtn.classList.contains('hidden')).toBe(true);

        searchInput.value = 'tartısma';
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));

        expect(clearBtn.classList.contains('hidden')).toBe(false);

        clearBtn.click();

        expect(searchInput.value).toBe('');
        expect(clearBtn.classList.contains('hidden')).toBe(true);

        const visibleOptions = Array.from(container.querySelectorAll('[data-select-option]'))
            .filter(opt => !opt.classList.contains('custom-select-option-hidden'));
        expect(visibleOptions.length).toBe(4);
    });

    it('sets custom-select-parent-open and body has-custom-select-open when opened and cleans up when closed', () => {
        const nativeSelect = document.getElementById('single-cat');
        const container = nativeSelect.previousElementSibling;
        const trigger = container.querySelector('[data-select-trigger]');

        trigger.click();

        expect(container.classList.contains('custom-select-open')).toBe(true);
        expect(document.body.classList.contains('has-custom-select-open')).toBe(true);
        expect(document.getElementById('test-form').classList.contains('custom-select-parent-open')).toBe(true);

        trigger.click();

        expect(container.classList.contains('custom-select-open')).toBe(false);
        expect(document.body.classList.contains('has-custom-select-open')).toBe(false);
        expect(document.getElementById('test-form').classList.contains('custom-select-parent-open')).toBe(false);
    });
});
