// Paper invoices as PDF files, drawn in the browser: a sheet element is
// turned into an image (html2canvas: the browser lays out the Khmer text,
// so it looks as printed) and placed on an A4 page with the print margins.
import html2canvas from "html2canvas";
import { jsPDF } from "jspdf";
import JSZip from "jszip";

const PAGE_W = 210;
const PAGE_H = 297;
const MARGIN = 12; // mm, as printElement's default

// Page resolution and JPEG quality, as the mobile app: the sheet is 186mm
// (≈703 CSS px) wide, × 1.5 ≈ 144 dpi — sharp text on A4, small files and
// quick to draw.
const SCALE = 1.5;
const JPEG_QUALITY = 0.75;

// Wait for the sheet's images and fonts, or the page misses them.
const ready = async (el) => {
  await document.fonts?.ready;
  await Promise.all(
    [...el.querySelectorAll("img")].map((img) => (img.complete ? Promise.resolve() : img.decode().catch(() => {}))),
  );
};

// One sheet as a JPEG data URL plus its size in mm on the page.
export const sheetImage = async (el, { scale = SCALE, quality = JPEG_QUALITY } = {}) => {
  await ready(el);
  const canvas = await html2canvas(el, {
    scale,
    backgroundColor: "#ffffff",
    logging: false,
    useCORS: true,
    // Copy only the sheet (and the styles), not the whole app behind it:
    // the copy is made for every page, and a long table made it slow.
    ignoreElements: (node) =>
      !(node.contains(el) || el.contains(node) || document.head.contains(node)),
  });
  const width = PAGE_W - 2 * MARGIN;
  const height = Math.min((canvas.height * width) / canvas.width, PAGE_H - 2 * MARGIN);
  const data = canvas.toDataURL("image/jpeg", quality);
  canvas.width = canvas.height = 0; // free the memory now

  return { data, width, height };
};

const addPage = (doc, image, first) => {
  if (!first) doc.addPage("a4", "portrait");
  doc.addImage(image.data, "JPEG", MARGIN, MARGIN, image.width, image.height, undefined, "FAST");
};

// A PDF (ArrayBuffer) of these page images, one per A4 page.
export const pagesPdf = (images) => {
  const doc = new jsPDF({ unit: "mm", format: "a4", orientation: "portrait", compress: true });
  images.forEach((image, i) => addPage(doc, image, i === 0));

  return doc.output("arraybuffer");
};

export const downloadBlob = (blob, name) => {
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = name;
  document.body.appendChild(a);
  a.click();
  a.remove();
  setTimeout(() => URL.revokeObjectURL(url), 30_000);
};

// "001_DI-0123_C0007.pdf": walking order, location, customer.
export const invoiceFileName = (index, total, invoice) => {
  const pad = String(index).padStart(Math.max(3, String(total).length), "0");
  const parts = [pad, invoice.location_code, invoice.customer?.customer_code].filter(Boolean);
  if (parts.length === 1) parts.push(invoice.invoice_number);

  return `${safeName(parts.join("_"))}.pdf`;
};

export const safeName = (s) => String(s).replace(/[\\/:*?"<>|]+/g, "-").trim();

// True where the browser can write into a folder the user picks
// (Chrome, Edge); elsewhere the folder comes as a .zip.
export const canPickFolder = () => typeof window.showDirectoryPicker === "function";

// Somewhere to put the files of "download all": a new folder inside one the
// user picks, or a zip holding that folder. add(name, ArrayBuffer), then
// finish(). Throws AbortError when the user closes the folder picker.
export const openFolderTarget = async (folderName) => {
  if (canPickFolder()) {
    const parent = await window.showDirectoryPicker({ id: "wams-invoices", mode: "readwrite", startIn: "downloads" });
    const dir = await parent.getDirectoryHandle(folderName, { create: true });

    return {
      kind: "folder",
      async add(name, buffer) {
        const file = await dir.getFileHandle(name, { create: true });
        const out = await file.createWritable();
        await out.write(buffer);
        await out.close();
      },
      async finish() {},
    };
  }

  const zip = new JSZip();
  const dir = zip.folder(folderName);

  return {
    kind: "zip",
    async add(name, buffer) {
      dir.file(name, buffer);
    },
    async finish() {
      const blob = await zip.generateAsync({ type: "blob" });
      downloadBlob(blob, `${folderName}.zip`);
    },
  };
};
