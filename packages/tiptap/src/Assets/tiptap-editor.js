/**
 * TipTap field bootstrap (CDN ESM, no bundler).
 * Mounts on every [data-tiptap] that is not yet initialized.
 */
const mounted = new WeakSet()

async function mountField(root) {
  if (mounted.has(root)) {
    return
  }
  mounted.add(root)

  const version = root.dataset.cdnVersion || '3.35.2'
  const placeholder = root.dataset.placeholder || 'Start writing…'
  const surface = root.querySelector('[data-tiptap-surface]')
  const input = root.querySelector('.tiptap-input')
  if (!surface || !input) {
    return
  }

  const [{ Editor }, starterKitModule] = await Promise.all([
    import(`https://cdn.jsdelivr.net/npm/@tiptap/core@${version}/+esm`),
    import(`https://cdn.jsdelivr.net/npm/@tiptap/starter-kit@${version}/+esm`),
  ])

  const StarterKit = starterKitModule.default ?? starterKitModule.StarterKit

  const editor = new Editor({
    element: surface,
    extensions: [StarterKit],
    content: input.value || '',
    editorProps: {
      attributes: {
        class: 'tiptap-prose',
        'aria-label': placeholder,
      },
    },
    onUpdate: ({ editor: current }) => {
      input.value = current.getHTML()
    },
  })

  // Placeholder via empty-node class (StarterKit / ProseMirror convention)
  const syncPlaceholder = () => {
    const first = surface.querySelector('.ProseMirror p')
    if (!first) {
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

  editor.on('transaction', syncPlaceholder)
  syncPlaceholder()

  const syncActive = () => {
    root.querySelectorAll('.tiptap-btn[data-command]').forEach((btn) => {
      const command = btn.dataset.command
      const level = btn.dataset.level ? Number(btn.dataset.level) : null
      let active = false
      if (command === 'toggleHeading' && level) {
        active = editor.isActive('heading', { level })
      } else if (command?.startsWith('toggle')) {
        const name = command.replace(/^toggle/, '')
        const node = name.charAt(0).toLowerCase() + name.slice(1)
        active = editor.isActive(node)
      }
      btn.classList.toggle('is-active', active)
    })
  }

  editor.on('selectionUpdate', syncActive)
  editor.on('transaction', syncActive)

  root.querySelectorAll('.tiptap-btn[data-command]').forEach((btn) => {
    btn.addEventListener('click', (event) => {
      event.preventDefault()
      const command = btn.dataset.command
      const chain = editor.chain().focus()
      if (command === 'toggleHeading') {
        chain.toggleHeading({ level: Number(btn.dataset.level || 2) }).run()
        return
      }
      if (command === 'undo') {
        chain.undo().run()
        return
      }
      if (command === 'redo') {
        chain.redo().run()
        return
      }
      if (typeof chain[command] === 'function') {
        chain[command]().run()
      }
    })
  })

  root._tiptapEditor = editor
}

function boot() {
  document.querySelectorAll('[data-tiptap]').forEach((el) => {
    mountField(el).catch((err) => {
      console.error('[tiptap] failed to mount', err)
    })
  })
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot)
} else {
  boot()
}
