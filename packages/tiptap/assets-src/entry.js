import { Editor } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import Image from '@tiptap/extension-image'
import TextAlign from '@tiptap/extension-text-align'

const mounted = new WeakSet()

function runCommand(editor, command, dataset) {
  const chain = editor.chain().focus()

  switch (command) {
    case 'toggleBold':
      return chain.toggleBold().run()
    case 'toggleItalic':
      return chain.toggleItalic().run()
    case 'toggleStrike':
      return chain.toggleStrike().run()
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
    case 'setTextAlign':
      return chain.setTextAlign(dataset.align || 'left').run()
    case 'insertImage': {
      const src = window.prompt('Image URL')
      if (!src) {
        return false
      }
      return chain.setImage({ src }).run()
    }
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
    case 'setTextAlign':
      return editor.isActive({ textAlign: dataset.align || 'left' })
    case 'insertImage':
      return editor.isActive('image')
    default:
      return false
  }
}

function mountField(root) {
  if (mounted.has(root)) {
    return
  }
  mounted.add(root)

  const placeholder = root.dataset.placeholder || 'Start writing…'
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
      StarterKit,
      Image.configure({
        allowBase64: false,
        HTMLAttributes: {
          class: 'tiptap-image',
        },
      }),
      TextAlign.configure({
        types: ['heading', 'paragraph'],
      }),
    ],
    content: initial,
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

  input.value = editor.getHTML()

  const syncPlaceholder = () => {
    const first = surface.querySelector('.ProseMirror p:first-child')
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
      runCommand(editor, command, btn.dataset)
      syncActive()
    })
  })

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
