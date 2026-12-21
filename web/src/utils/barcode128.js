// Code 128 (set B) barcode as SVG markup: printable ASCII such as
// "INV2612-000357" or "873-000420", readable by any barcode scanner.
// Each symbol is 6 alternating bar/space widths (in modules), 11 modules wide.
export const CODE128_PATTERNS = [
  "212222", "222122", "222221", "121223", "121322", "131222", "122213", "122312", "132212", "221213",
  "221312", "231212", "112232", "122132", "122231", "113222", "123122", "123221", "223211", "221132",
  "221231", "213212", "223112", "312131", "311222", "321122", "321221", "312212", "322112", "322211",
  "212123", "212321", "232121", "111323", "131123", "131321", "112313", "132113", "132311", "211313",
  "231113", "231311", "112133", "112331", "132131", "113123", "113321", "133121", "313121", "211331",
  "231131", "213113", "213311", "213131", "311123", "311321", "331121", "312113", "312311", "332111",
  "314111", "221411", "431111", "111224", "111422", "121124", "121421", "141122", "141221", "112214",
  "112412", "122114", "122411", "142112", "142211", "241211", "221114", "413111", "241112", "134111",
  "111242", "121142", "121241", "114212", "124112", "124211", "411212", "421112", "421211", "212141",
  "214121", "412121", "111143", "111341", "131141", "114113", "114311", "411113", "411311", "113141",
  "114131", "311141", "411131", "211412", "211214", "211232",
];
const START_B = 104;
const STOP = "2331112";

// Symbol values for the text: start B, one per character, then the checksum.
export const code128Values = (text) => {
  const values = [START_B];
  for (const ch of String(text)) {
    const code = ch.charCodeAt(0);
    if (code < 32 || code > 126) throw new Error(`Code 128B cannot encode "${ch}"`);
    values.push(code - 32);
  }
  const checksum = values.reduce((sum, v, i) => sum + v * (i || 1), 0) % 103;

  return [...values, checksum];
};

// SVG string; width follows the text length (module = 1 unit, quiet zone 10).
export const barcode128Svg = (text, { height = 40 } = {}) => {
  if (!text) return "";
  const widths = code128Values(text).map((v) => CODE128_PATTERNS[v]).join("") + STOP;
  const quiet = 10;
  let x = quiet;
  let bars = "";
  [...widths].forEach((w, i) => {
    const n = Number(w);
    if (i % 2 === 0) bars += `<rect x="${x}" y="0" width="${n}" height="${height}"/>`;
    x += n;
  });
  const total = x + quiet;

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${total} ${height}" preserveAspectRatio="none" width="100%" height="100%" shape-rendering="crispEdges" fill="#000">${bars}</svg>`;
};
