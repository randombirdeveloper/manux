(() => {
    const form = document.getElementById('login-appearance-form')
    const iframe = document.getElementById('login-preview-iframe')
    const resetBtn = document.getElementById('reset-defaults-btn')
    const fileInput = document.getElementById('poster-file-input')
    const uploadArea = document.getElementById('poster-upload-area')
    const posterGrid = document.getElementById('poster-items-grid')
    const activeCountBadge = document.getElementById('active-posters-count')

    const getIframeWindow = () => (iframe instanceof HTMLIFrameElement ? iframe.contentWindow : null)

    const getFormDataConfig = () => {
        if (!form) return {}
        const fd = new FormData(form)
        const activePosters = []
        if (posterGrid) {
            posterGrid.querySelectorAll('input[type="checkbox"][name="active_posters[]"]:checked').forEach(cb => {
                if (cb.value) activePosters.push(cb.value)
            })
        }
        return {
            theme_mode: fd.get('theme_mode') || 'dark',
            theme_accent: fd.get('theme_accent') || 'crimson',
            card_width: Number.parseInt(fd.get('card_width') || '448', 10),
            card_surface: fd.get('card_surface') || 'light_glass',
            card_corners: fd.get('card_corners') || 'rounded',
            background_type: fd.get('background_type') || 'moving_posters',
            overlay_opacity: Number.parseInt(fd.get('overlay_opacity') || '82', 10) / 100,
            animation_speed: fd.get('animation_speed') || 'slow',
            sakura_enabled: form.querySelector('input[name="sakura_enabled"]')?.checked ?? true,
            active_posters: activePosters,
        }
    }

    const syncPreview = () => {
        const win = getIframeWindow()
        if (win) win.postMessage({ type: 'admin_login_preview_update', config: getFormDataConfig() }, '*')
    }

    const updateSliderLabels = () => {
        const wSlider = document.getElementById('input-card-width')
        const wVal = document.getElementById('val-card-width')
        if (wSlider && wVal) wVal.textContent = wSlider.value
        const oSlider = document.getElementById('input-overlay-opacity')
        const oVal = document.getElementById('val-overlay-opacity')
        if (oSlider && oVal) oVal.textContent = oSlider.value
    }

    const updateActiveCount = () => {
        if (!posterGrid || !activeCountBadge) return
        const checked = posterGrid.querySelectorAll('input[type="checkbox"][name="active_posters[]"]:checked')
        activeCountBadge.textContent = `${checked.length}/24`
    }

    const showSwal = (type, title, text) => {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({ icon: type, title, text, confirmButtonColor: '#eb1536' })
        }
    }

    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || form?.querySelector('input[name="_token"]')?.value || ''

    document.querySelectorAll('[data-tab-target]').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.tabTarget
            document.querySelectorAll('[data-tab-target]').forEach(b => {
                b.classList.remove('active', 'border-brand-600', 'text-white')
                b.classList.add('border-transparent', 'text-dark-muted')
            })
            btn.classList.add('active', 'border-brand-600', 'text-white')
            btn.classList.remove('border-transparent', 'text-dark-muted')
            document.querySelectorAll('.appearance-tab-content').forEach(p => p.classList.add('hidden'))
            const targetPanel = document.getElementById(targetId)
            if (targetPanel) targetPanel.classList.remove('hidden')
        })
    })

    const previewContainer = document.getElementById('preview-iframe-wrapper')
    const btnDesktop = document.getElementById('preview-btn-desktop')
    const btnMobile = document.getElementById('preview-btn-mobile')

    if (btnDesktop && btnMobile && previewContainer) {
        btnDesktop.addEventListener('click', () => {
            previewContainer.classList.remove('is-mobile-preview')
            btnDesktop.classList.add('bg-brand-600', 'text-white')
            btnDesktop.classList.remove('bg-dark-surface', 'text-dark-muted')
            btnMobile.classList.remove('bg-brand-600', 'text-white')
            btnMobile.classList.add('bg-dark-surface', 'text-dark-muted')
        })
        btnMobile.addEventListener('click', () => {
            previewContainer.classList.add('is-mobile-preview')
            btnMobile.classList.add('bg-brand-600', 'text-white')
            btnMobile.classList.remove('bg-dark-surface', 'text-dark-muted')
            btnDesktop.classList.remove('bg-brand-600', 'text-white')
            btnDesktop.classList.add('bg-dark-surface', 'text-dark-muted')
        })
    }

    if (form) {
        const onInput = () => { updateSliderLabels(); syncPreview() }
        form.addEventListener('input', onInput)
        form.addEventListener('change', onInput)
        form.addEventListener('submit', async (e) => {
            e.preventDefault()
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                    body: JSON.stringify(getFormDataConfig())
                })
                const data = await res.json()
                showSwal(data.success ? 'success' : 'error', data.message || '', '')
            } catch {
                showSwal('error', 'Error', '')
            }
        })
    }

    if (iframe) iframe.addEventListener('load', () => syncPreview())

    if (posterGrid) {
        posterGrid.addEventListener('change', (e) => {
            const target = e.target
            if (target && target.matches('input[type="checkbox"][name="active_posters[]"]')) {
                const checked = posterGrid.querySelectorAll('input[type="checkbox"][name="active_posters[]"]:checked')
                if (checked.length > 24) {
                    target.checked = false
                    showSwal('warning', form?.dataset?.msgMaxPosters || '', '')
                }
                updateActiveCount()
                syncPreview()
            }
        })

        posterGrid.addEventListener('click', async (e) => {
            const btn = e.target.closest('.delete-poster-btn')
            if (!btn) return
            const url = btn.dataset.posterUrl
            const deleteEndpoint = form?.dataset?.deleteUrl || ''
            const confirmMsg = form?.dataset?.msgConfirmDelete || ''

            if (window.Swal && typeof window.Swal.fire === 'function') {
                const result = await window.Swal.fire({
                    title: confirmMsg,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#eb1536',
                    cancelButtonColor: '#374151',
                    confirmButtonText: btn.dataset.confirmBtn || '',
                    cancelButtonText: btn.dataset.cancelBtn || ''
                })
                if (!result.isConfirmed) return
            }

            try {
                const res = await fetch(deleteEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                    body: JSON.stringify({ url })
                })
                const data = await res.json()
                if (data.success) {
                    const card = btn.closest('.poster-item-card')
                    if (card) card.remove()
                    updateActiveCount()
                    syncPreview()
                    showSwal('success', data.message || '', '')
                } else {
                    showSwal('error', data.message || '', '')
                }
            } catch {
                showSwal('error', form?.dataset?.msgError || '', '')
            }
        })
    }

    const appendPosterNode = (url) => {
        if (!posterGrid) return
        const count = posterGrid.querySelectorAll('input[type="checkbox"][name="active_posters[]"]:checked').length
        const card = document.createElement('div')
        card.className = 'poster-item-card relative group rounded-xl overflow-hidden border border-dark-border bg-dark-bg/60 p-2 flex flex-col gap-2'

        const thumb = document.createElement('div')
        thumb.className = 'relative aspect-[2/3] w-full rounded-lg overflow-hidden bg-dark-surface'

        const img = document.createElement('img')
        img.src = url
        img.alt = ''
        img.className = 'w-full h-full object-cover'

        const tag = document.createElement('span')
        tag.className = 'absolute top-1.5 left-1.5 px-1.5 py-0.5 text-[10px] font-semibold bg-brand-600 text-white rounded'
        tag.textContent = form?.dataset?.labelUser || ''

        const delBtn = document.createElement('button')
        delBtn.type = 'button'
        delBtn.className = 'delete-poster-btn absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-rose-600/90 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity'
        delBtn.dataset.posterUrl = url

        const icon = document.createElement('i')
        icon.className = 'fa-solid fa-trash text-[10px]'
        delBtn.appendChild(icon)

        thumb.appendChild(img)
        thumb.appendChild(tag)
        thumb.appendChild(delBtn)

        const label = document.createElement('label')
        label.className = 'flex items-center justify-between text-xs text-dark-muted cursor-pointer select-none'

        const span = document.createElement('span')
        span.textContent = form?.dataset?.labelActive || ''

        const input = document.createElement('input')
        input.type = 'checkbox'
        input.name = 'active_posters[]'
        input.value = url
        if (count < 24) input.checked = true
        input.className = 'custom-checkbox'

        label.appendChild(span)
        label.appendChild(input)

        card.appendChild(thumb)
        card.appendChild(label)
        posterGrid.prepend(card)
    }

    const handleUpload = async (file) => {
        if (!file) return
        const formData = new FormData()
        formData.append('poster', file)
        try {
            const res = await fetch(form?.dataset?.uploadUrl || '', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                body: formData
            })
            const data = await res.json()
            if (data.success && data.url) {
                appendPosterNode(data.url)
                updateActiveCount()
                syncPreview()
                showSwal('success', data.message || '', '')
            } else {
                showSwal('error', data.message || '', '')
            }
        } catch {
            showSwal('error', form?.dataset?.msgError || '', '')
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files?.[0]) { handleUpload(fileInput.files[0]); fileInput.value = '' }
        })
    }

    if (uploadArea) {
        uploadArea.addEventListener('dragover', (e) => { e.preventDefault(); uploadArea.classList.add('border-brand-600', 'bg-brand-500/10') })
        uploadArea.addEventListener('dragleave', () => { uploadArea.classList.remove('border-brand-600', 'bg-brand-500/10') })
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault()
            uploadArea.classList.remove('border-brand-600', 'bg-brand-500/10')
            if (e.dataTransfer?.files?.[0]) handleUpload(e.dataTransfer.files[0])
        })
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', async () => {
            const resetEndpoint = resetBtn.dataset.resetUrl || ''
            const confirmMsg = resetBtn.dataset.confirmMsg || ''
            if (window.Swal && typeof window.Swal.fire === 'function') {
                const result = await window.Swal.fire({
                    title: confirmMsg,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#eb1536',
                    cancelButtonColor: '#374151',
                    confirmButtonText: resetBtn.dataset.confirmBtn || '',
                    cancelButtonText: resetBtn.dataset.cancelBtn || ''
                })
                if (!result.isConfirmed) return
            }
            try {
                const res = await fetch(resetEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() }
                })
                const data = await res.json()
                if (data.success) {
                    window.location.reload()
                } else {
                    showSwal('error', data.message || '', '')
                }
            } catch {
                showSwal('error', 'Error', '')
            }
        })
    }

    updateSliderLabels()
    updateActiveCount()
})()
