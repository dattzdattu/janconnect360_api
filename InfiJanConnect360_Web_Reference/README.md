# InfiJanConnect360 — Web prototype suite

Based on published version 8, source commit `d506cd9862eb0f2a7c00bdc6a8873686ff3f9049`.

The web suite includes the Office Portal, Representative Command Centre, Platform Administration demo and public website. It also includes the Citizen and Field Coordinator routes so you can switch roles on the same origin and walk a fictional request through the whole suite. Private SaaS workspace links take you to the hosted prototype for sign-in.

## Open the prototype directly

1. Use **Extract All** and keep the extracted folder structure.
2. Double-click **index.html** at the top of the extracted folder. On Windows, **START_ON_WINDOWS.cmd** opens the same page.
3. Choose **Use sample sign-in**. The direct preview opens without installing Node.js.

For electoral-roll PDF scanning, use the local server below. It loads the browser PDF and OCR workers. Hosted workspace links, external videos and other online content require internet access.

## Run through a local server

1. Extract the ZIP.
2. In the extracted folder, run `node serve.mjs` with Node.js 18 or later.
3. Open `http://127.0.0.1:8080/` in a browser. For a phone-sized preview on desktop, use the browser's responsive view.
4. Select **Use sample sign-in** or enter username `demo` and password `JanConnect360`.

The launcher has no package dependencies. To use a different port, run `node serve.mjs 8090`. If you use your own static host, serve the contents of `site/` from the origin root. The launcher uses the original editable web source in site/. The top-level index.html uses a bundled copy of that source for direct opening. Use the launcher when reviewing source edits.

## Source layout

- `site/` contains the HTML entry points, CSS animations and transitions with reduced-motion support, JavaScript modules, fonts, images and other bundled demo assets.
- `site/assets/ui.js` handles pages and interactions. The demo data and workflows are split into separate modules in the same directory.
- Demo changes are stored in the current browser and origin. Use the **Web prototype suite** for workflows that must share changes across app roles. Keep sample records fictional.
- The app integrations and notification sends are simulated locally. External YouTube videos need internet access. ChatGPT sign-in and private tenant storage run on the hosted service.
