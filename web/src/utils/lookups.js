import axiosInstance from "@/utils/axiosInstance";
import { reactive } from "vue";

// Master-data lists (customer types, meter sizes) from /lookup/options.
// Loaded once on first use and shared by every select, chip and label;
// call reloadLookups() after a change in Master data.
const state = reactive({ groups: {}, loaded: false });
let pending = null;

export const reloadLookups = async () => {
  pending = axiosInstance
    .get("/lookup/options")
    .then((res) => {
      state.groups = res.data?.data || {};
      state.loaded = true;
    })
    .catch((error) => console.error("Error loading lookups:", error))
    .finally(() => {
      pending = null;
    });

  return pending;
};

// Rows of a group ([] until loaded). Reading it inside a computed/template
// re-renders once the list arrives.
export const lookupRows = (group) => {
  if (!state.loaded && !pending) reloadLookups();

  return state.groups[group] || [];
};

export const lookupsLoaded = () => state.loaded;

// Khmer name, or the English one when the app is in English.
export const lookupName = (row, locale) =>
  (locale === "en" ? row.name_en || row.name_kh : row.name_kh || row.name_en) || row.code;

// [{ title, value, color }] of the active rows, for a VSelect. `keep` adds an
// inactive value still saved on the record being edited.
export const lookupOptions = (group, locale, keep = null) =>
  lookupRows(group)
    .filter((r) => r.is_active || (keep != null && (Array.isArray(keep) ? keep.includes(r.code) : r.code === keep)))
    .map((r) => ({ value: r.code, title: lookupName(r, locale), color: r.color || "secondary" }));
