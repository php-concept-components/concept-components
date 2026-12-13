import { Editor, mergeAttributes } from '@tiptap/core'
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

const IMAGE_RESIZE_HANDLES = ['top-left', 'top-right', 'bottom-left', 'bottom-right']
const IMAGE_RESIZE_MIN = 48

/**
 * Custom image node view (TipTap Image.resize / ResizableNodeView is avoided).
 *
 * ProseMirror quirk: for nodes with `draggable: false`, selectNode() still sets
 * `draggable="true"` on the DOM so the selected node can be HTML5-dragged —
 * that drag leaves the page unable to receive clicks. We override selectNode
 * and block dragstart; resize uses pointer capture (no stuck document listeners).
 */
const ResizableImage = Image.extend({
  draggable: false,
  selectable: true,

  addNodeView() {
    return ({ node, editor, getPos, HTMLAttributes }) => {
      const img = document.createElement('img')
      img.className = 'tiptap-image'
      img.draggable = false

      const applyAttrs = (attrs) => {
        Object.entries(attrs).forEach(([key, value]) => {
          if (key === 'width' || key === 'height' || value == null) {
            return
          }
          img.setAttribute(key, String(value))
        })
        if (attrs.src) {
          img.src = attrs.src
        }
        if (attrs.alt != null) {
          img.alt = String(attrs.alt)
        }
        if (attrs.title != null) {
          img.title = String(attrs.title)
        }
      }

      applyAttrs(mergeAttributes(this.options.HTMLAttributes, HTMLAttributes))

      const wrapper = document.createElement('div')
      wrapper.dataset.resizeWrapper = ''
      wrapper.style.position = 'relative'
      wrapper.style.display = 'inline-block'
      wrapper.style.maxWidth = '100%'
      wrapper.appendChild(img)

      const container = document.createElement('div')
      container.dataset.resizeContainer = ''
      container.dataset.node = 'image'
      container.dataset.resizeState = 'false'
      container.draggable = false
      container.style.display = 'block'
      container.style.maxWidth = '100%'
      container.appendChild(wrapper)

      const clearNativeDrag = () => {
        container.draggable = false
        container.removeAttribute('draggable')
        img.draggable = false
      }

      const applySize = (width, height) => {
        img.style.width = `${width}px`
        img.style.height = `${height}px`
      }

      const applyAlign = (align) => {
        const value = align === 'center' || align === 'right' ? align : 'left'
        container.style.textAlign = value
        if (value === 'left') {
          container.removeAttribute('data-align')
        } else {
          container.dataset.align = value
        }
      }

      if (node.attrs.width) {
        img.style.width = `${node.attrs.width}px`
      }
      if (node.attrs.height) {
        img.style.height = `${node.attrs.height}px`
      }
      applyAlign(node.attrs.textAlign)

      let resizing = false
      let activeHandle = null
      let startX = 0
      let startY = 0
      let startW = 0
      let startH = 0
      let aspect = 1
      let activePointerId = null
      let activePointerTarget = null

      const stopResize = (commit) => {
        if (!resizing) {
          return
        }
        resizing = false
        activeHandle = null
        container.dataset.resizeState = 'false'

        if (activePointerTarget && activePointerId != null) {
          try {
            if (activePointerTarget.hasPointerCapture(activePointerId)) {
              activePointerTarget.releasePointerCapture(activePointerId)
            }
          } catch {
            // ignore — capture may already be released
          }
        }
        activePointerId = null
        activePointerTarget = null

        if (!commit || !editor.isEditable) {
          return
        }

        const width = Math.round(img.getBoundingClientRect().width)
        const height = Math.round(img.getBoundingClientRect().height)
        const pos = typeof getPos === 'function' ? getPos() : undefined
        if (typeof pos !== 'number') {
          return
        }

        // Patch this node by position — do not rely on selection / setNodeSelection
        // (selection would force PM draggable=true and broke page clicks).
        editor
          .chain()
          .command(({ tr, state, dispatch }) => {
            const current = state.doc.nodeAt(pos)
            if (!current || current.type.name !== 'image') {
              return false
            }
            if (dispatch) {
              tr.setNodeMarkup(pos, undefined, {
                ...current.attrs,
                width,
                height,
              })
            }
            return true
          })
          .run()
      }

      const resizeTo = (clientX, clientY) => {
        if (!resizing || !activeHandle) {
          return
        }
        const dx = clientX - startX
        let width = startW
        if (activeHandle.includes('right')) {
          width = startW + dx
        } else if (activeHandle.includes('left')) {
          width = startW - dx
        }
        width = Math.max(IMAGE_RESIZE_MIN, width)
        const height = Math.max(IMAGE_RESIZE_MIN, width / aspect)
        applySize(width, height)
      }

      const onPointerMove = (event) => {
        if (!resizing || event.pointerId !== activePointerId) {
          return
        }
        if (event.buttons === 0) {
          stopResize(true)
          return
        }
        event.preventDefault()
        resizeTo(event.clientX, event.clientY)
      }

      const onPointerUp = (event) => {
        if (event.pointerId !== activePointerId) {
          return
        }
        stopResize(true)
      }

      const startResize = (event, direction) => {
        if (!editor.isEditable || event.button != null && event.button !== 0) {
          return
        }
        event.preventDefault()
        event.stopPropagation()

        stopResize(false)
        resizing = true
        activeHandle = direction
        activePointerId = event.pointerId
        activePointerTarget = event.currentTarget instanceof HTMLElement
          ? event.currentTarget
          : null
        startX = event.clientX
        startY = event.clientY
        startW = img.getBoundingClientRect().width || img.naturalWidth || IMAGE_RESIZE_MIN
        startH = img.getBoundingClientRect().height || img.naturalHeight || IMAGE_RESIZE_MIN
        aspect = startH > 0 ? startW / startH : 1
        container.dataset.resizeState = 'true'
        clearNativeDrag()

        if (activePointerTarget && activePointerId != null) {
          try {
            activePointerTarget.setPointerCapture(activePointerId)
          } catch {
            // fall through — move/up still fire on the handle while captured when possible
          }
        }
      }

      IMAGE_RESIZE_HANDLES.forEach((direction) => {
        const handle = document.createElement('div')
        handle.dataset.resizeHandle = direction
        handle.style.position = 'absolute'
        handle.style.touchAction = 'none'
        if (direction.includes('top')) {
          handle.style.top = '0'
        }
        if (direction.includes('bottom')) {
          handle.style.bottom = '0'
        }
        if (direction.includes('left')) {
          handle.style.left = '0'
        }
        if (direction.includes('right')) {
          handle.style.right = '0'
        }
        handle.addEventListener('pointerdown', (event) => startResize(event, direction))
        handle.addEventListener('pointermove', onPointerMove)
        handle.addEventListener('pointerup', onPointerUp)
        handle.addEventListener('pointercancel', onPointerUp)
        wrapper.appendChild(handle)
      })

      // Belt-and-suspenders: never allow native HTML5 drag from this node.
      container.addEventListener('dragstart', (event) => {
        event.preventDefault()
        event.stopPropagation()
        clearNativeDrag()
      })

      return {
        dom: container,
        // Override PM default: selected non-draggable nodes get draggable=true.
        selectNode: () => {
          container.classList.add('ProseMirror-selectednode')
          clearNativeDrag()
        },
        deselectNode: () => {
          container.classList.remove('ProseMirror-selectednode')
          clearNativeDrag()
        },
        update: (updated) => {
          if (updated.type.name !== 'image') {
            return false
          }
          applyAttrs({
            src: updated.attrs.src,
            alt: updated.attrs.alt,
            title: updated.attrs.title,
            ...this.options.HTMLAttributes,
          })
          if (updated.attrs.width) {
            img.style.width = `${updated.attrs.width}px`
          }
          if (updated.attrs.height) {
            img.style.height = `${updated.attrs.height}px`
          }
          applyAlign(updated.attrs.textAlign)
          clearNativeDrag()
          return true
        },
        destroy: () => stopResize(false),
        ignoreMutation: () => true,
        stopEvent: (event) => {
          if (event.type.startsWith('drag') || event.type === 'drop') {
            event.preventDefault()
            return true
          }
          const target = event.target
          return target instanceof HTMLElement && target.dataset.resizeHandle != null
        },
      }
    }
  },
})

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

  const maxUploadBytes = Number(root.dataset.finderMaxUploadBytes || 0)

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
    maxUploadBytes: Number.isFinite(maxUploadBytes) && maxUploadBytes > 0 ? maxUploadBytes : undefined,
    allowedMimesCsv: root.dataset.finderAllowedMimes || '',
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

/**
 * @returns {Promise<{alt: string, title: string}|null>}
 *   null = cancel
 */
function askImageAttrs(previous = {}) {
  return new Promise((resolve) => {
    let settled = false
    const overlay = document.createElement('div')
    overlay.className = 'tiptap-link-overlay'
    overlay.innerHTML = `
      <div class="tiptap-link-dialog card shadow border-0" role="dialog" aria-modal="true" aria-label="Image">
        <div class="card-body">
          <h2 class="h6 mb-3">Image</h2>
          <div class="mb-3">
            <label class="form-label" for="tiptap-image-alt">Alt text</label>
            <input id="tiptap-image-alt" class="form-control" type="text" autocomplete="off" placeholder="Describe the image">
          </div>
          <div class="mb-3">
            <label class="form-label" for="tiptap-image-title">Title</label>
            <input id="tiptap-image-title" class="form-control" type="text" autocomplete="off" placeholder="Optional tooltip">
          </div>
          <div class="d-flex flex-wrap gap-2 justify-content-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-image-cancel>Cancel</button>
            <button type="button" class="btn btn-primary btn-sm" data-image-apply>Apply</button>
          </div>
        </div>
      </div>
    `
    const altInput = overlay.querySelector('#tiptap-image-alt')
    const titleInput = overlay.querySelector('#tiptap-image-title')
    altInput.value = previous.alt || ''
    titleInput.value = previous.title || ''
    document.body.appendChild(overlay)
    altInput.focus()
    altInput.select()

    const finish = (value) => {
      if (settled) {
        return
      }
      settled = true
      document.removeEventListener('keydown', onKey)
      overlay.remove()
      resolve(value)
    }

    const apply = () => finish({
      alt: altInput.value.trim(),
      title: titleInput.value.trim(),
    })

    const onKey = (event) => {
      if (event.key === 'Escape') {
        finish(null)
      }
      if (event.key === 'Enter' && (event.target === altInput || event.target === titleInput)) {
        event.preventDefault()
        apply()
      }
    }

    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) {
        finish(null)
      }
    })
    overlay.querySelector('[data-image-cancel]').addEventListener('click', () => finish(null))
    overlay.querySelector('[data-image-apply]').addEventListener('click', apply)
    document.addEventListener('keydown', onKey)
  })
}

function patchImageAttrs(editor, pos, patch) {
  if (typeof pos !== 'number') {
    return false
  }
  return editor
    .chain()
    .command(({ tr, state, dispatch }) => {
      const current = state.doc.nodeAt(pos)
      if (!current || current.type.name !== 'image') {
        return false
      }
      if (dispatch) {
        tr.setNodeMarkup(pos, undefined, {
          ...current.attrs,
          ...patch,
        })
      }
      return true
    })
    .run()
}

function imagePosFromSelection(editor) {
  const { selection } = editor.state
  if (selection.node?.type?.name === 'image') {
    return selection.from
  }
  return null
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
    case 'setTextAlign': {
      const align = dataset.align || 'left'
      if (editor.isActive('image')) {
        // Images: left/center/right only (justify is a no-op visually).
        if (align === 'justify') {
          return false
        }
        return chain
          .updateAttributes('image', { textAlign: align === 'left' ? null : align })
          .run()
      }
      return chain.setTextAlign(align).run()
    }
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
      const insertWithMeta = (src) => {
        if (!src) {
          return
        }
        askImageAttrs({}).then((meta) => {
          if (meta === null) {
            return
          }
          editor.chain().focus().setImage({
            src,
            alt: meta.alt || null,
            title: meta.title || null,
          }).run()
        })
      }
      if (finderEnabled(root)) {
        pickWithFinder(root, {
          mime: root.dataset.finderMime || 'image/',
          title: root.dataset.finderTitle || 'Select image',
        }).then(insertWithMeta)
        return true
      }
      const src = window.prompt('Image URL')
      insertWithMeta(src)
      return Boolean(src)
    }
    case 'editImage': {
      const pos = imagePosFromSelection(editor)
      if (pos === null) {
        return false
      }
      const attrs = editor.getAttributes('image')
      askImageAttrs({
        alt: attrs.alt || '',
        title: attrs.title || '',
      }).then((meta) => {
        if (meta === null) {
          return
        }
        patchImageAttrs(editor, pos, {
          alt: meta.alt || null,
          title: meta.title || null,
        })
      })
      return true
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

function isCommandActive(editor, command, dataset, root = null) {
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
    case 'setTextAlign': {
      const align = dataset.align || 'left'
      if (editor.isActive('image')) {
        const current = editor.getAttributes('image').textAlign || 'left'
        return current === align
      }
      return editor.isActive({ textAlign: align })
    }
    case 'toggleSource':
      return root?.classList.contains('is-source-mode') === true
    case 'setColor':
      return Boolean(editor.getAttributes('textStyle').color)
    case 'insertImage':
      return false
    case 'editImage':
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

/** Pretty-print TipTap's compact getHTML() for the source view (display only). */
function formatHtml(html) {
  const voidTags = new Set([
    'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr',
  ])
  const raw = String(html || '').trim()
  if (raw === '') {
    return ''
  }

  const tokens = raw
    .replace(/>\s+</g, '><')
    .split(/(<[^>]+>)/g)
    .filter((part) => part !== '')
  let depth = 0
  const lines = []

  tokens.forEach((token) => {
    if (token.startsWith('</')) {
      depth = Math.max(0, depth - 1)
      lines.push(`${'  '.repeat(depth)}${token}`)
      return
    }

    if (token.startsWith('<') && !token.startsWith('<!')) {
      const name = (token.match(/^<\/?([a-zA-Z0-9-]+)/) || [])[1]?.toLowerCase() || ''
      const selfClosing = voidTags.has(name) || /\/\s*>$/.test(token)
      lines.push(`${'  '.repeat(depth)}${token}`)
      if (!selfClosing) {
        depth += 1
      }
      return
    }

    const text = token.trim()
    if (text !== '') {
      lines.push(`${'  '.repeat(depth)}${text}`)
    }
  })

  return lines.join('\n')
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
      ResizableImage.configure({
        allowBase64: false,
        HTMLAttributes: {
          class: 'tiptap-image',
        },
      }),
      TextAlign.configure({
        types: ['heading', 'paragraph', 'image'],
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
      handleDoubleClickOn: (_view, _pos, node, nodePos, event) => {
        if (node.type.name !== 'image') {
          return false
        }
        event.preventDefault()
        askImageAttrs({
          alt: node.attrs.alt || '',
          title: node.attrs.title || '',
        }).then((meta) => {
          if (meta === null) {
            return
          }
          patchImageAttrs(editor, nodePos, {
            alt: meta.alt || null,
            title: meta.title || null,
          })
        })
        return true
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

  const source = document.createElement('textarea')
  source.className = 'tiptap-source'
  source.hidden = true
  source.spellcheck = false
  source.setAttribute('aria-label', 'HTML source')
  surface.insertAdjacentElement('afterend', source)

  let sourceMode = false

  const applySourceToEditor = () => {
    const html = source.value.trim() === '' ? '<p></p>' : source.value
    editor.commands.setContent(html, { emitUpdate: true })
    input.value = editor.getHTML()
  }

  const setSourceMode = (on) => {
    if (on === sourceMode) {
      return
    }
    sourceMode = on
    root.classList.toggle('is-source-mode', on)
    source.hidden = !on

    if (on) {
      const compact = editor.getHTML()
      source.value = formatHtml(compact)
      input.value = compact
      editor.setEditable(false)
      source.focus()
    } else {
      applySourceToEditor()
      editor.setEditable(true)
      editor.commands.focus()
    }
    syncPlaceholder()
    syncActive()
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
      btn.classList.toggle('is-active', isCommandActive(editor, command, btn.dataset, root))
      if (command === 'editImage') {
        btn.disabled = !editor.isActive('image')
      }
    })
    if (!sourceMode) {
      syncStyleControls(root, editor)
    }
  }

  source.addEventListener('input', () => {
    if (sourceMode) {
      input.value = source.value
    }
  })

  const form = root.closest('form')
  if (form instanceof HTMLFormElement) {
    form.addEventListener('submit', () => {
      if (sourceMode) {
        applySourceToEditor()
      }
    })
  }

  editor.on('transaction', () => {
    if (sourceMode) {
      return
    }
    syncPlaceholder()
    syncActive()
  })
  editor.on('selectionUpdate', () => {
    if (!sourceMode) {
      syncActive()
    }
  })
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
      if (command === 'toggleSource') {
        setSourceMode(!sourceMode)
        return
      }
      if (sourceMode) {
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
