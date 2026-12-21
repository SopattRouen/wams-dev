<template>
  <div>
    <!-- 👉 Filters -->
    <VCard class="mb-4 no-print">
      <VCardText>
        <VRow dense justify="end" class="list-toolbar">
          <VCol cols="6" sm="4" md="2">
            <VTextField v-model.number="year" type="number" variant="outlined" :label="t.t('pages.collection_report.year', 'Year')" />
          </VCol>
          <VCol cols="6" sm="4" md="2">
            <VSelect v-model="month" :items="MONTHS" variant="outlined" :label="t.t('pages.collection_report.month', 'Month')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" :label="t.t('pages.collection_report.zone', 'Zone')" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="channelId" :items="channels" item-title="name" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.collection_report.channel', 'Channel')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="cashierId" :items="cashiers" item-title="name" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.collection_report.cashier', 'Cashier')" />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn
                v-if="hasPermission('export-collection-report')"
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
              <VBtn v-tooltip="t.t('common.print', 'Print')" icon rounded="sm" variant="tonal" color="primary" :disabled="!report" @click="print">
                <VIcon icon="mdi-printer-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="secondary" :loading="loading" @click="load">
                <VIcon icon="mdi-refresh" />
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <div v-if="report">
      <!-- 👉 Title (shown on paper too) -->
      <div class="d-flex align-center justify-space-between flex-wrap gap-2 mb-3">
        <div>
          <h5 class="text-h5 font-weight-bold">{{ t.t('pages.collection_report.title', 'Monthly Collection Report') }} — {{ report.month.title }}</h5>
          <div class="text-body-2 text-medium-emphasis">
            {{ d(report.month.from) }} → {{ d(report.month.to) }}
            <span v-if="report.filter_label"> · {{ report.filter_label }}</span>
          </div>
        </div>
        <VChip v-if="report.summary.reversed_count" color="error" variant="tonal" prepend-icon="mdi-undo">
          {{ report.summary.reversed_count }} {{ t.t('pages.collection_report.reversed', 'reversed') }} · {{ riel(report.summary.reversed_amount) }} ៛
        </VChip>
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
                <div class="text-caption" :class="card.subClass ?? 'text-medium-emphasis'">{{ card.sub }}</div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- 👉 Daily chart -->
      <VCard class="mt-4">
        <VCardItem>
          <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.collection_report.by_day', 'Collected per Day') }}</VCardTitle>
        </VCardItem>
        <VCardText>
          <VueApexCharts type="bar" height="260" :options="dayOptions" :series="daySeries" />
        </VCardText>
      </VCard>

      <!-- 👉 Breakdowns -->
      <VRow dense class="mt-2">
        <VCol v-for="section in sections" :key="section.key" cols="12" md="6">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ section.title }}</VCardTitle>
            </VCardItem>
            <VTable>
              <thead>
                <tr>
                  <th>{{ section.column }}</th>
                  <th class="text-end">{{ t.t('pages.collection_report.payments', 'Payments') }}</th>
                  <th class="text-end">{{ t.t('pages.collection_report.amount', 'Amount (៛)') }}</th>
                  <th style="inline-size: 30%">{{ t.t('pages.collection_report.share', 'Share') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in report[section.key]" :key="row.name">
                  <td>{{ row.name }}</td>
                  <td class="text-end">{{ row.payments }}</td>
                  <td class="text-end font-weight-medium">{{ riel(row.amount) }}</td>
                  <td>
                    <div class="d-flex align-center gap-2">
                      <VProgressLinear :model-value="row.share" :color="section.color" height="6" rounded />
                      <small class="text-no-wrap">{{ row.share }}%</small>
                    </div>
                  </td>
                </tr>
                <tr v-if="!report[section.key].length">
                  <td colspan="4" class="text-center text-medium-emphasis py-4">{{ t.t('pages.collection_report.no_payments', 'No payments in this month') }}</td>
                </tr>
              </tbody>
              <tfoot v-if="report[section.key].length">
                <tr class="font-weight-bold">
                  <td>{{ t.t('pages.collection_report.total', 'Total') }}</td>
                  <td class="text-end">{{ sum(report[section.key], 'payments') }}</td>
                  <td class="text-end">{{ riel(sum(report[section.key], 'amount')) }}</td>
                  <td />
                </tr>
              </tfoot>
            </VTable>
          </VCard>
        </VCol>
      </VRow>
    </div>

    <VCard v-else-if="loading" class="pa-6">
      <VSkeletonLoader type="card, table" />
    </VCard>

    <!-- The paper report, printed instead of the screen view. -->
    <div class="d-none">
      <CollectionPrintSheet v-if="report" ref="sheetRef" :report="report" :company="company" :branch="branch" />
    </div>
  </div>
</template>

<script setup>
import CollectionPrintSheet from "@/components/customs/report/CollectionPrintSheet.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import { downloadBase64Excel } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { printElement } from "@/utils/printElement";
import { MONTHS, riel } from "@/utils/waterOptions";
import { computed, onMounted, ref, watch } from "vue";
import VueApexCharts from "vue3-apexcharts";
import { useTheme } from "vuetify";

const t = useTranslateStore();
const vuetifyTheme = useTheme();
const d = (v) => formatDateBySelectedFormat(v, false);
const sum = (rows, key) => rows.reduce((s, r) => s + (r[key] || 0), 0);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FILTERS (default: this month)
const now = new Date();
const year = ref(now.getFullYear());
const month = ref(now.getMonth() + 1);
// Branch: payments received in it. Zones: payments of invoices in them.
const branchId = ref(null);
const zoneIds = ref([]);
const channelId = ref(null);
const cashierId = ref(null);
const zones = ref([]);
const channels = ref([]);
const cashiers = ref([]);

const report = ref(null);
const loading = ref(false);
const exporting = ref(false);
const sheetRef = ref();
const company = ref(null);
const branch = ref(null);

const params = () => {
  const p = new URLSearchParams({ year: year.value, month: month.value });
  if (branchId.value) p.append("branch_id", branchId.value);
  zoneIds.value.forEach((id) => p.append("zone_ids[]", id));
  if (channelId.value) p.append("payment_channel_id", channelId.value);
  if (cashierId.value) p.append("cashier", cashierId.value);
  return p.toString();
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: LOAD / EXPORT / PRINT
const load = async () => {
  if (!year.value || !month.value) return;
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/report/collection?${params()}`);
    report.value = res.data.data;
    company.value = res.data.company;
    branch.value = res.data.branch ?? null;
    cashiers.value = res.data.cashiers ?? [];
  } catch (error) {
    console.error("Error loading report:", error);
  } finally {
    loading.value = false;
  }
};

const exportExcel = async () => {
  exporting.value = true;
  try {
    const res = await axiosInstance.get(`/report/collection/export?${params()}`);
    downloadBase64Excel(res.data.data, res.data.filename);
  } catch (error) {
    console.error("Error exporting report:", error);
  } finally {
    exporting.value = false;
  }
};

const print = () => printElement(sheetRef.value, `collection-${report.value?.month.key}`, { margin: "10mm" });

let timer;
watch([year, month, branchId, zoneIds, channelId, cashierId], () => {
  clearTimeout(timer);
  timer = setTimeout(load, 300);
});

onMounted(async () => {
  load();
  const [zoneRes, channelRes] = await Promise.all([
    axiosInstance.get("/zone/options"),
    axiosInstance.get("/payment-channel/options"),
  ]);
  zones.value = zoneRes.data.data;
  channels.value = channelRes.data.data;
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: KPI CARDS
const kpis = computed(() => {
  const s = report.value?.summary;
  if (!s) return [];
  const change = s.change_pct;
  return [
    {
      key: "collected",
      title: t.t("pages.collection_report.collected", "Collected"),
      value: `${riel(s.collected)} ៛`,
      sub: change === null
        ? t.t("pages.collection_report.no_previous", "No payments the month before")
        : `${change >= 0 ? "▲" : "▼"} ${Math.abs(change)}% ${t.t("pages.collection_report.vs_previous", "vs previous month")} (${riel(s.previous_collected)} ៛)`,
      subClass: change === null ? undefined : change >= 0 ? "text-success" : "text-error",
      icon: "mdi-cash",
      color: "success",
    },
    {
      key: "payments",
      title: t.t("pages.collection_report.payments", "Payments"),
      value: riel(s.payments),
      sub: `${s.customers} ${t.t("pages.collection_report.customers_paid", "customers paid")}`,
      icon: "mdi-receipt-text-outline",
      color: "primary",
    },
    {
      key: "average",
      title: t.t("pages.collection_report.average", "Average payment"),
      value: `${riel(s.average)} ៛`,
      sub: t.t("pages.collection_report.per_payment", "per payment"),
      icon: "mdi-calculator-variant-outline",
      color: "info",
    },
    {
      key: "best",
      title: t.t("pages.collection_report.best_day", "Best day"),
      value: s.best_day?.amount ? d(s.best_day.date) : "-",
      sub: s.best_day?.amount ? `${riel(s.best_day.amount)} ៛ · ${s.best_day.payments} ${t.t("pages.collection_report.payments_lc", "payments")}` : "",
      icon: "mdi-trophy-outline",
      color: "warning",
    },
  ];
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: BREAKDOWN TABLES
const sections = computed(() => [
  ...((report.value?.by_branch?.length ?? 0) > 1
    ? [{ key: "by_branch", title: t.t("pages.collection_report.by_branch", "By Branch"), column: t.t("common.branch", "Branch"), color: "secondary" }]
    : []),
  { key: "by_channel", title: t.t("pages.collection_report.by_channel", "By Channel"), column: t.t("pages.collection_report.channel", "Channel"), color: "primary" },
  { key: "by_cashier", title: t.t("pages.collection_report.by_cashier", "By Cashier"), column: t.t("pages.collection_report.cashier", "Cashier"), color: "info" },
  { key: "by_zone", title: t.t("pages.collection_report.by_zone", "By Zone"), column: t.t("pages.collection_report.zone", "Zone"), color: "success" },
  {
    key: "by_bill_month",
    title: t.t("pages.collection_report.by_bill_month", "By Bill Month (current vs arrears)"),
    column: t.t("pages.collection_report.bill_month", "Bill Month"),
    color: "warning",
  },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: DAILY CHART
const daySeries = computed(() => [
  { name: t.t("pages.collection_report.collected", "Collected"), data: (report.value?.by_day ?? []).map((r) => r.amount) },
]);

const dayOptions = computed(() => {
  const colors = vuetifyTheme.current.value.colors;
  const muted = "rgba(128,128,128,0.8)";
  return {
    chart: { toolbar: { show: false }, parentHeightOffset: 0, fontFamily: "inherit" },
    colors: [colors.primary],
    plotOptions: { bar: { columnWidth: "60%", borderRadius: 3 } },
    dataLabels: { enabled: false },
    grid: { borderColor: "rgba(128,128,128,0.15)", strokeDashArray: 4 },
    xaxis: {
      categories: (report.value?.by_day ?? []).map((r) => r.date.slice(8)),
      labels: { style: { colors: muted } },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: {
        style: { colors: muted },
        formatter: (v) => new Intl.NumberFormat("en-US", { notation: "compact" }).format(v),
      },
    },
    tooltip: {
      x: { formatter: (_, { dataPointIndex }) => d(report.value.by_day[dataPointIndex].date) },
      y: { formatter: (v, { dataPointIndex }) => `${riel(v)} ៛ (${report.value.by_day[dataPointIndex].payments})` },
    },
  };
});
</script>
