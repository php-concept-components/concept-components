# Finder (VueFinder)

Admin file manager for Concept: VueFinder UI + `ozdemir/vuefinder-php` API over adapters from `extension-filesystem-flysystem`.

## App wiring

1. Require `php-concept/component-finder` and register `FinderComponent`.
2. Ensure `FilesystemFlysystemServiceProvider` is registered (adapters via `AppFilesystem`).
3. Add admin page + API routes under auth (see sandbox).
4. Publish assets: `composer console component:publish-assets`.

## Locales

- Active language comes from the app: `app.locale` / `APP_LOCALE` (fallback `en`).
- `en` is bundled in `finder.js`.
- Extra locales (e.g. `uk`) are built to `Assets/locales/*.js`, published, and loaded async.

Config:

| Key | Default | Meaning |
|-----|---------|---------|
| `app.locale` | `en` | Active UI language (app / `APP_LOCALE`) |
| `finder.locales` | `[]` | Extra codes for the language switcher (`/components/finder/locales/{code}.js`) |
| `finder.theme` | `silver` | VueFinder theme (`midnight`, `ocean`, …) |
| `finder.max_upload_bytes` | `10485760` (10 MiB) | Max upload / save size (`0` = unlimited). Keep ≤ PHP `upload_max_filesize` / `post_max_size`. |
| `finder.allowed_mimes` | images/audio/video/pdf/text/zip | Allow-list. Prefix with `/` (`image/`) or exact type. Empty `[]` = any MIME. |
| `finder.normalize_filenames` | `true` | Sanitize basenames on upload / create-file / create-folder / rename (spaces → `-`, strip path junk; keep Unicode). |

Upload and image-editor **save** are checked on the server (`UploadPolicy`). The UI also gets `maxFileSize` + Uppy `allowedFileTypes` when possible.

## Picker API (TipTap / custom UI)

`finder.js` exposes `window.ConceptFinder.pick(options)` — modal VueFinder that resolves with a file entry (or `null`).

```js
const item = await ConceptFinder.pick({
  apiBase: '/admin/files/api',
  csrf: '…',
  locale: 'uk',
  theme: 'arctic',
  initialPath: 'media://',
  selectionFilterMimeIncludes: ['image/'],
  maxUploadBytes: 10 * 1024 * 1024,
  allowedMimes: ['image/', 'application/pdf'],
  title: 'Select image',
})
const url = ConceptFinder.resolveUrl(item) // uses item.url from public_links
```

Double-click a file or press Insert. Configure `finder.public_links` so selected files get a public `url`.

## Rebuild frontend

```bash
cd packages/finder && npm install && npm run build
composer console component:publish-assets
```

