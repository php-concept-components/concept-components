(() => {
  const roots = () => document.querySelectorAll('[data-form-fields-bi]:not([data-form-fields-bi-ready])')

  /** @type {Map<string, Promise<string[]>>} */
  const catalogCache = new Map()

  /**
   * Normalize to Bootstrap Icons name only (no bi- / bi prefix).
   * @param {string} raw
   * @returns {string}
   */
  function normalizeName(raw) {
    let name = String(raw || '').trim().toLowerCase()
    if (!name) {
      return ''
    }
    name = name.replace(/^bi\s+/i, '')
    name = name.replace(/^bi-/i, '')
    name = name.replace(/\s+/g, '-')
    return name
  }

  /**
   * @param {string} url
   * @returns {Promise<string[]>}
   */
  function loadNames(url) {
    if (!catalogCache.has(url)) {
      catalogCache.set(
        url,
        fetch(url, { credentials: 'same-origin' })
          .then((response) => {
            if (!response.ok) {
              throw new Error(`Failed to load icons (${response.status})`)
            }
            return response.json()
          })
          .then((data) => {
            if (Array.isArray(data)) {
              return data.map(normalizeName).filter(Boolean)
            }
            if (data && typeof data === 'object') {
              return Object.keys(data).map(normalizeName).filter(Boolean)
            }
            return []
          }),
      )
    }
    return catalogCache.get(url)
  }

  /**
   * @param {HTMLElement} root
   */
  function bind(root) {
    root.dataset.formFieldsBiReady = '1'

    const input = root.querySelector('[data-form-fields-bi-input]')
    const preview = root.querySelector('[data-form-fields-bi-preview]')
    const openBtn = root.querySelector('[data-form-fields-bi-open]')
    const clearBtn = root.querySelector('[data-form-fields-bi-clear]')
    const panel = root.querySelector('[data-form-fields-bi-panel]')
    const search = root.querySelector('[data-form-fields-bi-search]')
    const grid = root.querySelector('[data-form-fields-bi-grid]')
    const status = root.querySelector('[data-form-fields-bi-status]')
    const catalogUrl = root.dataset.iconsJson || '/vendor/bootstrap-icons/bootstrap-icons.json'

    if (!input || !preview || !openBtn || !clearBtn || !panel || !search || !grid || !status) {
      return
    }

    /** @type {string[]} */
    let allNames = []
    let panelOpen = false

    const setPreview = (name) => {
      preview.replaceChildren()
      if (name) {
        const icon = document.createElement('i')
        icon.className = `bi bi-${name}`
        icon.setAttribute('aria-hidden', 'true')
        preview.appendChild(icon)
      } else {
        const empty = document.createElement('span')
        empty.className = 'form-fields-bi__placeholder'
        empty.textContent = '—'
        preview.appendChild(empty)
      }
      clearBtn.disabled = !name
    }

    const setValue = (raw, { syncInput = true } = {}) => {
      const name = normalizeName(raw)
      if (syncInput) {
        input.value = name
      }
      setPreview(name)
      if (panelOpen) {
        renderGrid(search.value)
      }
    }

    const closePanel = () => {
      panelOpen = false
      panel.hidden = true
      panel.classList.add('d-none')
      openBtn.setAttribute('aria-expanded', 'false')
    }

    const openPanel = async () => {
      panelOpen = true
      panel.hidden = false
      panel.classList.remove('d-none')
      openBtn.setAttribute('aria-expanded', 'true')
      status.textContent = 'Loading…'
      try {
        allNames = await loadNames(catalogUrl)
        renderGrid(search.value)
        search.focus()
      } catch (error) {
        status.textContent = error instanceof Error ? error.message : 'Failed to load icons'
        grid.replaceChildren()
      }
    }

    /**
     * @param {string} query
     */
    const renderGrid = (query) => {
      const q = String(query || '').trim().toLowerCase()
      const current = normalizeName(input.value)
      const matched = q
        ? allNames.filter((name) => name.includes(q))
        : allNames

      const limit = 240
      const slice = matched.slice(0, limit)
      const frag = document.createDocumentFragment()

      for (const name of slice) {
        const btn = document.createElement('button')
        btn.type = 'button'
        btn.className = 'form-fields-bi__item' + (name === current ? ' is-active' : '')
        btn.title = name
        btn.setAttribute('role', 'option')
        btn.setAttribute('aria-label', name)
        btn.dataset.name = name
        const icon = document.createElement('i')
        icon.className = `bi bi-${name}`
        icon.setAttribute('aria-hidden', 'true')
        btn.appendChild(icon)
        frag.appendChild(btn)
      }

      grid.replaceChildren(frag)
      status.textContent =
        matched.length === 0
          ? 'No icons match'
          : matched.length > limit
            ? `Showing ${limit} of ${matched.length}`
            : `${matched.length} icons`
    }

    input.addEventListener('input', () => {
      setValue(input.value, { syncInput: false })
      const cleaned = normalizeName(input.value)
      if (input.value !== cleaned) {
        const start = input.selectionStart
        input.value = cleaned
        if (typeof start === 'number') {
          input.setSelectionRange(start, start)
        }
      }
    })

    input.addEventListener('blur', () => {
      setValue(input.value)
    })

    openBtn.addEventListener('click', () => {
      if (panelOpen) {
        closePanel()
        return
      }
      void openPanel()
    })

    clearBtn.addEventListener('click', () => {
      setValue('')
      input.focus()
    })

    search.addEventListener('input', () => {
      renderGrid(search.value)
    })

    grid.addEventListener('click', (event) => {
      const target = event.target instanceof Element ? event.target.closest('[data-name]') : null
      if (!(target instanceof HTMLElement) || !target.dataset.name) {
        return
      }
      setValue(target.dataset.name)
      closePanel()
      input.focus()
    })

    document.addEventListener('click', (event) => {
      if (!panelOpen) {
        return
      }
      if (event.target instanceof Node && root.contains(event.target)) {
        return
      }
      closePanel()
    })

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && panelOpen) {
        closePanel()
      }
    })

    setValue(input.value)
  }

  const boot = () => {
    roots().forEach(bind)
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot)
  } else {
    boot()
  }
})()
