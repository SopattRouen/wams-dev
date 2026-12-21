<template>
  <!-- A customer with several connections: one page listing their invoices
       of the period (one per connection) and the total to pay, printed
       before those invoices. Bilingual labels, like the invoice form. -->
  <div class="inv-sheet cs-sheet">
    <header class="inv-head">
      <img v-if="head.logo" :src="fileHref(head.logo)" alt="" class="inv-logo" />
      <div class="inv-company">{{ head.name }}</div>
      <div v-if="head.branchName" class="inv-branch">{{ head.branchName }}</div>
      <div v-if="head.address">{{ head.address }}</div>
      <div v-if="head.phones">លេខប្រធាន ៖ {{ head.phones }}</div>
    </header>

    <h2 class="cs-title">សេចក្តីសង្ខេបវិក្កយបត្រ<small>INVOICE SUMMARY</small></h2>

    <section class="cs-customer">
      <div>
        <div>អតិថិជន&nbsp; <b>{{ customer?.customer_code }}</b></div>
        <div class="cs-name">{{ customer?.full_name }}</div>
        <div>{{ address }}</div>
      </div>
      <div class="cs-period">
        <div>ខែ <small>PERIOD</small></div>
        <b>{{ period }}</b>
        <div class="cs-count">{{ invoices.length }} ទីតាំង <small>LOCATIONS</small></div>
      </div>
    </section>

    <table class="cs-table">
      <thead>
        <tr>
          <th>លេខវិក្កយបត្រ<small>INVOICE NO</small></th>
          <th>លេខទីតាំង<small>LOCATION</small></th>
          <th>នាឡិកាស្ទង់<small>METER</small></th>
          <th class="cs-num">បរិមាណ<small>m³</small></th>
          <th class="cs-num">ថ្លៃខែនេះ<small>CHARGES</small></th>
          <th class="cs-num">ត្រូវបង់<small>TOTAL DUE</small></th>
          <th>ផុតកំណត់<small>DUE DATE</small></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="i in invoices" :key="i.id">
          <td class="cs-bold">{{ i.invoice_number }}</td>
          <td>{{ i.location_code }}</td>
          <td>{{ i.meter_number }}</td>
          <td class="cs-num">{{ riel(i.consumption) }}</td>
          <td class="cs-num">{{ riel(i.current_charges) }}</td>
          <td class="cs-num cs-bold">{{ riel(i.total_due - (i.amount_paid || 0)) }}</td>
          <td>{{ d(i.due_date) }}</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="3">សរុប <small>TOTAL</small></td>
          <td class="cs-num">{{ riel(sum('consumption')) }}</td>
          <td class="cs-num">{{ riel(sum('current_charges')) }}</td>
          <td class="cs-num">{{ riel(owed) }} ៛</td>
          <td />
        </tr>
      </tfoot>
    </table>

    <p class="cs-note">
      វិក្កយបត្រនីមួយៗសម្រាប់ទីតាំងនីមួយៗ មាននៅទំព័របន្ទាប់។ អាចបង់ទាំងអស់ក្នុងពេលតែមួយ។
      <br />
      <small>Each location's invoice follows on the next pages. They can all be paid together.</small>
    </p>
  </div>
</template>

<script setup>
import { fileHref } from "@/utils/fileHref";
import { printHeader } from "@/utils/printHeader";
import { riel } from "@/utils/waterOptions";
import { computed } from "vue";

const props = defineProps({
  // The customer's invoices of one period (same customer).
  invoices: { type: Array, required: true },
  company: { type: Object, default: null },
});

const first = computed(() => props.invoices[0] ?? {});
const customer = computed(() => first.value.customer);
const head = computed(() => printHeader(props.company, first.value.branch));
const period = computed(() => {
  const p = first.value.billing_period;
  return p ? `${String(p.month).padStart(2, "0")}/${p.year}` : "";
});
const address = computed(() => {
  const c = customer.value ?? {};
  if (c.address_short) return c.address_short;
  return [c.village && `ភូមិ${c.village}`, c.commune && `ឃុំ${c.commune}`].filter(Boolean).join(" ");
});

const sum = (key) => props.invoices.reduce((s, i) => s + (Number(i[key]) || 0), 0);
// Still to pay on these invoices.
const owed = computed(() => props.invoices.reduce((s, i) => s + (Number(i.total_due) || 0) - (Number(i.amount_paid) || 0), 0));

// dd-mm-yyyy, as on the paper form.
const d = (value) => {
  if (!value) return "";
  const [y, m, day] = String(value).slice(0, 10).split("-");
  return `${day}-${m}-${y}`;
};
</script>

<style lang="scss">
.cs-sheet {
  small {
    display: block;
    font-size: 7.5pt;
    letter-spacing: 0.03em;
    opacity: 0.75;
  }

  .cs-title {
    margin-block: 5mm 4mm;
    color: var(--inv-blue);
    font-size: 15pt;
    text-align: center;
  }

  .cs-customer {
    display: flex;
    justify-content: space-between;
    padding: 3mm 4mm;
    border: 1px solid var(--inv-blue-light);
    border-radius: 2mm;
    margin-block-end: 5mm;
  }

  .cs-name {
    font-size: 13pt;
    font-weight: 700;
  }

  .cs-period {
    text-align: end;

    small {
      display: inline;
    }

    b {
      font-size: 14pt;
    }
  }

  .cs-table {
    border-collapse: collapse;
    inline-size: 100%;

    th,
    td {
      padding: 1.5mm 2mm;
      border: 1px solid var(--inv-blue-light);
      text-align: start;
      vertical-align: middle;
    }

    th {
      background: var(--inv-blue);
      color: #fff;
      font-weight: 600;
      line-height: 1.3;
    }

    tfoot td {
      background: #eef4fa;
      font-size: 12pt;
      font-weight: 700;

      small {
        display: inline;
      }
    }
  }

  .cs-num {
    text-align: end !important;
    white-space: nowrap;
  }

  .cs-bold {
    font-weight: 700;
  }

  .cs-note {
    margin-block-start: 5mm;
    font-size: 9.5pt;
  }
}
</style>
