<template>
  <div class="inv-sheet rpt-sheet">
    <!-- The printed monthly collection report (A4), in the invoice's style:
         company header, title bar, period, totals, the four breakdowns, the
         days with payments, then signatures. Styles: _print-sheet.scss -->

    <!-- 👉 Company -->
    <header class="inv-head">
      <img v-if="head.logo" :src="fileHref(head.logo)" alt="" class="inv-logo" />
      <div class="inv-company">{{ head.name }}</div>
      <div v-if="head.branchName" class="inv-branch">{{ head.branchName }}</div>
      <div v-if="head.address">{{ head.address }}</div>
      <div v-if="head.phones">លេខប្រធាន ៖ {{ head.phones }}</div>
    </header>

    <div class="rcp-title">របាយការណ៍ប្រមូលប្រាក់ប្រចាំខែ <small>MONTHLY COLLECTION REPORT</small></div>

    <!-- 👉 Period & filters -->
    <section class="rpt-info">
      <div>
        <div><span class="rpt-lbl">ខែ <small>MONTH</small></span> <b>{{ report.month.title }}</b></div>
        <div>
          <span class="rpt-lbl">គិតពីថ្ងៃទី <small>FROM</small></span> {{ d(report.month.from) }}
          <span class="rpt-lbl ms-3">ដល់ <small>TO</small></span> {{ d(report.month.to) }}
        </div>
        <div v-if="report.filter_label"><span class="rpt-lbl">តម្រង <small>FILTER</small></span> {{ report.filter_label }}</div>
      </div>
      <div class="text-end">
        <span class="rpt-lbl">ថ្ងៃបោះពុម្ព <small>PRINTED</small></span> {{ printedAt }}
      </div>
    </section>

    <!-- 👉 Totals -->
    <section class="rpt-kpis">
      <div v-for="k in kpis" :key="k.key" class="rpt-kpi">
        <div class="rpt-kpi-head">{{ k.kh }} <small>{{ k.en }}</small></div>
        <div class="rpt-kpi-value">{{ k.value }}</div>
        <div class="rpt-kpi-sub">{{ k.sub }}</div>
      </div>
    </section>

    <!-- 👉 Breakdowns -->
    <section class="rpt-grid">
      <table v-for="s in sections" :key="s.key" class="rpt-table">
        <thead>
          <tr><th colspan="4" class="rpt-caption">{{ s.kh }} <small>{{ s.en }}</small></th></tr>
          <tr>
            <th>{{ s.column }}</th>
            <th class="text-end">ចំនួន</th>
            <th class="text-end">ទឹកប្រាក់ ៛</th>
            <th class="text-end">%</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in report[s.key]" :key="row.name">
            <td>{{ row.name }}</td>
            <td class="text-end">{{ row.payments }}</td>
            <td class="text-end">{{ riel(row.amount) }}</td>
            <td class="text-end">{{ row.share }}%</td>
          </tr>
          <tr v-if="!report[s.key].length"><td colspan="4" class="text-center">-</td></tr>
        </tbody>
        <tfoot v-if="report[s.key].length">
          <tr>
            <td>សរុប <small>TOTAL</small></td>
            <td class="text-end">{{ sum(report[s.key], 'payments') }}</td>
            <td class="text-end">{{ riel(sum(report[s.key], 'amount')) }}</td>
            <td class="text-end">100%</td>
          </tr>
        </tfoot>
      </table>
    </section>

    <!-- 👉 Days with payments, in two columns -->
    <section class="rpt-days">
      <div class="rpt-caption-bar">ប្រាក់ប្រមូលបានប្រចាំថ្ងៃ <small>COLLECTED PER DAY</small></div>
      <div class="rpt-grid">
        <table v-for="(half, i) in dayHalves" :key="i" class="rpt-table">
          <thead>
            <tr>
              <th>ថ្ងៃ <small>DATE</small></th>
              <th class="text-end">ចំនួន <small>PAYMENTS</small></th>
              <th class="text-end">ទឹកប្រាក់ <small>AMOUNT</small> ៛</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="day in half" :key="day.date">
              <td>{{ d(day.date) }}</td>
              <td class="text-end">{{ day.payments }}</td>
              <td class="text-end">{{ riel(day.amount) }}</td>
            </tr>
            <tr v-if="!half.length"><td colspan="3" class="text-center">-</td></tr>
          </tbody>
        </table>
      </div>
      <div v-if="report.summary.reversed_count" class="rpt-note">
        * បង្វិលវិញ REVERSED: {{ report.summary.reversed_count }} · {{ riel(report.summary.reversed_amount) }} ៛ (មិនរាប់បញ្ចូល not included)
      </div>
    </section>

    <!-- 👉 Signatures -->
    <section class="rcp-sign rpt-sign">
      <div v-for="s in signatures" :key="s.en">
        <div>{{ s.kh }} <small>{{ s.en }}</small></div>
        <div class="rcp-sign-line" />
        <small>ឈ្មោះ / Name</small>
      </div>
    </section>
  </div>
</template>

<script setup>
import { fileHref } from "@/utils/fileHref";
import { printHeader } from "@/utils/printHeader";
import { riel } from "@/utils/waterOptions";
import { computed } from "vue";

const props = defineProps({
  report: { type: Object, required: true },
  company: { type: Object, default: null },
  // The branch for the header; defaults to the record's own.
  branch: { type: Object, default: null },
});

const head = computed(() => printHeader(props.company, props.branch || props.report?.branch));


const p2 = (n) => String(n).padStart(2, "0");
const d = (value) => {
  if (!value) return "";
  const [y, m, day] = String(value).slice(0, 10).split("-");

  return `${day}-${m}-${y}`;
};
const sum = (rows, key) => rows.reduce((s, r) => s + (r[key] || 0), 0);

const printedAt = computed(() => {
  const n = new Date();

  return `${p2(n.getDate())}-${p2(n.getMonth() + 1)}-${n.getFullYear()} ${p2(n.getHours())}:${p2(n.getMinutes())}`;
});

const kpis = computed(() => {
  const s = props.report.summary;
  const change = s.change_pct;

  return [
    { key: "collected", kh: "ប្រាក់ប្រមូលបាន", en: "COLLECTED", value: `${riel(s.collected)} ៛`, sub: `${s.customers} អតិថិជន customers` },
    { key: "payments", kh: "ចំនួនបង់", en: "PAYMENTS", value: riel(s.payments), sub: `មធ្យម avg ${riel(s.average)} ៛` },
    {
      key: "previous",
      kh: "ខែមុន",
      en: "PREVIOUS MONTH",
      value: `${riel(s.previous_collected)} ៛`,
      sub: change === null ? "-" : `${change >= 0 ? "▲" : "▼"} ${Math.abs(change)}%`,
    },
    {
      key: "best",
      kh: "ថ្ងៃប្រមូលបានច្រើនបំផុត",
      en: "BEST DAY",
      value: s.best_day?.amount ? d(s.best_day.date) : "-",
      sub: s.best_day?.amount ? `${riel(s.best_day.amount)} ៛` : "",
    },
  ];
});

// By branch only on an all-branches report that spans more than one.
const sections = computed(() => [
  ...((props.report?.by_branch?.length ?? 0) > 1
    ? [{ key: "by_branch", kh: "តាមសាខា", en: "BY BRANCH", column: "សាខា" }]
    : []),
  { key: "by_channel", kh: "តាមមធ្យោបាយបង់", en: "BY CHANNEL", column: "មធ្យោបាយ" },
  { key: "by_cashier", kh: "តាមអ្នកទទួលប្រាក់", en: "BY CASHIER", column: "អ្នកទទួល" },
  { key: "by_zone", kh: "តាមតំបន់", en: "BY ZONE", column: "តំបន់" },
  { key: "by_bill_month", kh: "តាមខែវិក្កយបត្រ", en: "BY BILL MONTH", column: "ខែ" },
]);

// Only the days that had payments, split over two side-by-side tables.
const dayHalves = computed(() => {
  const days = (props.report.by_day ?? []).filter((x) => x.amount || x.payments);
  const mid = Math.ceil(days.length / 2);

  return [days.slice(0, mid), days.slice(mid)];
});

const signatures = [
  { kh: "រៀបចំដោយ", en: "PREPARED BY" },
  { kh: "ពិនិត្យដោយ", en: "CHECKED BY" },
  { kh: "អនុម័តដោយ", en: "APPROVED BY" },
];
</script>
