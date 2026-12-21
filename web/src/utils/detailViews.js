// What each list's view (eye) button shows in <DetailDrawer>: one builder
// per record type. Each gets the API response of the record's `show`
// endpoint ({ data, ...extras }), or { data: row } for lists that already
// hold everything, and the translate store; see DetailDrawer.vue for the
// shape it returns.
import { fieldIcon } from "@/utils/fieldIcons";
import { formatDateBySelectedFormat } from "@/utils/format";
import { riel, waterColor, waterLabel } from "@/utils/waterOptions";

const date = (v) => (v ? formatDateBySelectedFormat(v, false) : "");
const dateTime = (v) => (v ? formatDateBySelectedFormat(v, true) : "");
const money = (v) => `${riel(v)} ៛`;
const m3 = (v) => `${riel(v)} m³`;
const period = (p) => (p ? `${String(p.month).padStart(2, "0")}/${p.year}` : "");
const join = (...parts) => parts.filter(Boolean).join(" - ");
// The full line the API builds (HasAddress), else the names it kept.
const address = (x) => x?.address_kh || [x?.village, x?.commune, x?.district, x?.province].filter(Boolean).join(", ");
const chip = (group, value) => ({ text: waterLabel(group, value), color: waterColor(group, value) });
const active = (t, on) => ({ text: on ? t.t("common.active", "Active") : t.t("common.inactive", "Inactive"), color: on ? "success" : "error" });
const branchName = (b) => b?.name_kh || "";
// The branch in a drawer header: plain text with an icon, not a chip.
const branchTag = (text) => ({ text, plain: true });
const yesNo = (t, v) => (v ? t.t("common.yes", "Yes") : t.t("common.no", "No"));

// Audit footer shared by every record.
const recordSection = (t, x) => ({
  title: t.t("detail.record", "Record"),
  fields: [
    { icon: fieldIcon("detail.created_at"), label: t.t("detail.created_at", "Created"), value: dateTime(x?.created_at) },
    { icon: fieldIcon("detail.updated_at"), label: t.t("detail.updated_at", "Last updated"), value: dateTime(x?.updated_at) },
  ],
});

const readingRows = (rows) =>
  (rows || []).map((r) => ({
    period: period(r.billing_period),
    meter: r.meter?.meter_number,
    readings: `${riel(r.previous_reading)} → ${riel(r.current_reading)}`,
    consumption: m3(r.consumption),
    type: chip("readingType", r.reading_type),
  }));

const readingHeaders = (t) => [
  { title: t.t("detail.period", "Period"), key: "period" },
  { title: t.t("detail.meter", "Meter"), key: "meter" },
  { title: t.t("detail.readings", "Previous → Current"), key: "readings" },
  { title: t.t("detail.consumption", "Consumption"), key: "consumption", align: "end" },
  { title: t.t("detail.type", "Type"), key: "type" },
];

export const customerDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-account-outline",
    title: x.full_name,
    subtitle: join(x.customer_code, x.full_name_en),
    chips: [chip("customerType", x.customer_type), chip("customerStatus", x.status), branchTag(branchName(x.branch))],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.customer_code"), label: t.t("detail.customer_code", "Customer code"), value: x.customer_code },
          { icon: fieldIcon("detail.phone"), label: t.t("detail.phone", "Phone"), value: x.phone },
          { icon: fieldIcon("detail.national_id"), label: t.t("detail.national_id", "National ID"), value: x.national_id },
          { icon: fieldIcon("detail.balance"), label: t.t("detail.balance", "Balance owed"), value: money(res.balance), chip: res.balance > 0 ? "error" : "success" },
          // Every zone the customer has a connection in.
          {
            icon: fieldIcon("detail.zone"),
            label: t.t("detail.zones", "Zones"),
            value: [...new Set((x.connections || []).map((c) => c.zone?.code).filter(Boolean))].sort().join(", "),
          },
          { icon: fieldIcon("detail.address"), label: t.t("detail.address", "Address"), value: address(x), full: true },
        ],
      },
      recordSection(t, x),
    ],
    tables: [
      {
        title: t.t("detail.connections", "Connections"),
        headers: [
          { title: t.t("detail.location", "Location"), key: "location" },
          { title: t.t("detail.zone", "Zone"), key: "zone" },
          { title: t.t("detail.tariff", "Tariff"), key: "tariff" },
          { title: t.t("detail.meter", "Meter"), key: "meter" },
          { title: t.t("common.status", "Status"), key: "status" },
        ],
        rows: (x.connections || []).map((c) => ({
          location: c.location_code,
          zone: c.zone ? join(c.zone.code, c.zone.name) : "",
          tariff: c.tariff?.name,
          meter: c.active_meter ? `${c.active_meter.meter_number} (${c.active_meter.meter_size || "-"})` : "",
          status: chip("customerStatus", c.status),
        })),
      },
      {
        title: t.t("detail.recent_invoices", "Recent invoices"),
        headers: [
          { title: t.t("detail.invoice_no", "Invoice No."), key: "number" },
          { title: t.t("detail.period", "Period"), key: "period" },
          { title: t.t("detail.consumption", "Consumption"), key: "consumption", align: "end" },
          { title: t.t("detail.total", "Total"), key: "total", align: "end" },
          { title: t.t("detail.paid", "Paid"), key: "paid", align: "end" },
          { title: t.t("common.status", "Status"), key: "status" },
        ],
        rows: (res.invoices || []).map((i) => ({
          number: i.invoice_number,
          period: period(i.billing_period),
          consumption: m3(i.consumption),
          total: riel(i.total_due),
          paid: riel(i.amount_paid),
          status: chip("invoiceStatus", i.status),
        })),
      },
      {
        title: t.t("detail.recent_payments", "Recent payments"),
        headers: [
          { title: t.t("detail.receipt_no", "Receipt No."), key: "number" },
          { title: t.t("detail.date", "Date"), key: "date" },
          { title: t.t("detail.channel", "Channel"), key: "channel" },
          { title: t.t("detail.amount", "Amount"), key: "amount", align: "end" },
          { title: t.t("common.status", "Status"), key: "status" },
        ],
        rows: (res.payments || []).map((p) => ({
          number: p.receipt_number,
          date: date(p.payment_date),
          channel: p.payment_channel?.name,
          amount: riel(p.amount),
          status: chip("paymentStatus", p.status),
        })),
      },
    ],
  };
};

export const meterReadingDetail = (res, t) => {
  const x = res.data;
  const c = x.meter?.connection;

  return {
    icon: "mdi-chart-box-outline",
    title: `${x.meter?.meter_number ?? ""} · ${period(x.billing_period)}`,
    subtitle: join(c?.location_code, c?.customer?.full_name),
    chips: [
      chip("readingType", x.reading_type),
      x.billing_period?.is_closed ? { text: t.t("detail.period_closed", "Period closed"), color: "secondary" } : null,
      x.invoice ? { text: t.t("detail.invoiced", "Invoiced"), color: "success" } : { text: t.t("detail.not_invoiced", "Not invoiced"), color: "warning" },
      branchTag(branchName(c?.zone?.branch)),
    ],
    sections: [
      {
        title: t.t("detail.reading", "Reading"),
        fields: [
          { icon: fieldIcon("detail.previous_reading"), label: t.t("detail.previous_reading", "Previous reading"), value: m3(x.previous_reading) },
          { icon: fieldIcon("detail.current_reading"), label: t.t("detail.current_reading", "Current reading"), value: m3(x.current_reading) },
          { icon: fieldIcon("detail.consumption"), label: t.t("detail.consumption", "Consumption"), value: m3(x.consumption), chip: "primary" },
          { icon: fieldIcon("detail.reading_date"), label: t.t("detail.reading_date", "Reading date"), value: date(x.reading_date) },
          { icon: fieldIcon("detail.read_by"), label: t.t("detail.read_by", "Read by"), value: x.entered_by_user?.name ?? x.reader?.full_name },
          { icon: fieldIcon("detail.period"), label: t.t("detail.period", "Period"), value: period(x.billing_period) },
          { icon: fieldIcon("detail.invoice_no"), label: t.t("detail.invoice_no", "Invoice No."), value: x.invoice ? `${x.invoice.invoice_number} (${money(x.invoice.total_due)})` : "" },
          { icon: fieldIcon("detail.customer"), label: t.t("detail.customer", "Customer"), value: join(c?.customer?.customer_code, c?.customer?.full_name) },
          { icon: fieldIcon("detail.zone"), label: t.t("detail.zone", "Zone"), value: c?.zone ? join(c.zone.code, c.zone.name) : "" },
          { icon: fieldIcon("detail.notes"), label: t.t("detail.notes", "Notes"), value: x.notes, full: true },
        ],
      },
      recordSection(t, x),
    ],
  };
};

export const billingPeriodDetail = (res, t) => {
  const x = res.data;
  const totals = res.totals || {};
  const outstanding = Math.max(0, (totals.billed || 0) - (totals.collected || 0));

  return {
    icon: "mdi-calendar-month-outline",
    title: period(x),
    chips: [
      x.is_closed ? { text: t.t("detail.closed", "Closed"), color: "secondary" } : { text: t.t("detail.open", "Open"), color: "success" },
      // The branch the period belongs to.
      branchTag(branchName(x.branch)),
      // Figures limited to a branch / zones (the list's filter).
      res.scope ? { text: res.scope, plain: true, icon: "mdi-map-marker-outline" } : null,
    ],
    sections: [
      {
        title: t.t("detail.dates", "Dates"),
        fields: [
          { icon: fieldIcon("detail.period_from"), label: t.t("detail.period_from", "From"), value: date(x.period_from) },
          { icon: fieldIcon("detail.period_to"), label: t.t("detail.period_to", "To"), value: date(x.period_to) },
          { icon: fieldIcon("detail.invoice_date"), label: t.t("detail.invoice_date", "Invoice date"), value: date(x.invoice_date) },
          { icon: fieldIcon("detail.payment_start"), label: t.t("detail.payment_start", "Payment starts"), value: date(x.payment_start_date) },
          { icon: fieldIcon("detail.due_date"), label: t.t("detail.due_date", "Due date"), value: date(x.due_date) },
        ],
      },
      {
        title: t.t("detail.summary", "Summary"),
        fields: [
          { icon: fieldIcon("detail.readings_count"), label: t.t("detail.readings_count", "Readings"), value: riel(x.readings_count) },
          { icon: fieldIcon("detail.invoices_count"), label: t.t("detail.invoices_count", "Invoices"), value: riel(x.invoices_count) },
          { icon: fieldIcon("detail.consumption"), label: t.t("detail.consumption", "Consumption"), value: m3(totals.consumption) },
          { icon: fieldIcon("detail.billed"), label: t.t("detail.billed", "Billed"), value: money(totals.billed) },
          { icon: fieldIcon("detail.collected"), label: t.t("detail.collected", "Collected"), value: money(totals.collected), chip: "success" },
          { icon: fieldIcon("detail.outstanding"), label: t.t("detail.outstanding", "Outstanding"), value: money(outstanding), chip: outstanding > 0 ? "error" : "success" },
        ],
      },
      recordSection(t, x),
    ],
  };
};

export const paymentDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-cash",
    title: x.receipt_number,
    subtitle: join(x.customer?.customer_code, x.customer?.full_name),
    chips: [chip("paymentStatus", x.status), branchTag(branchName(x.branch))],
    sections: [
      {
        title: t.t("detail.payment", "Payment"),
        fields: [
          { icon: fieldIcon("detail.amount"), label: t.t("detail.amount", "Amount"), value: money(x.amount), chip: "success" },
          { icon: fieldIcon("detail.date"), label: t.t("detail.date", "Date"), value: dateTime(x.payment_date) },
          { icon: fieldIcon("detail.channel"), label: t.t("detail.channel", "Channel"), value: x.payment_channel?.name },
          { icon: fieldIcon("detail.reference"), label: t.t("detail.reference", "Reference"), value: x.reference_number },
          { icon: fieldIcon("detail.received_by"), label: t.t("detail.received_by", "Received by"), value: x.entered_by_user?.name ?? (x.receiver ? join(x.receiver.employee_code, x.receiver.full_name) : "") },
          { icon: fieldIcon("detail.phone"), label: t.t("detail.phone", "Phone"), value: x.customer?.phone },
          // The zones of the invoices it paid (one payment can cover several).
          {
            icon: fieldIcon("detail.zone"),
            label: t.t("detail.zones", "Zones"),
            value: [...new Set((x.allocations || []).map((a) => a.invoice?.connection?.zone?.code).filter(Boolean))].sort().join(", "),
          },
          { icon: fieldIcon("detail.notes"), label: t.t("detail.notes", "Notes"), value: x.notes, full: true },
        ],
      },
      recordSection(t, x),
    ],
    tables: [
      {
        title: t.t("detail.paid_invoices", "Invoices paid"),
        headers: [
          { title: t.t("detail.invoice_no", "Invoice No."), key: "number" },
          { title: t.t("detail.period", "Period"), key: "period" },
          { title: t.t("detail.location", "Location"), key: "location" },
          { title: t.t("detail.zone", "Zone"), key: "zone" },
          { title: t.t("detail.total", "Total"), key: "total", align: "end" },
          { title: t.t("detail.allocated", "Allocated"), key: "amount", align: "end" },
        ],
        rows: (x.allocations || []).map((a) => ({
          number: a.invoice?.invoice_number,
          period: period(a.invoice?.billing_period),
          location: a.invoice?.location_code,
          zone: a.invoice?.connection?.zone?.code,
          total: riel(a.invoice?.total_due),
          amount: riel(a.amount),
        })),
      },
    ],
  };
};

export const serviceRequestDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-wrench-outline",
    title: x.ticket_number,
    subtitle: join(x.customer?.customer_code, x.customer?.full_name),
    chips: [chip("requestType", x.request_type), chip("requestStatus", x.status), branchTag(branchName(x.branch))],
    sections: [
      {
        title: t.t("detail.request", "Request"),
        fields: [
          { icon: fieldIcon("detail.customer"), label: t.t("detail.customer", "Customer"), value: join(x.customer?.customer_code, x.customer?.full_name) },
          { icon: fieldIcon("detail.phone"), label: t.t("detail.phone", "Phone"), value: x.customer?.phone },
          { icon: fieldIcon("detail.location"), label: t.t("detail.location", "Location"), value: x.connection?.location_code },
          { icon: fieldIcon("detail.zone"), label: t.t("detail.zone", "Zone"), value: x.connection?.zone ? join(x.connection.zone.code, x.connection.zone.name) : "" },
          { icon: fieldIcon("detail.assigned_to"), label: t.t("detail.assigned_to", "Assigned to"), value: x.assignee?.full_name },
          { icon: fieldIcon("detail.resolved_at"), label: t.t("detail.resolved_at", "Resolved"), value: dateTime(x.resolved_at) },
          { icon: fieldIcon("common.description"), label: t.t("common.description", "Description"), value: x.description, full: true },
        ],
      },
      recordSection(t, x),
    ],
  };
};

export const employeeDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-card-account-details-outline",
    title: x.full_name,
    subtitle: x.employee_code,
    chips: [{ text: waterLabel("employeeRole", x.role), color: waterColor("employeeRole", x.role) }, active(t, x.is_active), branchTag(branchName(x.branch))],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.username"), label: t.t("detail.username", "Username"), value: x.username },
          { icon: fieldIcon("detail.phone"), label: t.t("detail.phone", "Phone"), value: x.phone },
          { icon: fieldIcon("detail.email"), label: t.t("detail.email", "Email"), value: x.email },
          { icon: fieldIcon("detail.zones"), label: t.t("detail.zones", "Zones"), value: (x.zones ?? []).map((z) => join(z.code, z.name)).join(", ") },
        ],
      },
      recordSection(t, x),
    ],
  };
};

// From the users list row (it already has roles and branch).
export const userDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-shield-account-outline",
    title: x.name,
    subtitle: x.title,
    chips: [active(t, x.is_active), branchTag(branchName(x.branch) || t.t("common.all_branches", "All branches"))],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.username"), label: t.t("detail.username", "Username"), value: x.email },
          { icon: fieldIcon("detail.phone"), label: t.t("detail.phone", "Phone"), value: x.phone_number },
          { icon: fieldIcon("detail.roles"), label: t.t("detail.roles", "Roles"), value: (x.roles || []).map((r) => r.name).join(", "), full: true },
          { icon: fieldIcon("detail.two_fa"), label: t.t("detail.two_fa", "Two-factor login"), value: yesNo(t, x.enable_2fa) },
        ],
      },
      recordSection(t, x),
    ],
  };
};

export const zoneDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-map-marker-outline",
    title: join(x.code, x.name),
    subtitle: x.parent ? `${t.t("detail.parent_zone", "Parent zone")}: ${join(x.parent.code, x.parent.name)}` : "",
    chips: [branchTag(branchName(x.branch))],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.connections"), label: t.t("detail.connections", "Connections"), value: riel(x.connections_count) },
          { icon: fieldIcon("detail.sub_zones"), label: t.t("detail.sub_zones", "Sub-zones"), value: riel(x.children?.length) },
          { icon: fieldIcon("common.description"), label: t.t("common.description", "Description"), value: x.description, full: true },
        ],
      },
      recordSection(t, x),
    ],
    tables: [
      {
        title: t.t("detail.sub_zones", "Sub-zones"),
        headers: [
          { title: t.t("detail.code", "Code"), key: "code" },
          { title: t.t("common.name", "Name"), key: "name" },
        ],
        rows: (x.children || []).map((c) => ({ code: c.code, name: c.name })),
      },
    ],
  };
};

export const tariffDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-receipt-outline",
    title: x.name,
    subtitle: waterLabel("customerType", x.customer_type),
    chips: [active(t, x.is_active)],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.meter_rent"), label: t.t("detail.meter_rent", "Meter rent"), value: money(x.meter_rent) },
          { icon: fieldIcon("detail.customer_type"), label: t.t("detail.customer_type", "Customer type"), value: waterLabel("customerType", x.customer_type) },
          { icon: fieldIcon("detail.effective_from"), label: t.t("detail.effective_from", "Effective from"), value: date(x.effective_from) },
          { icon: fieldIcon("detail.effective_to"), label: t.t("detail.effective_to", "Effective to"), value: x.effective_to ? date(x.effective_to) : t.t("common.present", "Present") },
        ],
      },
      {
        title: t.t("detail.applies_to", "Applies to"),
        fields: [
          { icon: fieldIcon("detail.branch"), label: t.t("detail.branch", "Branch"), value: branchName(x.branch) || t.t("common.all_branches", "All branches") },
          { icon: fieldIcon("detail.zones"), label: t.t("detail.zones", "Zones"), value: (x.zone_list || []).map((z) => join(z.code, z.name)).join(", ") || t.t("detail.all_zones", "All zones") },
          { icon: fieldIcon("detail.meter_sizes"), label: t.t("detail.meter_sizes", "Meter sizes"), value: (x.meter_sizes || []).join(", ") || t.t("detail.all_sizes", "All sizes"), full: true },
        ],
      },
      recordSection(t, x),
    ],
    tables: [
      {
        title: t.t("detail.price_blocks", "Price blocks"),
        headers: [
          { title: t.t("detail.from_m3", "From (m³)"), key: "from", align: "end" },
          { title: t.t("detail.to_m3", "To (m³)"), key: "to", align: "end" },
          { title: t.t("detail.rate", "Rate (៛/m³)"), key: "rate", align: "end" },
        ],
        rows: (x.blocks || []).map((b) => ({ from: riel(b.from_m3), to: b.to_m3 === null ? "∞" : riel(b.to_m3), rate: riel(b.rate) })),
      },
    ],
  };
};

export const paymentChannelDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-bank-outline",
    title: x.name,
    subtitle: x.code,
    chips: [active(t, x.is_active)],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.code"), label: t.t("detail.code", "Code"), value: x.code },
          { icon: fieldIcon("detail.sort_order"), label: t.t("detail.sort_order", "Order"), value: x.sort_order },
          { icon: fieldIcon("detail.show_on_invoice"), label: t.t("detail.show_on_invoice", "Shown on invoice"), value: yesNo(t, x.show_on_invoice) },
        ],
      },
      recordSection(t, x),
    ],
  };
};

export const branchDetail = (res, t) => {
  const x = res.data;

  return {
    icon: "mdi-domain",
    title: x.name_kh,
    subtitle: join(x.code, x.name_en),
    chips: [active(t, x.is_active)],
    sections: [
      {
        title: t.t("detail.general", "General"),
        fields: [
          { icon: fieldIcon("detail.invoice_prefix"), label: t.t("detail.invoice_prefix", "Invoice prefix"), value: x.invoice_prefix },
          { icon: fieldIcon("detail.receipt_prefix"), label: t.t("detail.receipt_prefix", "Receipt prefix"), value: x.receipt_prefix },
          { icon: fieldIcon("detail.zones"), label: t.t("detail.zones", "Zones"), value: riel(x.zones_count) },
          { icon: fieldIcon("detail.employees"), label: t.t("detail.employees", "Employees"), value: riel(x.employees_count) },
          { icon: fieldIcon("detail.phone"), label: t.t("detail.phone", "Phone"), value: x.phones, full: true },
          { icon: fieldIcon("detail.address"), label: t.t("detail.address", "Address"), value: x.address_kh, full: true },
        ],
      },
      recordSection(t, x),
    ],
  };
};

// Customer type / meter size (Master data → lookups).
export const lookupDetail = (sizes, icon = "mdi-account-group-outline") => (res, t) => {
  const x = res.data;
  const general = sizes
    ? [
        { icon: fieldIcon("detail.meter_size"), label: t.t("detail.meter_size", "Meter size"), value: x.code },
        { icon: fieldIcon("detail.sort_order"), label: t.t("detail.sort_order", "Order"), value: x.sort_order },
      ]
    : [
        { icon: fieldIcon("detail.code"), label: t.t("detail.code", "Code"), value: x.code },
        { icon: fieldIcon("detail.name_kh"), label: t.t("detail.name_kh", "Name (Khmer)"), value: x.name_kh },
        { icon: fieldIcon("detail.name_en"), label: t.t("detail.name_en", "Name (English)"), value: x.name_en || "-" },
        { icon: fieldIcon("detail.sort_order"), label: t.t("detail.sort_order", "Order"), value: x.sort_order },
      ];

  return {
    icon: sizes ? "mdi-gauge" : icon,
    title: sizes ? x.code : x.name_kh,
    subtitle: sizes ? "" : x.code,
    chips: [active(t, x.is_active)],
    sections: [
      { title: t.t("detail.general", "General"), fields: general },
      recordSection(t, x),
    ],
  };
};
