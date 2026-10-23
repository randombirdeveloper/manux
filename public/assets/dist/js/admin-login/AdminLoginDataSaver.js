export class AdminLoginDataSaver {
    static DS_KEYS = ['off', 'low', 'medium', 'high']

    static getEffectiveLevel() {
        if (typeof window !== 'undefined' && window.DataSaver?.getEffectiveLevel) {
            return window.DataSaver.getEffectiveLevel()
        }
        let stored = null
        try {
            if (typeof localStorage !== 'undefined') {
                stored = localStorage.getItem('data_saver_level')
            }
        } catch {}
        if (['high', 'medium', 'low', 'off'].includes(stored)) return stored
        if (stored === 'auto' || (!stored && typeof navigator !== 'undefined' && navigator.connection?.saveData)) {
            return 'high'
        }
        return 'off'
    }

    static setLevel(lvl, onUpdate) {
        try {
            if (typeof localStorage !== 'undefined') {
                localStorage.setItem('data_saver_level', lvl)
            }
            if (typeof document !== 'undefined') {
                document.cookie = 'data_saver_level=' + encodeURIComponent(lvl) + '; path=/; max-age=31536000; SameSite=Lax'
            }
        } catch {}
        if (typeof onUpdate === 'function') {
            onUpdate(lvl)
        }
    }

    static init(drawer, onBackgroundUpdate) {
        if (!drawer) return
        const dsSlider = document.getElementById('datasaver-slider')
        const dsAuto = document.getElementById('datasaver-auto-check')
        const dsWrap = document.getElementById('datasaver-track-wrap')
        const dsBadge = document.getElementById('datasaver-badge')
        const dsFill = document.getElementById('datasaver-track-fill')

        const updateTrack = level => {
            const isAuto = level === 'auto'
            if (dsAuto) dsAuto.checked = isAuto
            if (dsWrap) dsWrap.classList.toggle('is-disabled', isAuto)
            const effLevel = isAuto ? AdminLoginDataSaver.getEffectiveLevel() : level
            const idx = Math.max(0, AdminLoginDataSaver.DS_KEYS.indexOf(effLevel))
            if (dsSlider && !isAuto) dsSlider.value = String(idx)
            if (dsFill) dsFill['style'].setProperty('width', ((idx / (AdminLoginDataSaver.DS_KEYS.length - 1)) * 100) + '%')
            drawer.querySelectorAll('.perf-slider-tick[data-ds-idx], [data-ds-key]').forEach(t => {
                const key = t.dataset.dsKey
                const active = key ? key === effLevel : Number.parseInt(t.dataset.dsIdx || '0', 10) === idx
                t.classList.toggle('active', active)
                if (active && dsBadge) {
                    dsBadge.textContent = isAuto ? (dsAuto?.closest('label')?.querySelector('.custom-checkbox-text')?.textContent.trim() || 'Auto') : (t.getAttribute('title') || t.textContent.trim())
                }
            })
        }

        const handleSetLevel = lvl => {
            AdminLoginDataSaver.setLevel(lvl, () => {
                updateTrack(lvl)
                if (typeof onBackgroundUpdate === 'function') {
                    onBackgroundUpdate()
                }
            })
        }

        let curDs = 'off'
        try {
            if (typeof localStorage !== 'undefined') {
                curDs = localStorage.getItem('data_saver_level') || 'off'
            }
        } catch {}
        updateTrack(curDs)

        if (dsSlider) {
            dsSlider.addEventListener('input', () => {
                if (dsAuto) dsAuto.checked = false
                handleSetLevel(AdminLoginDataSaver.DS_KEYS[Number.parseInt(dsSlider.value, 10)] || 'off')
            })
        }

        drawer.querySelectorAll('.perf-slider-tick[data-ds-idx], [data-ds-key]').forEach(t => {
            t.addEventListener('click', () => {
                if (dsAuto) dsAuto.checked = false
                const lvl = t.dataset.dsKey || AdminLoginDataSaver.DS_KEYS[Number.parseInt(t.dataset.dsIdx || '0', 10)] || 'off'
                handleSetLevel(lvl)
            })
        })

        if (dsAuto) {
            dsAuto.addEventListener('change', () => {
                handleSetLevel(dsAuto.checked ? 'auto' : (AdminLoginDataSaver.DS_KEYS[Number.parseInt(dsSlider ? dsSlider.value : '0', 10)] || 'off'))
            })
        }
    }
}
