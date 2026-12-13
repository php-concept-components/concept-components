import { createApp, h } from 'vue'
import VueFinderPlugin, { VueFinder, RemoteDriver } from 'vuefinder'
import en from 'vuefinder/dist/locales/en.js'

const URLS = {
  list: '',
  upload: '/upload',
  delete: '/delete',
  rename: '/rename',
  copy: '/copy',
  move: '/move',
  archive: '/archive',
  unarchive: '/unarchive',
  createFile: '/create-file',
  createFolder: '/create-folder',
  preview: '/preview',
  download: '/download',
  search: '/search',
  save: '/save',
}

const PICKER_STYLE_ID = 'concept-finder-picker-style'
const PICKER_OPEN_CLASS = 'cf-picker-open'
/** Shared VueFinder id so panel + TipTap picker share theme (and other) localStorage. */
const FINDER_UI_ID = 'concept-finder'
const LIGHT_THEMES = new Set(['silver', 'latte', 'rose', 'sky', 'lime'])

// Loader must return a module ({ default }) — VueFinder unwraps .default.
function loadPublishedLocale(assetBase, code) {
  const url = `${assetBase.replace(/\/$/, '')}/locales/${code}.js`
  return import(/* webpackIgnore: true */ url)
}

function buildI18n(assetBase, locale, localesCsv) {
  const extraLocales = (localesCsv || '')
    .split(',')
    .map((code) => code.trim())
    .filter((code) => code !== '' && code !== 'en')

  if (locale !== 'en' && !extraLocales.includes(locale)) {
    extraLocales.push(locale)
  }

  const i18n = { en }
  for (const code of extraLocales) {
    i18n[code] = () => loadPublishedLocale(assetBase, code)
  }
  return i18n
}

function parseMimeCsv(csv) {
  return String(csv || '')
    .split(',')
    .map((value) => value.trim())
    .filter(Boolean)
}

/** Convert policy rules (`image/`, `application/pdf`) to Uppy `allowedFileTypes`. */
function toUppyAllowedFileTypes(mimeRules) {
  return [...new Set(
    mimeRules.map((rule) => {
      if (rule.endsWith('/')) {
        return `${rule.slice(0, -1)}/*`
      }
      return rule
    }),
  )]
}

function createDriver({ apiBase, csrf, allowedFileTypes = [] }) {
  const driver = new RemoteDriver({
    baseURL: apiBase || '/admin/files/api',
    headers: {
      'X-CSRF-TOKEN': csrf || '',
    },
    url: URLS,
  })

  if (allowedFileTypes.length === 0 || typeof driver.configureUploader !== 'function') {
    return driver
  }

  const baseConfigure = driver.configureUploader.bind(driver)
  driver.configureUploader = (uppy, ctx) => {
    baseConfigure(uppy, ctx)
    const current = uppy.opts?.restrictions || {}
    uppy.setOptions({
      restrictions: {
        ...current,
        allowedFileTypes,
      },
    })
  }

  return driver
}

function finderUploadConfig(source = {}) {
  const maxRaw = source.maxUploadBytes ?? source.max_upload_bytes
  const maxUploadBytes = Number(maxRaw)
  const mimeRules = Array.isArray(source.allowedMimes)
    ? source.allowedMimes
    : parseMimeCsv(source.allowedMimesCsv || source.allowed_mimes || '')

  return {
    maxFileSize: Number.isFinite(maxUploadBytes) && maxUploadBytes > 0 ? maxUploadBytes : null,
    allowedFileTypes: toUppyAllowedFileTypes(mimeRules),
  }
}

/** VueFinder persists theme in localStorage; config.theme overwrites it on every mount if we always pass the PHP default. */
function resolveTheme(preferred, storageId) {
  try {
    const raw = localStorage.getItem(`vuefinder_config_${storageId}`)
    if (raw) {
      const parsed = JSON.parse(raw)
      if (parsed && typeof parsed.theme === 'string' && parsed.theme !== '') {
        return parsed.theme
      }
    }
  } catch {
    // ignore
  }
  return preferred || 'silver'
}

function ensurePickerStyles() {
  if (document.getElementById(PICKER_STYLE_ID)) {
    return
  }
  const style = document.createElement('style')
  style.id = PICKER_STYLE_ID
  style.textContent = `
.cf-picker-overlay{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;padding:1.25rem;background:rgba(15,23,42,.55)}
.cf-picker-dialog{display:flex;flex-direction:column;width:min(960px,100%);height:min(720px,92vh);border-radius:.5rem;box-shadow:0 25px 50px -12px rgba(0,0,0,.45);overflow:hidden}
.cf-picker-header,.cf-picker-footer{display:flex;align-items:center;gap:.75rem;padding:.65rem 1rem;border-style:solid;border-width:0;flex:0 0 auto}
.cf-picker-header{justify-content:space-between;border-bottom-width:1px}
.cf-picker-footer{justify-content:flex-end;border-top-width:1px}
.cf-picker-title{margin:0;font-size:1rem;font-weight:600}
.cf-picker-body{flex:1 1 auto;min-height:0;position:relative;overflow:hidden}
.cf-picker-body .vuefinder,
.cf-picker-body .vuefinder__main,
.cf-picker-body .vuefinder__themer{height:100%!important;max-height:100%;min-height:0}
.cf-picker-btn{appearance:none;border:1px solid transparent;border-radius:.375rem;padding:.4rem .9rem;font:inherit;cursor:pointer}
.cf-picker-btn:disabled{opacity:.45;cursor:not-allowed}
.cf-picker-btn--primary{background:#2563eb;border-color:#2563eb;color:#fff}
.cf-picker-btn--primary:hover{background:#1d4ed8}
.cf-picker-dialog[data-chrome="light"]{background:#fff;color:#111827}
.cf-picker-dialog[data-chrome="light"] .cf-picker-header,
.cf-picker-dialog[data-chrome="light"] .cf-picker-footer{background:#fff;border-color:#e5e7eb}
.cf-picker-dialog[data-chrome="light"] .cf-picker-btn{background:#fff;border-color:#d1d5db;color:#111827}
.cf-picker-dialog[data-chrome="light"] .cf-picker-btn:hover{background:#f9fafb}
.cf-picker-dialog[data-chrome="dark"]{background:#111827;color:#e5e7eb}
.cf-picker-dialog[data-chrome="dark"] .cf-picker-header,
.cf-picker-dialog[data-chrome="dark"] .cf-picker-footer{background:#0b1220;border-color:#1f2937}
.cf-picker-dialog[data-chrome="dark"] .cf-picker-btn{background:#1f2937;border-color:#374151;color:#e5e7eb}
.cf-picker-dialog[data-chrome="dark"] .cf-picker-btn:hover{background:#374151}
.cf-picker-dialog[data-chrome="dark"] .cf-picker-btn--primary{background:#2563eb;border-color:#2563eb;color:#fff}
/* VueFinder modals Teleport to body at z-index ~10 — lift above picker overlay */
body.cf-picker-open .vuefinder__modal-layout__container,
body.cf-picker-open .vuefinder__modal-layout,
body.cf-picker-open .vuefinder__preview-modal__nav-overlay,
body.cf-picker-open .vuefinder__modal-drag-overlay,
body.cf-picker-open .vuefinder__search-modal__dropdown,
body.cf-picker-open .vuefinder__search-modal__item-dropdown,
body.cf-picker-open .vuefinder__breadcrumb__hidden-dropdown,
body.cf-picker-open .vuefinder__toolbar__dropdown,
body.cf-picker-open .vuefinder__menubar__dropdown,
body.cf-picker-open .vuefinder__context-menu,
body.cf-picker-open .vuefinder__upload-actions__menu{z-index:2100!important}
`
  document.head.appendChild(style)
}

function resolvePublicUrl(item) {
  if (!item || typeof item !== 'object') {
    return null
  }
  if (typeof item.url === 'string' && item.url !== '') {
    return item.url
  }
  return null
}

/**
 * Open VueFinder in a modal and resolve with the chosen file (or null).
 *
 * @param {object} options
 * @returns {Promise<object|null>} DirEntry-like item with optional `url`
 */
export function pick(options = {}) {
  ensurePickerStyles()

  const {
    apiBase = '/admin/files/api',
    assetBase = '/components/finder',
    csrf = '',
    locale = 'en',
    locales = '',
    theme: themePreferred = 'silver',
    initialPath = 'media://',
    title = 'Select file',
    selectionMode = 'single',
    selectionFilterType = 'files',
    selectionFilterMimeIncludes = [],
    maxUploadBytes,
    allowedMimes,
    allowedMimesCsv,
  } = options

  const theme = resolveTheme(themePreferred, FINDER_UI_ID)
  const i18n = buildI18n(assetBase, locale, locales)
  const upload = finderUploadConfig({ maxUploadBytes, allowedMimes, allowedMimesCsv })
  const driver = createDriver({
    apiBase,
    csrf,
    allowedFileTypes: upload.allowedFileTypes,
  })

  return new Promise((resolve) => {
    let settled = false
    let selected = null
    let app = null

    const chrome = LIGHT_THEMES.has(theme) ? 'light' : 'dark'
    const overlay = document.createElement('div')
    overlay.className = 'cf-picker-overlay'
    overlay.innerHTML = `
      <div class="cf-picker-dialog" data-chrome="${chrome}" role="dialog" aria-modal="true" aria-label="${title.replace(/"/g, '&quot;')}">
        <div class="cf-picker-header">
          <h2 class="cf-picker-title"></h2>
          <button type="button" class="cf-picker-btn" data-cf-cancel>Cancel</button>
        </div>
        <div class="cf-picker-body" data-cf-mount></div>
        <div class="cf-picker-footer">
          <button type="button" class="cf-picker-btn" data-cf-cancel>Cancel</button>
          <button type="button" class="cf-picker-btn cf-picker-btn--primary" data-cf-insert disabled>Insert</button>
        </div>
      </div>
    `
    overlay.querySelector('.cf-picker-title').textContent = title
    document.body.classList.add(PICKER_OPEN_CLASS)
    document.body.appendChild(overlay)

    const mountEl = overlay.querySelector('[data-cf-mount]')
    const insertBtn = overlay.querySelector('[data-cf-insert]')
    const cancelBtns = overlay.querySelectorAll('[data-cf-cancel]')

    const onKey = (event) => {
      if (event.key === 'Escape') {
        finish(null)
      }
    }

    function finish(value) {
      if (settled) {
        return
      }
      settled = true
      document.removeEventListener('keydown', onKey)
      document.body.classList.remove(PICKER_OPEN_CLASS)
      try {
        app?.unmount()
      } catch {
        // ignore
      }
      overlay.remove()
      resolve(value)
    }

    const syncInsert = () => {
      insertBtn.disabled = !selected
    }

    const accept = (item) => {
      if (!item || item.type === 'dir') {
        return
      }
      finish(item)
    }

    cancelBtns.forEach((btn) => {
      btn.addEventListener('click', () => finish(null))
    })
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) {
        finish(null)
      }
    })
    insertBtn.addEventListener('click', () => accept(selected))
    document.addEventListener('keydown', onKey)

    app = createApp({
      render() {
        return h(VueFinder, {
          id: FINDER_UI_ID,
          driver,
          locale,
          selectionMode,
          selectionFilterType,
          selectionFilterMimeIncludes,
          config: {
            initialPath,
            persist: false,
            theme,
            maxFileSize: upload.maxFileSize,
          },
          onSelect: (items) => {
            const files = (items || []).filter((item) => item && item.type !== 'dir')
            selected = files[0] || null
            syncInsert()
          },
          onFileDclick: (event) => {
            event.preventDefault()
            accept(event.item)
          },
          onError: (error) => {
            console.error('[finder:picker]', error)
          },
        })
      },
    })

    app.use(VueFinderPlugin, { locale, i18n })
    app.mount(mountEl)
  })
}

export function resolveUrl(item) {
  return resolvePublicUrl(item)
}

function mountFinder(el) {
  if (el.dataset.finderMounted === '1') {
    return
  }
  el.dataset.finderMounted = '1'

  const assetBase = el.dataset.assetBase || '/components/finder'
  const locale = el.dataset.locale || 'en'
  const i18n = buildI18n(assetBase, locale, el.dataset.locales || '')
  const upload = finderUploadConfig({
    maxUploadBytes: el.dataset.maxUploadBytes,
    allowedMimesCsv: el.dataset.allowedMimes || '',
  })
  const driver = createDriver({
    apiBase: el.dataset.apiBase || '/admin/files/api',
    csrf: el.dataset.csrf || '',
    allowedFileTypes: upload.allowedFileTypes,
  })
  const initialPath = el.dataset.initialPath || 'local://'
  const finderId = el.dataset.finderId || FINDER_UI_ID
  const theme = resolveTheme(el.dataset.theme || 'silver', FINDER_UI_ID)

  const app = createApp({
    render() {
      return h(VueFinder, {
        id: finderId,
        driver,
        locale,
        config: {
          initialPath,
          persist: false,
          theme,
          maxFileSize: upload.maxFileSize,
        },
        onError: (error) => {
          console.error('[finder]', error)
        },
      })
    },
  })

  app.use(VueFinderPlugin, { locale, i18n })
  app.mount(el)
}

function boot() {
  document.querySelectorAll('[data-finder]').forEach(mountFinder)
}

if (typeof window !== 'undefined') {
  window.ConceptFinder = {
    pick,
    resolveUrl,
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot)
} else {
  boot()
}
