import { Editor } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import Highlight from '@tiptap/extension-highlight'
import Image from '@tiptap/extension-image'
import { TableKit } from '@tiptap/extension-table'
import TextAlign from '@tiptap/extension-text-align'
import { TextStyleKit } from '@tiptap/extension-text-style'
import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight'
import { common, createLowlight } from 'lowlight'

const lowlight = createLowlight(common)
const mounted = new WeakSet()

function finderEnabled(root) {
  return root instanceof HTMLElement && Boolean(root.dataset.finderApi)
}

function finderOptionsFromRoot(root, overrides = {}) {
  if (!finderEnabled(root)) {
    return null
  }

  const mimeCsv = Object.prototype.hasOwnProperty.call(overrides, 'mime')
    ? overrides.mime
    : (root.dataset.finderMime || 'image/')
  const mime = String(mimeCsv || '')
    .split(',')
    .map((value) => value.trim())
    .filter(Boolean)

  return {
    apiBase: root.dataset.finderApi,
    assetBase: root.dataset.finderAssetBase || '/components/finder',
    csrf: root.dataset.finderCsrf || '',
    locale: root.dataset.finderLocale || 'en',
    locales: root.dataset.finderLocales || '',
    theme: root.dataset.finderTheme || 'silver',
    initialPath: root.dataset.finderInitialPath || 'media://',
    selectionMode: 'single',
    selectionFilterType: 'files',
    selectionFilterMimeIncludes: mime,
    title: overrides.title || root.dataset.finderTitle || 'Select image',
  }
}

async function pickWithFinder(root, overrides = {}) {
  const options = finderOptionsFromRoot(root, overrides)
  if (!options) {
    return null
  }
  const api = window.ConceptFinder
  if (!api || typeof api.pick !== 'function') {
    console.warn('[tiptap] ConceptFinder.pick is unavailable — load finder.js first')
    return null
  }
  const item = await api.pick(options)
  if (!item) {
    return null
  }
  const url = typeof api.resolveUrl === 'function' ? api.resolveUrl(item) : item.url
  return url || null
}

function linkAttrsFromHref(href, openInNewTab) {
  const trimmed = href.trim()
  if (trimmed === '') {
    return { href: '' }
  }
  if (openInNewTab) {
    return {
      href: trimmed,
      target: '_blank',
      rel: 'noopener noreferrer',
    }
  }
  return {
    href: trimmed,
    target: null,
    rel: null,
  }
}

/**
 * @returns {Promise<{href: string, target?: string|null, rel?: string|null}|null>}
 *   null = cancel; href '' = remove link
 */
function askLinkAttrs(previous, root) {
  const prevHref = previous?.href || ''
  const prevBlank = previous?.target === '_blank'

  if (!finderEnabled(root)) {
    const next = window.prompt('Link URL', prevHref || 'https://')
    if (next === null) {
      return Promise.resolve(null)
    }
    // Without dialog: external http(s) → new tab; relative/internal → same tab
    const openBlank = /^https?:\/\//i.test(next.trim())
    return Promise.resolve(linkAttrsFromHref(next, openBlank))
  }

  return new Promise((resolve) => {
    let settled = false
    const overlay = document.createElement('div')
    overlay.className = 'tiptap-link-overlay'
    overlay.innerHTML = `
      <div class="tiptap-link-dialog card shadow border-0" role="dialog" aria-modal="true" aria-label="Link">
        <div class="card-body">
          <h2 class="h6 mb-3">Link</h2>
          <div class="mb-3">
            <label class="form-label" for="tiptap-link-href">URL</label>
            <input id="tiptap-link-href" class="form-control" type="url" inputmode="url" autocomplete="off" placeholder="https://… or /media/…">
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="tiptap-link-blank">
            <label class="form-check-label" for="tiptap-link-blank">Open in new tab</label>
          </div>
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <button type="button" class="btn btn-outline-secondary btn-sm me-auto" data-link-files>From files</button>
            <button type="button" class="btn btn-outline-danger btn-sm" data-link-remove>Remove</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-link-cancel>Cancel</button>
            <button type="button" class="btn btn-primary btn-sm" data-link-apply>Apply</button>
          </div>
        </div>
      </div>
    `
    const input = overlay.querySelector('#tiptap-link-href')
    const blank = overlay.querySelector('#tiptap-link-blank')
    input.value = prevHref && prevHref !== 'https://' ? prevHref : ''
    blank.checked = prevBlank || (!prevHref && true)
    document.body.appendChild(overlay)
    input.focus()
    input.select()

    const finish = (value) => {
      if (settled) {
        return
      }
      settled = true
      document.removeEventListener('keydown', onKey)
      overlay.remove()
      resolve(value)
    }

    const applyFromInput = () => finish(linkAttrsFromHref(input.value, blank.checked))

    const onKey = (event) => {
      if (event.key === 'Escape') {
        finish(null)
      }
      if (event.key === 'Enter' && event.target === input) {
        event.preventDefault()
        applyFromInput()
      }
    }

    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) {
        finish(null)
      }
    })
    overlay.querySelector('[data-link-cancel]').addEventListener('click', () => finish(null))
    overlay.querySelector('[data-link-remove]').addEventListener('click', () => finish({ href: '' }))
    overlay.querySelector('[data-link-apply]').addEventListener('click', applyFromInput)
    overlay.querySelector('[data-link-files]').addEventListener('click', async () => {
      const url = await pickWithFinder(root, {
        mime: '',
        title: 'Select file',
      })
      if (url) {
        input.value = url
        // Internal media links usually stay in the same tab
        if (url.startsWith('/') || url.startsWith('media://')) {
          blank.checked = false
        }
        input.focus()
      }
    })
    document.addEventListener('keydown', onKey)
  })
}

function runCommand(editor, command, dataset, root) {
  const chain = editor.chain().focus()

  switch (command) {
    case 'toggleBold':
      return chain.toggleBold().run()
    case 'toggleItalic':
      return chain.toggleItalic().run()
    case 'toggleStrike':
      return chain.toggleStrike().run()
    case 'toggleUnderline':
      return chain.toggleUnderline().run()
    case 'toggleHighlight':
      return chain.toggleHighlight().run()
    case 'toggleHeading':
      return chain.toggleHeading({ level: Number(dataset.level || 2) }).run()
    case 'toggleBulletList':
      return chain.toggleBulletList().run()
    case 'toggleOrderedList':
      return chain.toggleOrderedList().run()
    case 'toggleBlockquote':
      return chain.toggleBlockquote().run()
    case 'toggleCodeBlock':
      return chain.toggleCodeBlock().run()
    case 'setLink': {
      const previous = editor.getAttributes('link')
      askLinkAttrs(previous, root).then((attrs) => {
        if (attrs === null) {
          return
        }
        if (!attrs.href) {
          editor.chain().focus().extendMarkRange('link').unsetLink().run()
          return
        }
        editor.chain().focus().extendMarkRange('link').setLink({
          href: attrs.href,
          target: attrs.target ?? null,
          rel: attrs.rel ?? null,
        }).run()
      })
      return true
    }
    case 'unsetLink':
      return chain.unsetLink().run()
    case 'setTextAlign':
      return chain.setTextAlign(dataset.align || 'left').run()
    case 'setColor': {
      const color = dataset.value || ''
      if (!color) {
        return chain.unsetColor().run()
      }
      return chain.setColor(color).run()
    }
    case 'unsetColor':
      return chain.unsetColor().run()
    case 'setFontFamily': {
      const fontFamily = dataset.value || ''
      if (!fontFamily) {
        return chain.unsetFontFamily().run()
      }
      return chain.setFontFamily(fontFamily).run()
    }
    case 'setFontSize': {
      const fontSize = dataset.value || ''
      if (!fontSize) {
        return chain.unsetFontSize().run()
      }
      return chain.setFontSize(fontSize).run()
    }
    case 'setCodeLanguage': {
      const language = dataset.value || null
      return chain.updateAttributes('codeBlock', { language }).run()
    }
    case 'insertImage': {
      if (finderEnabled(root)) {
        pickWithFinder(root, {
          mime: root.dataset.finderMime || 'image/',
          title: root.dataset.finderTitle || 'Select image',
        }).then((src) => {
          if (!src) {
            return
          }
          editor.chain().focus().setImage({ src }).run()
        })
        return true
      }
      const src = window.prompt('Image URL')
      if (!src) {
        return false
      }
      return chain.setImage({ src }).run()
    }
    case 'insertTable':
      return chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()
    case 'addColumnAfter':
      return chain.addColumnAfter().run()
    case 'addRowAfter':
      return chain.addRowAfter().run()
    case 'deleteColumn':
      return chain.deleteColumn().run()
    case 'deleteRow':
      return chain.deleteRow().run()
    case 'deleteTable':
      return chain.deleteTable().run()
    case 'undo':
      return chain.undo().run()
    case 'redo':
      return chain.redo().run()
    default:
      console.warn('[tiptap] unknown command', command)
      return false
  }
}

function isCommandActive(editor, command, dataset) {
  switch (command) {
    case 'toggleBold':
      return editor.isActive('bold')
    case 'toggleItalic':
      return editor.isActive('italic')
    case 'toggleStrike':
      return editor.isActive('strike')
    case 'toggleUnderline':
      return editor.isActive('underline')
    case 'toggleHighlight':
      return editor.isActive('highlight')
    case 'toggleHeading':
      return editor.isActive('heading', { level: Number(dataset.level || 2) })
    case 'toggleBulletList':
      return editor.isActive('bulletList')
    case 'toggleOrderedList':
      return editor.isActive('orderedList')
    case 'toggleBlockquote':
      return editor.isActive('blockquote')
    case 'toggleCodeBlock':
      return editor.isActive('codeBlock')
    case 'setLink':
      return editor.isActive('link')
    case 'setTextAlign':
      return editor.isActive({ textAlign: dataset.align || 'left' })
    case 'setColor':
      return Boolean(editor.getAttributes('textStyle').color)
    case 'insertImage':
      return editor.isActive('image')
    case 'insertTable':
    case 'addColumnAfter':
    case 'addRowAfter':
    case 'deleteColumn':
    case 'deleteRow':
    case 'deleteTable':
      return editor.isActive('table')
    default:
      return false
  }
}

function syncStyleControls(root, editor) {
  const attrs = editor.getAttributes('textStyle')

  const colorInput = root.querySelector('[data-tiptap-color]')
  if (colorInput instanceof HTMLInputElement) {
    colorInput.value = attrs.color && /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(attrs.color)
      ? attrs.color
      : '#444444'
  }

  const fontFamily = root.querySelector('[data-tiptap-font-family]')
  if (fontFamily instanceof HTMLSelectElement) {
    const value = attrs.fontFamily || ''
    fontFamily.value = [...fontFamily.options].some((opt) => opt.value === value) ? value : ''
  }

  const fontSize = root.querySelector('[data-tiptap-font-size]')
  if (fontSize instanceof HTMLSelectElement) {
    const value = attrs.fontSize || ''
    fontSize.value = [...fontSize.options].some((opt) => opt.value === value) ? value : ''
  }

  const language = root.querySelector('[data-tiptap-code-language]')
  if (language instanceof HTMLSelectElement) {
    const inCode = editor.isActive('codeBlock')
    language.disabled = !inCode
    const current = editor.getAttributes('codeBlock').language || ''
    language.value = [...language.options].some((opt) => opt.value === current) ? current : ''
  }
}

function mountField(root) {
  if (mounted.has(root)) {
    return
  }
  mounted.add(root)

  const placeholder = root.dataset.placeholder || 'Start writing…'
  const proseClass = (root.dataset.proseClass || 'tiptap-prose').trim()
  const surface = root.querySelector('[data-tiptap-surface]')
  const input = root.querySelector('.tiptap-input')
  if (!(surface instanceof HTMLElement) || !(input instanceof HTMLTextAreaElement)) {
    return
  }

  surface.replaceChildren()

  const initial = input.value.trim() === '' ? '<p></p>' : input.value

  const editor = new Editor({
    element: surface,
    extensions: [
      StarterKit.configure({
        codeBlock: false,
        link: {
          openOnClick: false,
          // Per-link target/rel come from the Link dialog; no forced defaults.
          HTMLAttributes: {
            target: null,
            rel: null,
            class: null,
          },
        },
      }),
      CodeBlockLowlight.configure({
        lowlight,
        defaultLanguage: 'plaintext',
        enableTabIndentation: true,
        tabSize: 2,
      }),
      TextStyleKit.configure({
        backgroundColor: false,
        lineHeight: false,
      }),
      Highlight,
      Image.configure({
        allowBase64: false,
        HTMLAttributes: {
          class: 'tiptap-image',
        },
      }),
      TextAlign.configure({
        types: ['heading', 'paragraph'],
      }),
      TableKit.configure({
        table: {
          resizable: true,
          HTMLAttributes: {
            class: 'tiptap-table',
          },
        },
      }),
    ],
    content: initial,
    editorProps: {
      attributes: {
        class: ['tiptap-prose', proseClass].filter(Boolean).join(' '),
        'aria-label': placeholder,
      },
    },
    onUpdate: ({ editor: current }) => {
      input.value = current.getHTML()
    },
  })

  input.value = editor.getHTML()

  const proseRoot = () => {
    if (surface.classList.contains('ProseMirror')) {
      return surface
    }
    const nested = surface.querySelector('.ProseMirror')
    return nested instanceof HTMLElement ? nested : surface
  }

  const syncPlaceholder = () => {
    const first = proseRoot().querySelector('p:first-child')
    if (!(first instanceof HTMLElement)) {
      return
    }
    const empty = editor.isEmpty
    first.classList.toggle('is-editor-empty', empty)
    if (empty) {
      first.setAttribute('data-placeholder', placeholder)
    } else {
      first.removeAttribute('data-placeholder')
    }
  }

  const syncActive = () => {
    root.querySelectorAll('.tiptap-btn[data-command]').forEach((btn) => {
      if (!(btn instanceof HTMLElement)) {
        return
      }
      const command = btn.dataset.command
      if (!command) {
        return
      }
      btn.classList.toggle('is-active', isCommandActive(editor, command, btn.dataset))
    })
    syncStyleControls(root, editor)
  }

  editor.on('transaction', () => {
    syncPlaceholder()
    syncActive()
  })
  editor.on('selectionUpdate', syncActive)
  syncPlaceholder()
  syncActive()

  root.querySelectorAll('.tiptap-btn[data-command]').forEach((btn) => {
    btn.addEventListener('mousedown', (event) => {
      event.preventDefault()
    })
    btn.addEventListener('click', (event) => {
      event.preventDefault()
      const command = btn instanceof HTMLElement ? btn.dataset.command : null
      if (!command) {
        return
      }
      runCommand(editor, command, btn.dataset, root)
      syncActive()
    })
  })

  const colorInput = root.querySelector('[data-tiptap-color]')
  if (colorInput instanceof HTMLInputElement) {
    colorInput.addEventListener('input', () => {
      runCommand(editor, 'setColor', { value: colorInput.value }, root)
      syncActive()
    })
  }

  const fontFamily = root.querySelector('[data-tiptap-font-family]')
  if (fontFamily instanceof HTMLSelectElement) {
    fontFamily.addEventListener('change', () => {
      runCommand(editor, 'setFontFamily', { value: fontFamily.value }, root)
      syncActive()
    })
  }

  const fontSize = root.querySelector('[data-tiptap-font-size]')
  if (fontSize instanceof HTMLSelectElement) {
    fontSize.addEventListener('change', () => {
      runCommand(editor, 'setFontSize', { value: fontSize.value }, root)
      syncActive()
    })
  }

  const language = root.querySelector('[data-tiptap-code-language]')
  if (language instanceof HTMLSelectElement) {
    language.addEventListener('change', () => {
      runCommand(editor, 'setCodeLanguage', { value: language.value || null }, root)
      syncActive()
    })
  }

  root._tiptapEditor = editor
}

function boot() {
  document.querySelectorAll('[data-tiptap]').forEach((el) => {
    if (el instanceof HTMLElement) {
      mountField(el)
    }
  })
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot)
} else {
  boot()
}
