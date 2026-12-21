<template>
  <div class="inv-sheet rcp-sheet">
    <!-- The paper payment receipt (A5), in the invoice's style: company header,
       customer & receipt info, the invoices paid, total received, signatures.
       Labels are the printed form's bilingual text. Styles: _print-sheet.scss -->
    <div v-if="payment.status === 'reversed'" class="rcp-void">VOID</div>

    <!-- 👉 Company -->
    <header class="inv-head">
      <img v-if="head.logo" :src="fileHref(head.logo)" alt="" class="inv-logo" />
      <div class="inv-company">{{ head.name }}</div>
      <div v-if="head.branchName" class="inv-branch">{{ head.branchName }}</div>
      <div v-if="head.address">{{ head.address }}</div>
      <div v-if="head.phones">លេខប្រធាន ៖ {{ head.phones }}</div>
    </header>

    <div class="rcp-title">បង្កាន់ដៃទទួលប្រាក់ <small>PAYMENT RECEIPT</small></div>

    <!-- 👉 Customer & receipt -->
    <section class="inv-info">
      <div class="inv-customer">
        <div class="inv-barcode" v-html="barcode" />
        <div>អតិថិជន&nbsp; {{ payment.customer?.customer_code }}</div>
        <div>{{ payment.customer?.full_name }}</div>
        <div>{{ address }}</div>
        <div v-if="payment.customer?.phone">{{ payment.customer.phone }}</div>
      </div>
      <table class="inv-meta">
        <tbody>
          <tr><th><div class="inv-lbl"><span>លេខបង្កាន់ដៃ</span><small>RECEIPT NO</small></div></th><td class="inv-bold">{{ payment.receipt_number }}</td></tr>
          <tr><th><div class="inv-lbl"><span>ថ្ងៃបង់ប្រាក់</span><small>PAY DATE</small></div></th><td>{{ dateTime(payment.payment_date) }}</td></tr>
          <tr><th><div class="inv-lbl"><span>បង់តាមរយៈ</span><small>PAID BY</small></div></th><td>{{ payment.payment_channel?.name }}</td></tr>
          <tr v-if="payment.reference_number"><th><div class="inv-lbl"><span>លេខយោង</span><small>REFERENCE</small></div></th><td>{{ payment.reference_number }}</td></tr>
        </tbody>
      </table>
    </section>

    <!-- 👉 Invoices paid -->
    <section class="inv-lines">
      <div class="inv-row inv-row-head">
        <div>វិក្កយបត្រ<small>INVOICE</small></div>
        <div>ខែ<small>MONTH</small></div>
        <div>លេខទីតាំង<small>LOCATION</small></div>
        <div>នាឡិកា<small>METER</small></div>
        <div>ប្រាក់បានបង់<small>PAID</small></div>
        <div>នៅសល់<small>BALANCE</small></div>
      </div>
      <div class="inv-body">
        <div v-for="a in payment.allocations" :key="a.id" class="inv-row">
          <div>{{ a.invoice?.invoice_number }}</div>
          <div>{{ month(a.invoice?.billing_period) }}</div>
          <div>{{ a.invoice?.location_code }}</div>
          <div>{{ a.invoice?.meter_number }}</div>
          <div>{{ riel(a.amount) }} ៛</div>
          <div>{{ riel(Math.max(0, (a.invoice?.total_due ?? 0) - (a.invoice?.amount_paid ?? 0))) }} ៛</div>
        </div>
      </div>
    </section>

    <!-- 👉 Total -->
    <section class="inv-foot">
      <div class="rcp-words">
        {{ amountInWords(payment.amount) }} riel
        <div v-if="payment.notes" class="mt-1">{{ payment.notes }}</div>
      </div>
      <table class="inv-totals">
        <tbody>
          <tr class="inv-dark"><th><div class="inv-lbl"><span>ប្រាក់បានទទួល</span><small>TOTAL RECEIVED</small></div></th><td class="inv-big"><span>៛</span>{{ riel(payment.amount) }}</td></tr>
        </tbody>
      </table>
    </section>

    <!-- 👉 Signatures -->
    <section class="rcp-sign">
      <div>
        <div class="rcp-sign-line" />
        អតិថិជន <small>CUSTOMER</small>
      </div>
      <div>
        <div class="rcp-sign-line" />
        អ្នកទទួលប្រាក់ <small>RECEIVER</small>
        <div v-if="payment.entered_by_user || payment.receiver">{{ payment.entered_by_user?.name ?? payment.receiver.full_name }}</div>
      </div>
    </section>

    <div class="rcp-thanks">សូមអរគុណ! សូមរក្សាបង្កាន់ដៃនេះទុក។ Thank you! Please keep this receipt.</div>
  </div>
</template>

<script setup>
import { amountInWords } from "@/utils/amountInWords";
import { barcode128Svg } from "@/utils/barcode128";
import { fileHref } from "@/utils/fileHref";
import { printHeader } from "@/utils/printHeader";
import { riel } from "@/utils/waterOptions";
import { computed } from "vue";

const props = defineProps({
  payment: { type: Object, required: true },
  company: { type: Object, default: null },
  // The branch for the header; defaults to the record's own.
  branch: { type: Object, default: null },
});

const head = computed(() => printHeader(props.company, props.branch || props.payment?.branch));


// dd-mm-yyyy hh:mm in local time (the API sends UTC), as on the invoice;
// the time is left out when none was recorded (midnight).
const dateTime = (value) => {
  const dt = value ? new Date(value) : null;
  if (!dt || Number.isNaN(dt.getTime())) return value ?? "";
  const p = (n) => String(n).padStart(2, "0");
  const hm = `${p(dt.getHours())}:${p(dt.getMinutes())}`;

  return `${p(dt.getDate())}-${p(dt.getMonth() + 1)}-${dt.getFullYear()}${hm !== "00:00" ? ` ${hm}` : ""}`;
};

const month = (p) => (p ? `${String(p.month).padStart(2, "0")}/${p.year}` : "");

const barcode = computed(() => barcode128Svg(props.payment.receipt_number));

const address = computed(() => {
  const c = props.payment.customer ?? {};
  // address_short: house, street, village, commune, as the API builds it.
  if (c.address_short) return c.address_short;

  return [c.village && `ភូមិ${c.village}`, c.commune && `ឃុំ${c.commune}`].filter(Boolean).join(" ");
});
</script>
