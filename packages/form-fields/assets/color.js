(() => {
  const roots = () => document.querySelectorAll('[data-form-fields-color]:not([data-form-fields-color-ready])')

  /**
   * @param {string} raw
   * @returns {string} #rrggbb or ''
   */
  function normalizeHex(raw) {
    let value = String(raw || '').trim()
    if (!value) {
      return ''
    }
    if (value[0] !== '#') {
      value = `#${value}`
    }
    if (!/^#[0-9A-Fa-f]{6}$/.test(value)) {
      return ''
    }
    return value.toLowerCase()
  }

  /**
   * @param {HTMLElement} root
   */
  function bind(root) {
    root.dataset.formFieldsColorReady = '1'

    const picker = root.querySelector('[data-form-fields-color-picker]')
    const input = root.querySelector('[data-form-fields-color-input]')
    const clearBtn = root.querySelector('[data-form-fields-color-clear]')
    const fallback = root.dataset.defaultSwatch || '#6c757d'

    if (!(picker instanceof HTMLInputElement) || !(input instanceof HTMLInputElement) || !(clearBtn instanceof HTMLButtonElement)) {
      return
    }

    const setValue = (raw, { fromPicker = false } = {}) => {
      const hex = normalizeHex(raw)
      input.value = hex
      clearBtn.disabled = !hex
      if (hex) {
        picker.value = hex
        picker.removeAttribute('data-empty')
      } else if (!fromPicker) {
        picker.value = fallback
        picker.setAttribute('data-empty', '1')
      }
    }

    picker.addEventListener('input', () => {
      setValue(picker.value, { fromPicker: true })
    })

    input.addEventListener('input', () => {
      const hex = normalizeHex(input.value)
      if (hex) {
        setValue(hex)
      } else if (input.value.trim() === '') {
        setValue('')
      }
    })

    input.addEventListener('blur', () => {
      setValue(input.value)
    })

    clearBtn.addEventListener('click', () => {
      setValue('')
      input.focus()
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
