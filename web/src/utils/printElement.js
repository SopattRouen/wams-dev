// Print one element (an invoice, a receipt…) instead of the whole page:
// it is copied into a new window with the app's styles, printed, then the
// window closes. Anything marked .no-print is left out of the paper.
//
// The copy is laid out at the paper's printable width (page width − margins)
// on a plain white page, so it looks the same in the window, on paper and in
// the dialogs' preview, whatever the window size.
const PAGE_WIDTH_MM = { A4: 210, A5: 148, A3: 297, Letter: 216 };

export const printElement = (el, title = document.title, { pageSize = "A4", margin = "12mm" } = {}) => {
  // A component ref gives its root; skip a leading comment/text node (dev mode
  // keeps template comments, which makes the root a fragment).
  let node = el?.$el ?? el;
  while (node && node.nodeType !== Node.ELEMENT_NODE) node = node.nextSibling;
  if (!node) return;

  const win = window.open("", "_blank", "width=900,height=1000");
  if (!win) return; // pop-up blocked

  const pageWidth = PAGE_WIDTH_MM[pageSize] ?? PAGE_WIDTH_MM.A4;
  const contentWidth = `calc(${pageWidth}mm - 2 * ${margin})`;
  const styles = [...document.querySelectorAll('style, link[rel="stylesheet"]')].map((n) => n.outerHTML).join("");

  win.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>${title}</title>${styles}
    <style>
      @page { size: ${pageSize}; margin: ${margin}; }
      html, body, .v-application, .print-root, .print-root .inv-sheet { background: #fff !important; color-scheme: light; }
      body { margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .v-application { display: block !important; min-block-size: 0 !important; }
      .print-root { box-sizing: border-box; inline-size: ${contentWidth}; margin-inline: auto; }
      .print-root *, .print-root *::before, .print-root *::after { box-sizing: border-box; }
      @media screen { body { padding: ${margin} 0; } }
      .no-print { display: none !important; }
    </style></head>
    <body class="v-theme--light"><div class="v-application v-theme--light"><div class="print-root">${node.outerHTML}</div></div></body></html>`);
  win.document.close();
  // Wait for images and the (Khmer) web fonts, or the paper shows fallback glyphs.
  win.onload = async () => {
    await win.document.fonts?.ready;
    win.focus();
    win.print();
    win.close();
  };
};
