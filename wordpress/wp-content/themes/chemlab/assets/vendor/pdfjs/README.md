# PDF.js

Mozilla's PDF renderer, used by `assets/js/pdf-viewer.js` to show PDF presentations and documents one slide at a time.

- Package: `pdfjs-dist` 4.10.38, files `build/pdf.min.mjs` and `build/pdf.worker.min.mjs`, saved here as **`pdf.min.js`** and **`pdf.worker.min.js`** (contents unchanged)
- Source: https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38/
- Licence: Apache-2.0 (`LICENSE`)
- SHA-256: `pdf.min.js` 27fc2a057a00f92a4334ad06e17dbd7259912954e9fb7f76400bcca5fd190a9c, `pdf.worker.min.js` 1baa1844c89c80a5b2797c916e75ab29254be46d8e9cb53cb6364d7aad84be36

**Why `.js` and not `.mjs`:** browsers only run a JavaScript module served with a JavaScript content type. Many shared hosts (e.g. InfinityFree) don't know `.mjs` and serve it as binary data, so the viewer never loaded. Every server serves `.js` correctly.

Copied as-is; don't edit these files. `.gitattributes` keeps Git from changing their line endings, so the checksums above stay valid. To update, replace both files with the same version, keep the `.js` names and update this note.
