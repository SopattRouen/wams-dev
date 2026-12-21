<template>
  <div>
    <!-- 👉 Filters -->
    <VCard class="mb-4 no-print">
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="2">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" :label="t.t('pages.debt_report.zone', 'Zone')" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="customerType" :items="waterOptions('customerType')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.debt_report.customer_type', 'Customer Type')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="minDays" :items="dayOptions" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.debt_report.overdue', 'Overdue')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VTextField v-model.number="minAmount" type="number" min="0" suffix="៛" clearable variant="outlined" :label="t.t('pages.debt_report.min_amount', 'Owes at least')" />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="load">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <VBtn
                v-if="hasPermission('export-debt-report')"
                v-tooltip="t.t('common.export', 'Export')"
                icon
                rounded="sm"
                variant="tonal"
                color="success"
                :loading="exporting"
                @click="exportExcel"
              >
                <VIcon icon="mdi-file-excel-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.print', 'Print')" icon rounded="sm" variant="tonal" color="primary" :disabled="!summary" @click="print">
                <VIcon icon="mdi-printer-outline" />
              </VBtn>
              <ListViewToggle v-model="listView" />
            </div>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <div v-if="summary" ref="printArea">
      <div class="mb-3">
        <h5 class="text-h5 font-weight-bold">{{ t.t('pages.debt_report.title', 'Outstanding Debt Report') }}</h5>
        <div class="text-body-2 text-medium-emphasis">
          {{ t.t('pages.debt_report.as_of', 'As of') }} {{ d(today) }}
        </div>
      </div>

      <!-- 👉 KPIs -->
      <VRow dense>
        <VCol v-for="card in kpis" :key="card.key" cols="12" sm="6" lg="3">
          <VCard class="h-100">
            <VCardText class="d-flex align-start gap-3">
              <VAvatar :color="card.color" variant="tonal" rounded size="44">
                <VIcon :icon="card.icon" size="24" />
              </VAvatar>
              <div>
                <div class="text-body-2 text-medium-emphasis">{{ card.title }}</div>
                <div class="text-h5 font-weight-bold">{{ card.value }}</div>
                <div class="text-caption text-medium-emphasis">{{ card.sub }}</div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- 👉 Aging + zones -->
      <VRow dense class="mt-2">
        <VCol cols="12" md="5">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.debt_report.aging', 'Debt by Age') }}</VCardTitle>
              <VCardSubtitle>{{ t.t('pages.debt_report.aging_hint', 'Days past each bill\'s due date') }}</VCardSubtitle>
            </VCardItem>
            <VCardText>
              <div v-for="b in bucketDefs" :key="b.key" class="mb-3">
                <div class="d-flex justify-space-between text-body-2">
                  <span><VBadge dot inline :color="b.color" class="me-1" />{{ b.title }}</span>
                  <strong>{{ riel(summary.buckets[b.key]) }} ៛</strong>
                </div>
                <VProgressLinear :model-value="share(summary.buckets[b.key])" :color="b.color" height="8" rounded />
              </div>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="12" md="7">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.debt_report.by_zone', 'By Zone') }}</VCardTitle>
            </VCardItem>
            <VTable>
              <thead>
                <tr>
                  <th>{{ t.t('pages.debt_report.zone', 'Zone') }}</th>
                  <th class="text-end">{{ t.t('pages.debt_report.connections', 'Connections') }}</th>
                  <th class="text-end">{{ t.t('pages.debt_report.outstanding', 'Outstanding (៛)') }}</th>
                  <th class="text-end">{{ t.t('pages.debt_report.overdue_amount', 'Overdue (៛)') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="z in byZone" :key="z.zone">
                  <td><VChip color="primary" variant="tonal">{{ z.zone }}</VChip></td>
                  <td class="text-end">{{ z.connections }}</td>
                  <td class="text-end font-weight-medium">{{ riel(z.amount) }}</td>
                  <td class="text-end text-error">{{ riel(z.amount - z.buckets.not_due) }}</td>
                </tr>
                <tr v-if="!byZone.length">
                  <td colspan="4" class="text-center text-medium-emphasis py-4">{{ t.t('pages.home.nobody_owes', 'Nobody owes anything 🎉') }}</td>
                </tr>
              </tbody>
              <tfoot v-if="byZone.length">
                <tr class="font-weight-bold">
                  <td>{{ t.t('pages.collection_report.total', 'Total') }}</td>
                  <td class="text-end">{{ summary.connections }}</td>
                  <td class="text-end">{{ riel(summary.total) }}</td>
                  <td class="text-end text-error">{{ riel(summary.overdue) }}</td>
                </tr>
              </tfoot>
            </VTable>
          </VCard>
        </VCol>
      </VRow>

      <!-- 👉 Debtors -->
      <VCard class="mt-4">
        <VCardText class="d-flex align-center justify-space-between flex-wrap gap-3">
          <div class="text-body-1 font-weight-medium">{{ t.t('pages.debt_report.debtors', 'Connections Owing') }}</div>
          <!-- 👉 Sort: chips wrap instead of squeezing long (Khmer) labels -->
          <div class="d-flex align-center flex-wrap gap-2 no-print">
            <span class="text-body-2 text-medium-emphasis">{{ t.t('pages.debt_report.sort_by', 'Sort by') }}</span>
            <VChipGroup v-model="sort" mandatory color="primary" class="py-0">
              <VChip v-for="o in sortOptions" :key="o.value" :value="o.value" :prepend-icon="o.icon" variant="outlined">
                {{ o.title }}
              </VChip>
            </VChipGroup>
          </div>
        </VCardText>
        <ListTable
        :grid="listView === 'grid'"
          :items-per-page="perPage"
          :page="page"
          :items-length="total"
          :headers="headers"
          :items="rows"
          :loading="loading"
          :items-per-page-options="[20, 50, 100, 200]"
          @update:page="(v) => { page = v; load(); }"
          @update:items-per-page="(v) => { perPage = v; page = 1; load(); }"
        >
          <template #item.customer="{ item }">
            <span class="font-weight-medium">{{ item.customer }}</span>
          </template>
          <template #item.phone="{ item }">
            <span class="text-no-wrap">{{ item.phone || '-' }}</span>
          </template>
          <template #item.zone="{ item }">
            <VChip color="primary" variant="tonal">{{ item.zone }}</VChip>
          </template>
          <template #item.months="{ item }">
            <VChip :color="item.months >= 3 ? 'error' : item.months === 2 ? 'warning' : 'secondary'" variant="tonal">
              {{ item.months }} {{ t.t('pages.debt_report.months_short', 'mo') }}
            </VChip>
          </template>
          <template #item.days_overdue="{ item }">
            <span :class="item.days_overdue > 60 ? 'text-error font-weight-bold' : item.days_overdue > 0 ? 'text-warning' : 'text-medium-emphasis'">
              {{ item.days_overdue ? `${item.days_overdue} ${t.t('pages.debt_report.days', 'days')}` : t.t('pages.debt_report.not_due', 'Not due') }}
            </span>
          </template>
          <template #item.last_payment_date="{ item }">
            <span :class="item.last_payment_date ? '' : 'text-error'">
              {{ item.last_payment_date ? d(item.last_payment_date) : t.t('pages.debt_report.never', 'Never') }}
            </span>
          </template>
          <template #item.aging="{ item }">
            <div class="aging-bar" :title="agingTitle(item)">
              <div
                v-for="b in bucketDefs"
                :key="b.key"
                :style="{ inlineSize: `${(item.buckets[b.key] * 100) / item.amount}%`, background: `rgb(var(--v-theme-${b.color}))` }"
              />
            </div>
          </template>
          <template #item.amount="{ item }">
            <strong class="text-error text-no-wrap">{{ riel(item.amount) }} ៛</strong>
            <!-- 👉 Part carried as debt from older invoices -->
            <div v-if="item.carried_amount" class="text-caption text-no-wrap">
              <span class="text-primary">{{ t.t('water.invoiceStatus.carried', 'Carried as Debt') }} {{ riel(item.carried_amount) }} ៛</span>
              <div class="text-medium-emphasis">
                {{ t.t('pages.debt_report.carried_from', 'From') }}
                <template v-for="(c, i) in item.carried_from" :key="c.id">
                  <span v-if="i">, </span>
                  <a v-if="hasPermission('view-invoices')" href="#" @click.prevent="openInvoiceId(c.id)">{{ c.invoice_number }}</a>
                  <span v-else>{{ c.invoice_number }}</span>
                </template>
              </div>
            </div>
          </template>
          <template #item.action="{ item }">
            <div class="d-flex no-print">
              <VBtn v-if="hasPermission('view-invoices')" v-tooltip="t.t('pages.debt_report.view_invoice', 'Latest invoice')" icon variant="text" @click="openInvoice(item)">
                <VIcon icon="mdi-file-document-outline" />
              </VBtn>
              <VBtn v-if="hasPermission('create-payments')" v-tooltip="t.t('pages.invoices.receive_payment', 'Receive Payment')" icon variant="text" color="success" @click="receivePayment(item)">
                <VIcon icon="mdi-cash" />
              </VBtn>
            </div>
          </template>
        </ListTable>
      </VCard>
    </div>

    <VCard v-else-if="loading" class="pa-6">
      <VSkeletonLoader type="card, table" />
    </VCard>

    <InvoiceDetailDialog v-model="dialogInvoice" :item-id="selectedInvoiceId" :refetch="load" />
    <PaymentFormDialog v-model="dialogPayment" :customer-id="selectedCustomerId" :refetch="load" />
  </div>
</template>

<script setup>
import { localToday } from "@/utils/today";
import { useListView } from "@/composables/useListView";
import InvoiceDetailDialog from "@/components/customs/invoice/InvoiceDetailDialog.vue";
import PaymentFormDialog from "@/components/customs/payment/PaymentFormDialog.vue";
import { downloadBase64Excel } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { printElement } from "@/utils/printElement";
import { riel, waterOptions } from "@/utils/waterOptions";
import { computed, onMounted, ref, watch } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [searchQuery.value, customerType.value, minDays.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  branchId.value = null;
  zoneIds.value = [];
  customerType.value = null;
  minDays.value = null;
};

const d = (v) => formatDateBySelectedFormat(v, false);
const today = localToday();

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FILTERS
// Branch + zones (empty = all).
const branchId = ref(null);
const zoneIds = ref([]);
const customerType = ref(null);
const minDays = ref(null);
const minAmount = ref(null);
const searchQuery = ref("");
const sort = ref("amount");
const sortOptions = computed(() => [
  { value: "amount", title: t.t("pages.debt_report.sort_amount", "Amount"), icon: "mdi-sort-numeric-descending" },
  { value: "days", title: t.t("pages.debt_report.sort_days", "Oldest"), icon: "mdi-clock-outline" },
  { value: "location", title: t.t("pages.debt_report.sort_location", "Location"), icon: "mdi-map-marker-outline" },
]);
const zones = ref([]);

const dayOptions = computed(() => [
  { title: t.t("pages.debt_report.any_overdue", "Overdue (any)"), value: 1 },
  { title: t.t("pages.debt_report.over_30", "Over 30 days"), value: 31 },
  { title: t.t("pages.debt_report.over_60", "Over 60 days"), value: 61 },
  { title: t.t("pages.debt_report.over_90", "Over 90 days"), value: 91 },
]);

const bucketDefs = computed(() => [
  { key: "not_due", title: t.t("pages.debt_report.not_due", "Not due"), color: "success" },
  { key: "d1_30", title: t.t("pages.debt_report.d1_30", "1–30 days"), color: "info" },
  { key: "d31_60", title: t.t("pages.debt_report.d31_60", "31–60 days"), color: "warning" },
  { key: "d61_90", title: t.t("pages.debt_report.d61_90", "61–90 days"), color: "error" },
  { key: "d90_plus", title: t.t("pages.debt_report.d90_plus", "90+ days"), color: "secondary" },
]);

const headers = computed(() => [
  { title: t.t("pages.debt_report.customer_code", "Code"), key: "customer_code", sortable: false },
  { title: t.t("pages.debt_report.customer", "Customer"), key: "customer", sortable: false },
  { title: t.t("pages.debt_report.location", "Location"), key: "location_code", sortable: false },
  { title: t.t("pages.debt_report.phone", "Phone"), key: "phone", sortable: false },
  { title: t.t("pages.debt_report.zone", "Zone"), key: "zone", sortable: false },
  { title: t.t("pages.debt_report.months", "Unpaid"), key: "months", sortable: false },
  { title: t.t("pages.debt_report.overdue", "Overdue"), key: "days_overdue", sortable: false },
  { title: t.t("pages.debt_report.last_payment", "Last Payment"), key: "last_payment_date", sortable: false },
  { title: t.t("pages.debt_report.aging", "Debt by Age"), key: "aging", sortable: false, minWidth: 140, headerProps: { class: "text-no-wrap" } },
  { title: t.t("pages.debt_report.outstanding", "Outstanding (៛)"), key: "amount", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 100 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATE
const summary = ref(null);
const byZone = ref([]);
const rows = ref([]);
const total = ref(0);
const page = ref(1);
const perPage = ref(20);
const loading = ref(false);
const exporting = ref(false);
const printArea = ref();
const dialogInvoice = ref(false);
const dialogPayment = ref(false);
const selectedInvoiceId = ref(null);
const selectedCustomerId = ref(null);

const filterParams = () => {
  const p = new URLSearchParams({ sort: sort.value });
  if (branchId.value) p.append("branch_id", branchId.value);
  zoneIds.value.forEach((id) => p.append("zone_ids[]", id));
  if (customerType.value) p.append("customer_type", customerType.value);
  if (minDays.value) p.append("min_days", minDays.value);
  if (minAmount.value) p.append("min_amount", minAmount.value);
  if (searchQuery.value) p.append("keyword", searchQuery.value);
  return p;
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: LOAD / EXPORT / PRINT
const load = async () => {
  loading.value = true;
  try {
    const p = filterParams();
    p.append("page", page.value);
    p.append("per_page", perPage.value);
    const res = await axiosInstance.get(`/report/debt?${p.toString()}`);
    summary.value = res.data.summary;
    byZone.value = res.data.by_zone;
    rows.value = res.data.data;
    total.value = res.data.meta.total;
  } catch (error) {
    console.error("Error loading debt report:", error);
  } finally {
    loading.value = false;
  }
};

const exportExcel = async () => {
  exporting.value = true;
  try {
    const res = await axiosInstance.get(`/report/debt/export?${filterParams().toString()}`);
    downloadBase64Excel(res.data.data, res.data.filename);
  } catch (error) {
    console.error("Error exporting debt report:", error);
  } finally {
    exporting.value = false;
  }
};

const print = () => printElement(printArea.value, `debt-report-${today}`);

let timer;
watch([branchId, zoneIds, customerType, minDays, minAmount, searchQuery, sort], () => {
  clearTimeout(timer);
  timer = setTimeout(() => {
    page.value = 1;
    load();
  }, 350);
});

onMounted(async () => {
  load();
  const res = await axiosInstance.get("/zone/options");
  zones.value = res.data.data;
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: HELPERS
const share = (amount) => (summary.value?.total ? (amount * 100) / summary.value.total : 0);

const agingTitle = (item) =>
  bucketDefs.value.filter((b) => item.buckets[b.key]).map((b) => `${b.title}: ${riel(item.buckets[b.key])} ៛`).join("\n");

const kpis = computed(() => {
  const s = summary.value;
  if (!s) return [];
  return [
    {
      key: "total",
      title: t.t("pages.debt_report.total", "Total outstanding"),
      value: `${riel(s.total)} ៛`,
      sub: `${s.connections} ${t.t("pages.home.connections_owing", "connections owing")} · ${s.customers} ${t.t("pages.debt_report.customers", "customers")}`,
      icon: "mdi-alert-outline",
      color: "error",
    },
    {
      key: "overdue",
      title: t.t("pages.debt_report.overdue_total", "Overdue"),
      value: `${riel(s.overdue)} ៛`,
      sub: `${s.total ? Math.round((s.overdue * 100) / s.total) : 0}% ${t.t("pages.debt_report.of_debt", "of the debt")}`,
      icon: "mdi-clock-alert-outline",
      color: "warning",
    },
    {
      key: "carried",
      title: t.t("water.invoiceStatus.carried", "Carried as Debt"),
      value: `${riel(s.carried)} ៛`,
      sub: `${s.carried_connections} ${t.t("pages.debt_report.carried_hint", "connections with debt from older invoices")}`,
      icon: "mdi-swap-horizontal",
      color: "primary",
    },
    {
      key: "average",
      title: t.t("pages.debt_report.average", "Average per connection"),
      value: `${riel(s.average)} ៛`,
      sub: t.t("pages.debt_report.average_hint", "among connections owing"),
      icon: "mdi-calculator-variant-outline",
      color: "info",
    },
  ];
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ACTIONS
const openInvoiceId = (id) => {
  selectedInvoiceId.value = id;
  dialogInvoice.value = true;
};

const openInvoice = (item) => {
  selectedInvoiceId.value = item.invoice_id;
  dialogInvoice.value = true;
};

const receivePayment = (item) => {
  selectedCustomerId.value = item.customer_id;
  dialogPayment.value = true;
};
</script>

<style scoped>
.aging-bar {
  display: flex;
  overflow: hidden;
  border-radius: 4px;
  background: rgba(var(--v-theme-on-surface), 0.08);
  block-size: 8px;
  inline-size: 120px;
}
</style>
