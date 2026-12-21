import { useTranslateStore } from "@/stores/translate";
import { lookupName, lookupOptions, lookupRows, lookupsLoaded } from "@/utils/lookups";

// Fixed choices of the water-authority tables (they match the DB enums),
// with their label and chip colour. Labels go through the translate store:
// add the key in Settings → Translate to change the wording.
const defs = {
  customerType: [
    ["residential", "Residential", "primary"],
    ["commercial", "Commercial", "info"],
    ["industrial", "Industrial", "warning"],
    ["government", "Government", "secondary"],
  ],
  customerStatus: [
    ["active", "Active", "success"],
    ["inactive", "Inactive", "secondary"],
    ["suspended", "Suspended", "warning"],
    ["disconnected", "Disconnected", "error"],
  ],
  meterStatus: [
    ["active", "Active", "success"],
    ["faulty", "Faulty", "warning"],
    ["replaced", "Replaced", "secondary"],
    ["removed", "Removed", "error"],
  ],
  employeeRole: [
    ["admin", "Admin", "error"],
    ["manager", "Manager", "primary"],
    ["meter_reader", "Meter Reader", "info"],
    ["cashier", "Cashier", "success"],
    ["technician", "Technician", "warning"],
  ],
  readingType: [
    ["actual", "Actual", "success"],
    ["estimated", "Estimated", "warning"],
    ["customer_reported", "Customer Reported", "info"],
  ],
  invoiceStatus: [
    ["draft", "Draft", "secondary"],
    ["issued", "Issued", "info"],
    ["partially_paid", "Partially Paid", "warning"],
    ["paid", "Paid", "success"],
    ["overdue", "Overdue", "error"],
    ["carried", "Carried as Debt", "primary"],
    ["cancelled", "Cancelled", "secondary"],
  ],
  invoiceItemType: [
    ["water_usage", "Water Usage", "primary"],
    ["meter_rent", "Meter Rent", "secondary"],
    ["penalty", "Penalty", "error"],
    ["reconnection_fee", "Reconnection Fee", "warning"],
    ["other", "Other", "secondary"],
  ],
  paymentStatus: [
    ["pending", "Pending", "warning"],
    ["completed", "Completed", "success"],
    ["reversed", "Reversed", "error"],
  ],
  requestType: [
    ["leak", "Leak", "error"],
    ["no_water", "No Water", "warning"],
    ["new_connection", "New Connection", "primary"],
    ["meter_fault", "Meter Fault", "warning"],
    ["billing_complaint", "Billing Complaint", "info"],
    ["disconnection", "Disconnection", "secondary"],
    ["reconnection", "Reconnection", "success"],
    ["other", "Other", "secondary"],
  ],
  requestStatus: [
    ["open", "Open", "info"],
    ["in_progress", "In Progress", "warning"],
    ["resolved", "Resolved", "success"],
    ["closed", "Closed", "secondary"],
  ],
};

// Groups managed in Master data (table `lookups`); the constants above are
// only the fallback until the list has loaded.
const LOOKUP_GROUPS = { customerType: "customer_type", readingType: "reading_type", requestType: "request_type" };

// [{ title, value, color }] for a VSelect. `keep`: a saved value that should
// stay selectable even when it has been turned off.
export const waterOptions = (group, keep = null) => {
  const t = useTranslateStore();
  const lookup = LOOKUP_GROUPS[group];
  if (lookup) {
    const rows = lookupOptions(lookup, t.locale, keep);
    if (lookupsLoaded()) return rows;
  }

  return (defs[group] || []).map(([value, title, color]) => ({
    value,
    title: t.t(`water.${group}.${value}`, title),
    color,
  }));
};

const lookupRow = (group, value) => {
  const lookup = LOOKUP_GROUPS[group];

  return lookup ? lookupRows(lookup).find((r) => r.code === value) : null;
};

export const waterLabel = (group, value) => {
  const row = lookupRow(group, value);
  if (row) return lookupName(row, useTranslateStore().locale);

  return waterOptions(group).find((o) => o.value === value)?.title ?? value ?? "-";
};

export const waterColor = (group, value) => {
  const row = lookupRow(group, value);
  if (row) return row.color || "secondary";

  return (defs[group] || []).find(([v]) => v === value)?.[2] ?? "secondary";
};

// Meter sizes from Master data, for selects: ["13mm", "15mm", …].
export const meterSizeOptions = (keep = null) =>
  lookupOptions("meter_size", useTranslateStore().locale, keep).map((o) => ({ value: o.value, title: o.value }));

export const MONTHS = Array.from({ length: 12 }, (_, i) => ({ value: i + 1, title: String(i + 1).padStart(2, "0") }));

// Riel amounts as printed on the invoice: 189,500
export const riel = (value) => new Intl.NumberFormat("en-US").format(Number(value) || 0);

// Laravel-friendly FormData (booleans as 1/0, nulls as "").
export const toFormData = (data) => {
  const fd = new FormData();
  Object.entries(data).forEach(([key, value]) => {
    if (value === undefined) return;
    if (typeof value === "boolean") fd.append(key, value ? 1 : 0);
    else if (value === null) fd.append(key, "");
    else fd.append(key, value);
  });
  return fd;
};
