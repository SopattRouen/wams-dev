<template>
  <div class="mb-6">
    <!-- 👉 Header: title + period -->
    <div class="d-flex align-center justify-space-between flex-wrap gap-2 mb-3">
      <div>
        <div class="text-xs font-bold uppercase tracking-widest text-medium-emphasis">
          {{ t.t('pages.home.billing_overview', 'Billing Overview') }}
        </div>
        <div v-if="data?.period" class="text-caption text-medium-emphasis">
          {{ t.t('pages.home.invoice_date', 'Invoiced') }} {{ d(data.period.invoice_date) }} ·
          {{ t.t('pages.home.due_date', 'Due') }} {{ d(data.period.due_date) }}
          <VChip class="ms-1" :color="data.period.is_closed ? 'secondary' : 'success'">
            {{ data.period.is_closed ? t.t('pages.billing_periods.closed', 'Closed') : t.t('pages.billing_periods.open', 'Open') }}
          </VChip>
        </div>
      </div>
      <div class="d-flex align-center gap-2 flex-wrap toolbar-actions">
        <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" inline />
        <VSelect
          v-model="periodId"
          :items="data?.periods ?? []"
          item-title="title"
          item-value="id"
          hide-details
          style="min-inline-size: 140px"
          prepend-inner-icon="mdi-calendar-month-outline"
        />
        <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="secondary" :loading="loading" @click="load()">
          <VIcon icon="mdi-refresh" />
        </VBtn>
      </div>
    </div>

    <VCard v-if="!loading && data && !data.period" class="pa-6 text-center text-medium-emphasis">
      {{ t.t('pages.home.no_billing', 'No billing period yet — create one in Billing Periods.') }}
    </VCard>

    <template v-else-if="data">
      <!-- 👉 KPI cards -->
      <VRow dense>
        <VCol v-for="card in kpis" :key="card.key" cols="12" sm="6" lg="3">
          <VCard class="h-100" :to="card.to">
            <VCardText class="d-flex align-start gap-3">
              <VAvatar :color="card.color" variant="tonal" rounded size="44">
                <VIcon :icon="card.icon" size="24" />
              </VAvatar>
              <div class="flex-grow-1">
                <div class="text-body-2 text-medium-emphasis">{{ card.title }}</div>
                <div class="text-h5 font-weight-bold">{{ card.value }}</div>
                <div class="text-caption text-medium-emphasis">{{ card.sub }}</div>
                <VProgressLinear
                  v-if="card.progress !== undefined"
                  :model-value="card.progress"
                  :color="card.color"
                  height="6"
                  rounded
                  class="mt-2"
                />
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- 👉 Trend + status -->
      <VRow dense class="mt-1">
        <VCol cols="12" md="8">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.home.trend', 'Billed vs Collected') }}</VCardTitle>
              <VCardSubtitle>{{ t.t('pages.home.trend_sub', 'Last 6 billing periods · riel, with water used (m³)') }}</VCardSubtitle>
            </VCardItem>
            <VCardText>
              <VueApexCharts type="line" height="290" :options="trendOptions" :series="trendSeries" />
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="12" md="4">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.home.invoice_status', 'Invoice Status') }}</VCardTitle>
              <VCardSubtitle>{{ data.totals.invoices }} {{ t.t('pages.home.invoices', 'invoices') }}</VCardSubtitle>
            </VCardItem>
            <VCardText>
              <VueApexCharts v-if="data.statuses.length" type="donut" height="220" :options="statusOptions" :series="data.statuses.map((s) => s.count)" />
              <div v-else class="text-center text-medium-emphasis py-10">{{ t.t('pages.home.no_invoices', 'No invoices yet') }}</div>
              <div v-for="s in data.statuses" :key="s.status" class="d-flex justify-space-between text-body-2 mt-1">
                <span><VBadge dot inline :color="waterColor('invoiceStatus', s.status)" class="me-1" />{{ waterLabel('invoiceStatus', s.status) }} ({{ s.count }})</span>
                <span v-if="s.remaining" class="text-medium-emphasis">{{ riel(s.remaining) }} ៛</span>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- 👉 Zones, channels, debtors -->
      <VRow dense class="mt-1">
        <VCol cols="12" md="6" lg="4">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.home.by_zone', 'By Zone') }}</VCardTitle>
            </VCardItem>
            <VTable>
              <thead>
                <tr>
                  <th>{{ t.t('pages.home.zone', 'Zone') }}</th>
                  <th class="text-end">m³</th>
                  <th class="text-end">{{ t.t('pages.home.billed', 'Billed') }}</th>
                  <th class="text-end">%</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="z in data.by_zone" :key="z.zone">
                  <td><VChip color="primary" variant="tonal">{{ z.zone }}</VChip> <small class="text-medium-emphasis">({{ z.invoices }})</small></td>
                  <td class="text-end">{{ riel(z.consumption) }}</td>
                  <td class="text-end">{{ riel(z.billed) }}</td>
                  <td class="text-end">
                    <span :class="rateColor(z.billed ? (z.collected * 100) / z.billed : 0)">
                      {{ z.billed ? Math.round((z.collected * 100) / z.billed) : 0 }}%
                    </span>
                  </td>
                </tr>
                <tr v-if="!data.by_zone.length">
                  <td colspan="4" class="text-center text-medium-emphasis">-</td>
                </tr>
              </tbody>
            </VTable>
          </VCard>
        </VCol>

        <VCol cols="12" md="6" lg="3">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.home.by_channel', 'Collected By Channel') }}</VCardTitle>
            </VCardItem>
            <VCardText>
              <div v-if="!data.by_channel.length" class="text-center text-medium-emphasis py-6">
                {{ t.t('pages.home.no_payments', 'No payments yet') }}
              </div>
              <div v-for="c in data.by_channel" :key="c.channel" class="mb-3">
                <div class="d-flex justify-space-between text-body-2">
                  <span>{{ c.channel }} <small class="text-medium-emphasis">({{ c.payments }})</small></span>
                  <strong>{{ riel(c.amount) }}</strong>
                </div>
                <VProgressLinear :model-value="channelShare(c.amount)" color="primary" height="6" rounded />
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol cols="12" lg="5">
          <VCard class="h-100">
            <VCardItem>
              <VCardTitle class="text-body-1 font-weight-medium">{{ t.t('pages.home.top_debtors', 'Largest Balances') }}</VCardTitle>
              <template #append>
                <VBtn v-if="hasPermission('view-invoices')" variant="text" :to="{ name: 'invoices', query: {} }">
                  {{ t.t('common.view_all', 'View all') }}
                </VBtn>
              </template>
            </VCardItem>
            <VTable>
              <tbody>
                <tr v-for="r in data.arrears.top" :key="r.invoice_id">
                  <td>
                    <div class="font-weight-medium">{{ r.customer }}</div>
                    <small class="text-medium-emphasis">{{ r.customer_code }} · {{ r.location_code }} · {{ r.phone }}</small>
                  </td>
                  <td class="text-end text-no-wrap">
                    <div class="font-weight-bold text-error">{{ riel(r.remaining) }} ៛</div>
                    <small class="text-medium-emphasis">{{ t.t('pages.home.due_date', 'Due') }} {{ d(r.due_date) }}</small>
                  </td>
                </tr>
                <tr v-if="!data.arrears.top.length">
                  <td class="text-center text-medium-emphasis py-6">{{ t.t('pages.home.nobody_owes', 'Nobody owes anything 🎉') }}</td>
                </tr>
              </tbody>
            </VTable>
          </VCard>
        </VCol>
      </VRow>
    </template>

    <VCard v-else class="pa-6">
      <VSkeletonLoader type="card" />
    </VCard>
  </div>
</template>

<script setup>
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { riel, waterColor, waterLabel } from "@/utils/waterOptions";
import { computed, onMounted, ref, watch } from "vue";
import VueApexCharts from "vue3-apexcharts";
import { useTheme } from "vuetify";

const t = useTranslateStore();
const vuetifyTheme = useTheme();

const data = ref(null);
const periodId = ref(null);
const loading = ref(false);
// Branch + zones (empty = all): every figure follows them.
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);

const d = (v) => (v ? formatDateBySelectedFormat(v, false) : "-");
const color = (name) => vuetifyTheme.current.value.colors[name];
const rateColor = (rate) => (rate >= 80 ? "text-success" : rate >= 50 ? "text-warning" : "text-error");
const compact = (v) => new Intl.NumberFormat("en-US", { notation: "compact", maximumFractionDigits: 1 }).format(v || 0);

//::::::::::::::::::::::::::::::::::::: LOAD
const load = async (id = periodId.value) => {
  loading.value = true;
  try {
    const params = new URLSearchParams();
    if (id) params.append("billing_period_id", id);
    if (branchId.value) params.append("branch_id", branchId.value);
    zoneIds.value.forEach((z) => params.append("zone_ids[]", z));
    const res = await axiosInstance.get(`/dashboard/billing?${params}`);
    data.value = res.data.data;
    periodId.value = data.value.period?.id ?? null;
  } catch (error) {
    console.error("Error loading dashboard:", error);
  } finally {
    loading.value = false;
  }
};

watch(periodId, (id, old) => {
  if (old !== null && id && id !== data.value?.period?.id) load(id);
});

watch([branchId, zoneIds], () => load());

onMounted(async () => {
  load(null);
  zones.value = (await axiosInstance.get("/zone/options")).data.data;
});

//::::::::::::::::::::::::::::::::::::: KPI CARDS
const kpis = computed(() => {
  const x = data.value;
  if (!x?.totals) return [];
  const readPct = x.readings.total ? Math.round((x.readings.done * 100) / x.readings.total) : 0;
  return [
    {
      key: "billed",
      title: t.t("pages.home.kpi_billed", "Billed this period"),
      value: `${riel(x.totals.billed)} ៛`,
      sub: `${x.totals.invoices} ${t.t("pages.home.invoices", "invoices")} · ${t.t("pages.home.total_due", "total due")} ${riel(x.totals.total_due)} ៛`,
      icon: "mdi-file-document-outline",
      color: "primary",
      to: hasPermission("view-invoices") ? { name: "invoices", query: { billing_period_id: x.period.id } } : undefined,
    },
    {
      key: "collected",
      title: t.t("pages.home.kpi_collected", "Collected"),
      value: `${riel(x.totals.collected)} ៛`,
      sub: `${x.totals.collection_rate}% ${t.t("pages.home.of_total_due", "of total due")}`,
      icon: "mdi-cash",
      color: "success",
      progress: x.totals.collection_rate,
      to: hasPermission("view-payments") ? { name: "payments" } : undefined,
    },
    {
      key: "arrears",
      title: t.t("pages.home.kpi_arrears", "Owed by customers (now)"),
      value: `${riel(x.arrears.amount)} ៛`,
      sub: `${x.arrears.connections} / ${x.arrears.active_connections} ${t.t("pages.home.connections_owing", "connections owing")} · ${x.open_service_requests} ${t.t("pages.home.open_requests", "open requests")}`,
      icon: "mdi-alert-outline",
      color: "error",
    },
    {
      key: "readings",
      title: t.t("pages.home.kpi_readings", "Meters read"),
      value: `${x.readings.done} / ${x.readings.total}`,
      sub: `${riel(x.totals.consumption)} m³ · ${t.t("pages.home.avg", "avg")} ${x.totals.avg_consumption} m³` +
        (x.readings.not_invoiced ? ` · ${x.readings.not_invoiced} ${t.t("pages.home.not_invoiced", "not invoiced")}` : ""),
      icon: "mdi-gauge",
      color: readPct >= 100 ? "info" : "warning",
      progress: readPct,
      to: hasPermission("view-meter-readings") ? { name: "meter-readings", query: { billing_period_id: x.period.id } } : undefined,
    },
  ];
});

//::::::::::::::::::::::::::::::::::::: CHARTS
const trendSeries = computed(() => {
  const trend = data.value?.trend ?? [];
  return [
    { name: t.t("pages.home.billed", "Billed"), type: "column", data: trend.map((p) => p.billed) },
    { name: t.t("pages.home.collected", "Collected"), type: "column", data: trend.map((p) => p.collected) },
    { name: t.t("pages.home.consumption", "Water used (m³)"), type: "line", data: trend.map((p) => p.consumption) },
  ];
});

const chartText = computed(() => `rgba(${hexToRgb(color("on-surface"))}, 0.6)`);
const gridColor = computed(() => `rgba(${hexToRgb(color("on-surface"))}, 0.08)`);

const trendOptions = computed(() => ({
  chart: { toolbar: { show: false }, parentHeightOffset: 0, fontFamily: "inherit" },
  colors: [color("primary"), color("success"), color("warning")],
  plotOptions: { bar: { columnWidth: "45%", borderRadius: 4 } },
  stroke: { width: [0, 0, 3], curve: "smooth" },
  markers: { size: [0, 0, 4] },
  dataLabels: { enabled: false },
  legend: { position: "top", horizontalAlign: "left", labels: { colors: chartText.value } },
  grid: { borderColor: gridColor.value, strokeDashArray: 4 },
  xaxis: {
    categories: (data.value?.trend ?? []).map((p) => p.title),
    labels: { style: { colors: chartText.value } },
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: [
    { seriesName: t.t("pages.home.billed", "Billed"), labels: { formatter: compact, style: { colors: chartText.value } } },
    { seriesName: t.t("pages.home.billed", "Billed"), show: false },
    { opposite: true, labels: { formatter: (v) => `${Math.round(v)} m³`, style: { colors: chartText.value } } },
  ],
  tooltip: {
    shared: true,
    intersect: false,
    y: { formatter: (v, { seriesIndex }) => (seriesIndex === 2 ? `${riel(v)} m³` : `${riel(v)} ៛`) },
  },
}));

const statusOptions = computed(() => ({
  chart: { fontFamily: "inherit" },
  labels: (data.value?.statuses ?? []).map((s) => waterLabel("invoiceStatus", s.status)),
  colors: (data.value?.statuses ?? []).map((s) => color(waterColor("invoiceStatus", s.status))),
  legend: { show: false },
  dataLabels: { enabled: false },
  stroke: { width: 0 },
  plotOptions: {
    pie: {
      donut: {
        size: "72%",
        labels: {
          show: true,
          value: { color: color("on-surface"), fontSize: "22px", fontWeight: 600 },
          total: {
            show: true,
            label: t.t("pages.home.paid", "Paid"),
            color: chartText.value,
            formatter: () => `${data.value?.totals.collection_rate ?? 0}%`,
          },
        },
      },
    },
  },
}));

const channelShare = (amount) => {
  const total = (data.value?.by_channel ?? []).reduce((s, c) => s + c.amount, 0);
  return total ? (amount * 100) / total : 0;
};

function hexToRgb(hex = "#000000") {
  const h = hex.replace("#", "");
  const n = parseInt(h.length === 3 ? h.split("").map((c) => c + c).join("") : h, 16);
  return `${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}`;
}
</script>
