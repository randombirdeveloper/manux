(() => {
    const entries = new WeakMap();
    const allowedProperties = new Set([
        'background', 'background-color', 'border', 'border-color', 'border-radius', 'box-shadow', 'color', 'display', 'font-size', 'height', 'left', 'letter-spacing', 'min-height', 'opacity', 'outline', 'outline-offset', 'overflow', 'padding', 'pointer-events', 'position', 'text-align', 'top', 'transform', 'transition', 'vertical-align', 'will-change', 'width', 'z-index'
    ]);
    const valuePattern = /^[a-zA-Z0-9#(),.%\s+'"\-\/]+$/;
    let classCounter = 0;

    const getWritableStyleSheet = () => {
        for (const styleSheet of document.styleSheets) {
            try {
                const source = new URL(styleSheet.href || window.location.href, window.location.origin);
                if (source.origin === window.location.origin) {
                    void styleSheet.cssRules;
                    return styleSheet;
                }
            } catch {
                continue;
            }
        }

        return null;
    };

    const createDeclarations = (rules) => Object.entries(rules)
        .filter(([property, value]) => allowedProperties.has(property) && valuePattern.test(String(value)))
        .map(([property, value]) => `${property}:${String(value)}`)
        .join(';');

    const removeRule = (entry) => {
        const ruleIndex = Array.from(entry.styleSheet.cssRules).indexOf(entry.rule);
        if (ruleIndex >= 0) {
            entry.styleSheet.deleteRule(ruleIndex);
        }
    };

    const apply = (element, rules) => {
        if (!(element instanceof Element)) {
            return;
        }

        const declarations = createDeclarations(rules);
        if (declarations === '') {
            return;
        }

        const existingEntry = entries.get(element);
        const styleSheet = existingEntry?.styleSheet || getWritableStyleSheet();
        if (!styleSheet) {
            return;
        }

        if (existingEntry) {
            removeRule(existingEntry);
        }

        const className = existingEntry?.className || `csp-style-${++classCounter}`;
        const ruleIndex = styleSheet.insertRule(`.${className}{${declarations}}`, styleSheet.cssRules.length);
        entries.set(element, {
            className,
            rule: styleSheet.cssRules[ruleIndex],
            styleSheet
        });
        element.classList.add(className);
    };

    const clear = (element) => {
        const entry = entries.get(element);
        if (!entry) {
            return;
        }

        removeRule(entry);
        element.classList.remove(entry.className);
        entries.delete(element);
    };

    window.CspStyleRegistry = Object.freeze({ apply, clear });
})();
