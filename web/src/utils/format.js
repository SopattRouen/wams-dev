// ::::::::::::::::::::::::::::::::::::::: FORMATTER FUNCTIONS

import { readCachedConfig } from "@/utils/cachedConfig";
import { useTranslateStore } from "@/stores/translate";

const MONTHS_EN = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "May",
  "Jun",
  "Jul",
  "Aug",
  "Sep",
  "Oct",
  "Nov",
  "Dec",
];

const MONTHS_KH = [
  "មករា",
  "កុម្ភៈ",
  "មីនា",
  "មេសា",
  "ឧសភា",
  "មិថុនា",
  "កក្កដា",
  "សីហា",
  "កញ្ញា",
  "តុលា",
  "វិច្ឆិកា",
  "ធ្នូ",
];

const KH_NUMBERS = ["០", "១", "២", "៣", "៤", "៥", "៦", "៧", "៨", "៩"];

const toKhNumber = (num) => num.toString().replace(/\d/g, (d) => KH_NUMBERS[d]);

// Reading the store inside a render keeps dates reactive to a language switch.
const currentLocale = () => {
  try {
    return useTranslateStore().locale;
  } catch {
    return localStorage.getItem("lang") || "kh";
  }
};

// A date-only "YYYY-MM-DD" is a calendar day, not UTC midnight — parse it as
// local so it can't shift to the previous day west of UTC.
const toDate = (input) => {
  const match = typeof input === "string" && /^(\d{4})-(\d{2})-(\d{2})$/.exec(input);
  return match ? new Date(+match[1], +match[2] - 1, +match[3]) : new Date(input);
};

// Day/month/year/time pieces in the current language: "05", "Jan", "2026",
// "14:30" in English; "០៥", "មករា", "២០២៦", "១៤:៣០" in Khmer.
const dateParts = (input) => {
  const date = toDate(input);
  if (isNaN(date)) return null;

  const kh = currentLocale() === "kh";
  const num = (n) => {
    const s = String(n).padStart(2, "0");
    return kh ? toKhNumber(s) : s;
  };

  return {
    day: num(date.getDate()),
    month: (kh ? MONTHS_KH : MONTHS_EN)[date.getMonth()],
    year: num(date.getFullYear()),
    time: `${num(date.getHours())}:${num(date.getMinutes())}`,
  };
};

const joinDateParts = (input, time, order, separator) => {
  const parts = dateParts(input);
  if (!parts) return String(input ?? "");

  const date = order.map((key) => parts[key]).join(separator);
  return time ? `${date} ${parts.time}` : date;
};

export function formatDateDDMMYYHHMM(input, time = true) {
  return joinDateParts(input, time, ["day", "month", "year"], "-");
}

export function formatDateDDMMSlashYYHHMM(input, time = true) {
  return joinDateParts(input, time, ["day", "month", "year"], "/");
}

export function formatDateYYMMDDHHMM(input, time = true) {
  return joinDateParts(input, time, ["year", "month", "day"], "-");
}

export function formatDateTextEN(input) {
  const date = toDate(input);
  if (isNaN(date)) return "N/A";

  const day = date.getDate();
  const month = MONTHS_EN[date.getMonth()];
  const year = date.getFullYear();

  return `${day}-${month}-${year}`;
}

export function formatDateTextKH(input) {
  const date = toDate(input);
  if (isNaN(date)) return "N/A";

  const day = toKhNumber(date.getDate());
  const month = MONTHS_KH[date.getMonth()];
  const year = toKhNumber(date.getFullYear());

  return `${day}-${month}-${year}`;
}

// ::::::::::::::::::::::::::::::::::::::: MAIN FORMATTER USING SELECTED ID

export function formatDateBySelectedFormat(input, time = true, isText = false) {
  let config = readCachedConfig();

  if (!input) return "_";

  // ✅ TEXT MODE
  if (isText) {
    return `en:${formatDateTextEN(input)};kh:${formatDateTextKH(input)}`;
  }

  // ✅ NORMAL MODE
  switch (config?.datetime_format?.active) {
    case 1:
      return formatDateDDMMYYHHMM(input, time);
    case 2:
      return formatDateDDMMSlashYYHHMM(input, time);
    case 3:
      return formatDateYYMMDDHHMM(input, time);
    default:
      return formatDateDDMMYYHHMM(input, time);
  }
}

export function calculateExpireRemainDays(expireDate) {
  if (!expireDate) return null;

  const today = new Date();
  const end = new Date(expireDate);

  // reset time to avoid partial-day issues
  today.setHours(0, 0, 0, 0);
  end.setHours(0, 0, 0, 0);

  const diffTime = end - today;
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

  return diffDays;
}

export function calculateAge(dateString) {
  const birthDate = new Date(dateString);
  if (isNaN(birthDate.getTime())) return "";

  const today = new Date();

  let years = today.getFullYear() - birthDate.getFullYear();
  let months = today.getMonth() - birthDate.getMonth();
  let days = today.getDate() - birthDate.getDate();

  if (days < 0) {
    const prevMonth = new Date(today.getFullYear(), today.getMonth(), 0);
    days += prevMonth.getDate();
    months--;
  }

  if (months < 0) {
    months += 12;
    years--;
  }

  if (years < 0) return "";

  return `${years}y ${months}m ${days}d`;
}

export function calculateDuration(startDate, endDate) {
  if (!startDate || !endDate) return "";

  const normalize = (d) => {
    if (typeof d !== "string") return new Date(d);
    if (d.includes("Z") || d.includes("+")) return new Date(d);
    return new Date(d.replace(" ", "T") + "Z");
  };

  const start = normalize(startDate);
  const end = normalize(endDate);

  if (isNaN(start.getTime()) || isNaN(end.getTime())) return "";

  let diff = Math.abs(end.getTime() - start.getTime());

  const days = Math.floor(diff / 86400000);
  diff -= days * 86400000;

  const hours = Math.floor(diff / 3600000);
  diff -= hours * 3600000;

  const minutes = Math.floor(diff / 60000);
  diff -= minutes * 60000;

  const seconds = Math.floor(diff / 1000);

  const parts = [];
  if (days) parts.push(`${days}d`);
  if (hours) parts.push(`${hours}h`);
  if (minutes) parts.push(`${minutes}m`);
  if (seconds || parts.length === 0) parts.push(`${seconds}s`);
  return parts.join(" ");
}

export function formatDateBySelectedFormatDisplay() {
  let config = readCachedConfig();

  switch (config?.datetime_format?.active) {
    case 1:
      return "d-m-Y";
    case 2:
      return "d/m/Y";
    case 3:
      return "Y-m-d";
    default:
      return "d/m/Y";
  }
}

// A date in the date fields' format (Settings → date format, as numbers:
// "02-12-2026", "02/12/2026" or "2026-12-02"), the same as the date pickers show.
export function formatDateField(input) {
  if (!input) return "";
  const date = toDate(String(input).slice(0, 10));
  if (isNaN(date)) return String(input);
  const pad = (n) => String(n).padStart(2, "0");
  const parts = { d: pad(date.getDate()), m: pad(date.getMonth() + 1), Y: String(date.getFullYear()) };
  return formatDateBySelectedFormatDisplay().replace(/[dmY]/g, (token) => parts[token]);
}

export const convertTo12Hour = (hour) => {
  const suffix = hour >= 12 ? "pm" : "am";
  const twelveHour = hour % 12 || 12;
  return `${twelveHour}${suffix}`;
};

export const expireDays = (input) => {
  if (!input) return 0;
  const target = new Date(String(input).replace(" ", "T"));
  if (isNaN(target)) return 0;

  const now = new Date();
  const diffTime = target - now;
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

  return diffDays;
};

export function formatDurationHistory(input) {
  const date = new Date(input);
  const now = new Date();
  const diff = now - date;

  const seconds = Math.floor(diff / 1000);
  if (seconds < 60) return "Just now";

  const minutes = Math.floor(seconds / 60);
  if (minutes < 60)
    return minutes + " minute" + (minutes > 1 ? "s ago" : " ago");

  const hours = Math.floor(minutes / 60);
  if (hours < 24) return hours + " hour" + (hours > 1 ? "s ago" : " ago");

  const days = Math.floor(hours / 24);
  if (days < 30) return days + " day" + (days > 1 ? "s ago" : " ago");

  const months = Math.floor(days / 30);
  if (months < 12) return months + " month" + (months > 1 ? "s ago" : " ago");

  const years = Math.floor(months / 12);
  return years + " year" + (years > 1 ? "s ago" : " ago");
}

// DateField's "DD/MM/YYYY" → the API's "YYYY-MM-DD" (null when incomplete).
export const dmyToIsoDate = (dmy) => {
  const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(dmy || "");
  if (!match) return null;
  const [, d, m, y] = match;
  return `${y}-${m}-${d}`;
};

// Fees are stored in KHR; USD is a display-only conversion at a fixed rate.
export const KHR_PER_USD = 4000;

export const khrToUsd = (amount) =>
  (Number(amount || 0) / KHR_PER_USD).toLocaleString("en-US", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });

// The API's "YYYY-MM-DD" → "DD/MM/YYYY" for display ("" when absent).
export const isoDateToDmy = (iso) => {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso || "");
  if (!match) return "";
  const [, y, m, d] = match;
  return `${d}/${m}/${y}`;
};
