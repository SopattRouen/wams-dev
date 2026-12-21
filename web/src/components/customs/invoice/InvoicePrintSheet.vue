<template>
  <div class="inv-sheet">
    <!-- The paper invoice (A4), as printed and handed to the customer: header,
       customer & invoice info, readings and charges, payment channels,
       totals, then a tear-off stub kept by the cashier. The labels are the
       printed form's own bilingual text, so they don't follow the UI language. -->
    <!-- 👉 Company -->
    <header class="inv-head">
      <img v-if="head.logo" :src="fileHref(head.logo)" alt="" class="inv-logo" />
      <div class="inv-company">{{ head.name }}</div>
      <div v-if="head.branchName" class="inv-branch">{{ head.branchName }}</div>
      <div v-if="head.address">{{ head.address }}</div>
      <div v-if="head.phones">លេខប្រធាន ៖ {{ head.phones }}</div>
    </header>

    <!-- 👉 Customer & invoice -->
    <section class="inv-info">
      <div class="inv-customer">
        <div class="inv-barcode" v-html="barcode" />
        <div>អតិថិជន&nbsp; {{ invoice.customer?.customer_code }}</div>
        <div>{{ invoice.customer?.full_name }}</div>
        <div>{{ address }}</div>
        <div class="inv-italic">ថ្ងៃចាប់ផ្តើមទទួលប្រាក់ :&nbsp; {{ d(invoice.payment_start_date) }}</div>
      </div>
      <table class="inv-meta">
        <tbody>
          <tr><th><div class="inv-lbl"><span>លេខវិក្កយបត្រ</span><small>INVOICE NO</small></div></th><td class="inv-bold">{{ invoice.invoice_number }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ថ្ងៃចេញ</span><small>INVOICE DATE</small></div></th><td>{{ d(invoice.invoice_date) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>តំបន់</span><small>AREA</small></div></th><td>{{ invoice.zone_label }}</td></tr>
          <tr><th><div class="inv-lbl"><span>លេខទីតាំង</span><small>LOCATION</small></div></th><td class="inv-bold">{{ invoice.location_code }}</td></tr>
          <tr><th><div class="inv-lbl"><span>គិតចាប់ពីថ្ងៃទី</span><small>FROM</small></div></th><td>{{ d(invoice.period_from) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ដល់ថ្ងៃទី</span><small>TO</small></div></th><td>{{ d(invoice.period_to) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ទំហំ</span><small>METER SIZE</small></div></th><td>{{ invoice.meter_size }}</td></tr>
        </tbody>
      </table>
    </section>

    <!-- 👉 Readings & charges -->
    <section class="inv-lines">
      <div class="inv-row inv-row-head">
        <div>លេខនាឡិកាស្ទង់<small>METER</small></div>
        <div>អំណានចាស់<small>PREVIOUS</small></div>
        <div>អំណានថ្មី<small>CURRENT</small></div>
        <div>បរិមាណប្រើប្រាស់<small>CONSUMPTION</small></div>
        <div>តម្លៃឯកត្តា<small>RATE</small></div>
        <div>តម្លៃសរុប<small>AMOUNT</small></div>
      </div>

      <div class="inv-body">
        <div class="inv-balance">
          <div class="inv-balance-date">{{ invoice.last_payment_date ? d(invoice.last_payment_date) : '' }}</div>
          <div class="inv-balance-lines">
            <div><span>ប្រាក់ជំពាក់ពេលមុន Balance brought forward : ៛</span><b>{{ riel(invoice.balance_brought_forward) }}</b></div>
            <div><span>ប្រាក់បានទទួល Payment Receive - THANK YOU : ៛</span><b>{{ riel(invoice.payment_received) }}</b></div>
            <div><span>ជំពាក់សរុបនៅថ្ងៃធ្វើវិក្កយបត្រ Balance as at billing date : ៛</span><b>{{ riel(invoice.balance_at_billing_date) }}</b></div>
          </div>
        </div>

        <div class="inv-row">
          <div class="inv-center">{{ invoice.meter_number }}</div>
          <div>{{ riel(invoice.previous_reading) }}</div>
          <div>{{ riel(invoice.current_reading) }}</div>
          <div>{{ riel(invoice.consumption) }}</div>
          <div />
          <div />
        </div>

        <div v-for="item in usageItems" :key="item.id" class="inv-row">
          <div />
          <div>{{ riel(item.from_m3) }}</div>
          <div>{{ riel(item.to_m3 ?? item.from_m3 + item.quantity) }}</div>
          <div>{{ riel(item.quantity) }}</div>
          <div>{{ riel(item.rate) }} ៛</div>
          <div>{{ riel(item.amount) }}</div>
        </div>

        <div v-for="item in otherItems" :key="item.id" class="inv-row">
          <div class="inv-italic inv-left">{{ item.description || waterLabel('invoiceItemType', item.item_type) }}</div>
          <div />
          <div />
          <div />
          <div>{{ riel(item.rate) }} ៛</div>
          <div>{{ riel(item.amount) }}</div>
        </div>
      </div>
    </section>

    <!-- 👉 Payment channels -->
    <section v-if="channels.length" class="inv-channels">
      <span class="inv-bold">អតិថិជនអាចវេរឬបង់ប្រាក់បានតាមរយៈ:</span>
      <template v-for="c in channels" :key="c.id">
        <img v-if="c.logo_path" :src="fileHref(c.logo_path)" :alt="c.name" />
        <span v-else class="inv-bold">{{ c.name }}</span>
      </template>
    </section>

    <!-- 👉 Notes & totals -->
    <section class="inv-foot">
      <div class="inv-notes">
        <div class="inv-bar" />
        <div class="inv-notes-text">
          <div>ចំណាំ</div>
          <div v-for="(line, i) in notes" :key="i">* {{ line }}</div>
        </div>
      </div>
      <table class="inv-totals">
        <tbody>
          <tr class="inv-dark"><th><div class="inv-lbl"><span>បំណុលសរុប</span><small>TOTAL BALANCE</small></div></th><td><span>៛</span>{{ riel(invoice.total_balance) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ប្រាក់ត្រូវបង់</span><small>TOTAL DUE</small></div></th><td class="inv-big"><span>៛</span>{{ riel(invoice.total_due) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ថ្ងៃផុតកំណត់</span><small>DUE DATE</small></div></th><td class="inv-center">{{ d(invoice.due_date) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ថ្ងៃបង់ប្រាក់</span><small>PAY DATE</small></div></th><td /></tr>
          <tr><th><div class="inv-lbl"><span>ប្រាក់បានបង់</span><small>PAY AMOUNT</small></div></th><td /></tr>
        </tbody>
      </table>
    </section>

    <!-- 👉 Tear-off stub -->
    <div class="inv-cut" />
    <section class="inv-stub">
      <div class="inv-stub-info">
        <div class="inv-barcode" v-html="barcode" />
        <table>
          <tbody>
            <tr><th>វិក្កយបត្រ</th><td>ខែ {{ invoice.billing_period?.month }} ឆ្នាំ {{ invoice.billing_period?.year }} - {{ invoice.invoice_number }}</td></tr>
            <tr><th>អតិថិជន</th><td>{{ invoice.customer?.customer_code }} {{ invoice.customer?.full_name }}<br>- {{ address }}</td></tr>
            <tr><th>លេខទីតាំង</th><td class="inv-bold">{{ invoice.location_code }}</td></tr>
            <tr><th>នាឡិកាស្ទង់</th><td class="inv-bold">{{ invoice.meter_number }}</td></tr>
          </tbody>
        </table>
      </div>
      <table class="inv-totals">
        <tbody>
          <tr><th><div class="inv-lbl"><span>ប្រាក់ត្រូវបង់</span><small>TOTAL DUE</small></div></th><td><span>៛</span>{{ riel(invoice.total_due) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ថ្ងៃបង់ប្រាក់</span><small>PAY DATE</small></div></th><td /></tr>
          <tr><th><div class="inv-lbl"><span>ប្រាក់បានបង់</span><small>PAY AMOUNT</small></div></th><td><span>៛</span></td></tr>
          <tr><th><div class="inv-lbl"><span>អ្នកទទួលប្រាក់</span><small>RECEIVER</small></div></th><td /></tr>
        </tbody>
      </table>
    </section>
  </div>
</template>

<script setup>
import { barcode128Svg } from "@/utils/barcode128";
import { fileHref } from "@/utils/fileHref";
import { printHeader } from "@/utils/printHeader";
import { riel, waterLabel } from "@/utils/waterOptions";
import { computed } from "vue";

const props = defineProps({
  invoice: { type: Object, required: true },
  company: { type: Object, default: null },
  // The branch for the header; defaults to the record's own.
  branch: { type: Object, default: null },
  channels: { type: Array, default: () => [] },
});

const head = computed(() => printHeader(props.company, props.branch || props.invoice?.branch));


// dd-mm-yyyy, as on the paper form.
const d = (value) => {
  if (!value) return "";
  const [y, m, day] = String(value).slice(0, 10).split("-");

  return `${day}-${m}-${y}`;
};

const barcode = computed(() => barcode128Svg(props.invoice.invoice_number));

const address = computed(() => {
  const c = props.invoice.customer ?? {};
  // address_short: house, street, village, commune, as the API builds it.
  if (c.address_short) return c.address_short;

  return [c.village && `ភូមិ${c.village}`, c.commune && `ឃុំ${c.commune}`].filter(Boolean).join(" ");
});

const usageItems = computed(() => (props.invoice.items ?? []).filter((i) => i.item_type === "water_usage"));
const otherItems = computed(() => (props.invoice.items ?? []).filter((i) => i.item_type !== "water_usage"));

// The branch's own footer notes, else the company's.
const notes = computed(() =>
  String((props.branch || props.invoice?.branch)?.invoice_notes_kh || props.company?.invoice_notes_kh || "")
    .split("\n")
    .map((l) => l.trim())
    .filter(Boolean),
);
</script>
