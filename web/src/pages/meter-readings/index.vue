<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('pages.meter_readings.search', 'Search meter, location, customer')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="billingPeriodId" :items="branchPeriods" item-title="title" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.meter_readings.period', 'Billing Period')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" :label="t.t('pages.meter_readings.zone', 'Zone')" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="readingType" :items="waterOptions('readingType')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.meter_readings.type', 'Type')" />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="fetch">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-if="hasPermission('create-meter-readings')" v-tooltip="t.t('pages.meter_readings.add', 'New Reading')" icon rounded="sm" @click="openForm(null)">
                <VIcon icon="mdi-plus" />
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <!-- 👉 Meters of this period still waiting for their reading -->
      <VAlert v-if="meta.pending || progress === 'pending'" type="warning" variant="tonal" density="default" class="mx-5 mb-4" icon="mdi-gauge-empty">
        <div class="d-flex align-center flex-wrap gap-2">
          <span>{{ t.t('pages.meter_readings.pending_count', 'Meters waiting for a reading:') }} <strong>{{ meta.pending }}</strong></span>
          <VSpacer />
          <VBtn v-if="progress !== 'pending'" variant="text" color="warning" prepend-icon="mdi-filter-outline" @click="progress = 'pending'">
            {{ t.t('pages.meter_readings.show_pending', 'Show waiting only') }}
          </VBtn>
          <VBtn v-else variant="text" color="warning" prepend-icon="mdi-filter-off-outline" @click="progress = null">
            {{ t.t('pages.meter_readings.show_all', 'Show all meters') }}
          </VBtn>
        </div>
      </VAlert>

      <VDivider />
      <ListTable
        :grid="listView === 'grid'"
        :items-per-page="perPage"
        :page="page"
        :items-length="total"
        :headers="headers"
        :items="rows"
        :loading="loading"
        :items-per-page-options="[10, 20, 50, 100]"
        @update:page="onPage"
        @update:items-per-page="onPerPage"
      >
        <!-- A period's list: one row per customer, a line per meter in each column. -->
        <template #item.customer="{ item }">
          <div v-if="item.meters" class="d-flex flex-column">
            <span class="font-weight-medium">{{ item.customer?.full_name ?? '-' }}</span>
            <span class="text-caption text-medium-emphasis">{{ item.customer?.customer_code }}</span>
          </div>
          <span v-else>{{ item.meter?.connection?.customer?.full_name ?? '-' }}</span>
        </template>
        <template #item.meter="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line gap-3">
              <VAvatar v-if="m.photo_path" size="32" rounded="lg">
                <VImg :src="fileHref(m.photo_path)" cover>
                  <template #error>
                    <div class="d-flex align-center justify-center fill-height bg-grey-lighten-3">
                      <VIcon icon="mdi-image-off-outline" size="18" class="text-medium-emphasis" />
                    </div>
                  </template>
                </VImg>
              </VAvatar>
              <span class="font-weight-medium">{{ m.meter?.meter_number }}</span>
            </div>
          </div>
        </template>
        <template #item.location="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">{{ m.meter?.connection?.location_code ?? '-' }}</div>
          </div>
        </template>
        <template #item.period="{ item }">
          {{ String(item.billing_period?.month).padStart(2, '0') }}/{{ item.billing_period?.year }}
        </template>
        <template #item.readings="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">
              {{ riel(m.previous_reading) }} →&nbsp;<strong v-if="!m.pending">{{ riel(m.current_reading) }}</strong><span v-else class="text-medium-emphasis">?</span>
            </div>
          </div>
        </template>
        <template #item.consumption="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">
              <VChip v-if="!m.pending" color="primary" variant="tonal" size="small">{{ riel(m.consumption) }} m³</VChip>
              <span v-else class="text-medium-emphasis">-</span>
            </div>
          </div>
        </template>
        <template #item.reading_type="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">
              <VChip v-if="m.pending" color="warning" variant="outlined" size="small">{{ t.t('pages.meter_readings.pending', 'Not read yet') }}</VChip>
              <VChip v-else :color="waterColor('readingType', m.reading_type)" size="small">{{ waterLabel('readingType', m.reading_type) }}</VChip>
            </div>
          </div>
        </template>
        <template #item.read="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">{{ m.reading_date ? d(m.reading_date) : '-' }}</div>
          </div>
        </template>
        <template #item.reader="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">{{ m.entered_by_user?.name ?? m.reader?.full_name ?? '-' }}</div>
          </div>
        </template>
        <template #item.invoice="{ item }">
          <div class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line">
              <VChip v-if="m.invoice" :color="m.invoice.status === 'draft' ? 'secondary' : 'success'" variant="tonal" size="small">
                {{ m.invoice.invoice_number }}<span v-if="m.invoice.status === 'draft'">&nbsp;· {{ waterLabel('invoiceStatus', 'draft') }}</span>
              </VChip>
              <span v-else class="text-medium-emphasis">-</span>
            </div>
          </div>
        </template>
        <template #item.action="{ item }">
          <!-- 👉 Every meter waiting: one button records them all -->
          <div v-if="item.meters && item.pending === item.meters.length" class="d-flex align-center">
            <RecordReadingButton :item="item" @record="openCustomer" />
          </div>
          <div v-else class="meter-lines">
            <div v-for="(m, i) in lines(item)" :key="i" class="meter-line gap-1">
              <!-- The first waiting meter carries the button for all waiting ones. -->
              <template v-if="m.pending">
                <RecordReadingButton v-if="m === firstPending(item)" :item="item" @record="openCustomer" />
              </template>
              <template v-else>
                <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" size="small" @click="openView(m)">
                  <VIcon icon="mdi-eye-outline" />
                </VBtn>
                <template v-if="(!m.invoice || m.invoice.status === 'draft') && !m.billing_period?.is_closed">
                  <VBtn v-tooltip="t.t('common.edit', 'Edit')" v-if="hasPermission('edit-meter-readings')" icon variant="text" size="small" @click="openForm(m.id)">
                    <VIcon icon="mdi-pencil-outline" />
                  </VBtn>
                  <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="hasPermission('delete-meter-readings')" icon variant="text" color="error" size="small" @click="remove(m)">
                    <VIcon icon="mdi-trash-can-outline" />
                  </VBtn>
                </template>
                <VIcon v-else icon="mdi-lock-outline" size="18" color="secondary" class="mx-2" />
              </template>
            </div>
          </div>
        </template>
        <!-- 👉 Card view: one card per customer, a line per meter inside -->
        <template #card="{ item }">
          <VCard variant="outlined" class="mr-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="grey-lighten-3">
                  <VImg v-if="cardPhoto(item)" :src="fileHref(cardPhoto(item))" cover />
                  <VIcon v-else :icon="lines(item).length > 1 ? 'mdi-account-multiple-outline' : 'mdi-gauge'" size="24" class="text-medium-emphasis" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ cardCustomer(item)?.full_name ?? '-' }}</span>
                    <span v-if="cardCustomer(item)?.customer_code" class="text-medium-emphasis text-no-wrap">· {{ cardCustomer(item).customer_code }}</span>
                    <VSpacer />
                    <VChip size="small" variant="tonal" color="secondary" class="font-weight-bold flex-shrink-0">
                      {{ String(item.billing_period?.month).padStart(2, '0') }}/{{ item.billing_period?.year }}
                    </VChip>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip v-if="pendingOf(item)" color="warning" variant="tonal" size="small" prepend-icon="mdi-alert-circle-outline">
                      {{ t.t('pages.meter_readings.pending', 'Not read yet') }}<template v-if="lines(item).length > 1">&nbsp;{{ pendingOf(item) }}/{{ lines(item).length }}</template>
                    </VChip>
                    <VChip v-else color="success" variant="tonal" size="small" prepend-icon="mdi-check-circle-outline">
                      {{ lines(item).length > 1 ? t.t('pages.meter_readings.all_read', 'All read') : waterLabel('readingType', item.reading_type) }}
                    </VChip>
                    <span class="d-flex align-center gap-1 text-body-2 text-medium-emphasis">
                      <VIcon icon="mdi-gauge" size="16" />{{ lines(item).length }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- One line per meter: code · location, previous → current -->
              <div class="mr-card-box mt-3">
                <div v-for="(m, i) in lines(item)" :key="i" class="mr-card-row">
                  <!-- Meter and location always whole; the actions sit behind ⋮ -->
                  <span class="d-flex align-center gap-1 flex-shrink-0">
                    <VIcon :icon="m.pending ? 'mdi-gauge-empty' : 'mdi-gauge'" size="16" :color="m.pending ? 'warning' : 'success'" />
                    <b class="text-high-emphasis">{{ m.meter?.meter_number }}</b>
                    <span class="text-medium-emphasis">· {{ m.meter?.connection?.location_code ?? '-' }}</span>
                  </span>
                  <span class="d-flex align-center gap-1 mr-card-right">
                    <span class="font-weight-bold text-primary">{{ riel(m.previous_reading) }} → {{ m.pending ? '?' : riel(m.current_reading) }}</span>
                    <span v-if="!m.pending" class="text-caption text-medium-emphasis text-truncate">{{ riel(m.consumption) }} m³</span>
                    <VBtn v-if="!m.pending" icon variant="text" size="x-small" color="medium-emphasis" class="flex-shrink-0">
                      <VIcon icon="mdi-dots-vertical" />
                      <VMenu activator="parent">
                        <VList>
                          <VListItem link prepend-icon="mdi-eye-outline" @click="openView(m)">
                            <VListItemTitle>{{ t.t('common.view', 'View') }}</VListItemTitle>
                          </VListItem>
                          <template v-if="(!m.invoice || m.invoice.status === 'draft') && !m.billing_period?.is_closed">
                            <VListItem v-if="hasPermission('edit-meter-readings')" link prepend-icon="mdi-pencil-outline" @click="openForm(m.id)">
                              <VListItemTitle>{{ t.t('common.edit', 'Edit') }}</VListItemTitle>
                            </VListItem>
                            <VListItem v-if="hasPermission('delete-meter-readings')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(m)">
                              <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
                            </VListItem>
                          </template>
                          <VListItem v-else disabled prepend-icon="mdi-lock-outline">
                            <VListItemTitle>{{ m.invoice ? m.invoice.invoice_number : t.t('common.closed', 'Closed') }}</VListItemTitle>
                          </VListItem>
                        </VList>
                      </VMenu>
                    </VBtn>
                  </span>
                </div>
              </div>
            </VCardText>

            <!-- One button records every waiting meter of the customer -->
            <template v-if="pendingOf(item)">
              <VSpacer />
              <VDivider class="mx-4" />
              <VCardActions class="px-4 py-3">
                <RecordReadingButton :item="item" @record="openCustomer" />
              </VCardActions>
            </template>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <MeterReadingFormDialog v-model="dialogForm" :item-id="editId" :billing-period-id="billingPeriodId" :refetch="fetch" />
    <CustomerReadingsDialog v-model="dialogCustomer" :row="customerRow" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="meterReadingDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-meter-readings') && (!viewItem?.invoice || viewItem.invoice.status === 'draft') && !viewItem?.billing_period?.is_closed" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
          {{ t.t('common.edit', 'Edit') }}
        </VBtn>
      </template>
    </DetailDrawer>
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import CustomerReadingsDialog from "@/components/customs/meter-reading/CustomerReadingsDialog.vue";
import RecordReadingButton from "@/components/customs/meter-reading/RecordReadingButton.vue";
import MeterReadingFormDialog from "@/components/customs/meter-reading/MeterReadingFormDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { meterReadingDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { fileHref } from "@/utils/fileHref";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { riel, waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { currentPeriodId, periodsOfBranch } from "@/utils/billingPeriod";
import { computed, onMounted, ref, watch } from "vue";
import { useRoute } from "vue-router";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
// The period counts as a filter only when it isn't the current one.
const hasFilters = computed(
  () => billingPeriodId.value !== currentPeriodId(periods.value) || branchId.value || zoneIds.value.length || [searchQuery.value, readingType.value, progress.value].some((v) => v !== null && v !== undefined && v !== ""),
);
const clearFilters = () => {
  searchQuery.value = "";
  billingPeriodId.value = currentPeriodId(periods.value);
  branchId.value = null;
  zoneIds.value = [];
  readingType.value = null;
  progress.value = null;
};

const route = useRoute();
const d = (v) => formatDateBySelectedFormat(v, false);

// One row / card per customer (the period list); the table puts the customer first.
const grouped = computed(() => meta.value.grouped && listView.value !== "grid");
const rows = computed(() => items.value);
const customerHeader = computed(() => ({ title: t.t("pages.meter_readings.customer", "Customer"), key: "customer", sortable: false }));
const headers = computed(() => [
  // A period's list is one row per customer: the customer comes first.
  ...(grouped.value ? [customerHeader.value] : []),
  { title: t.t("pages.meter_readings.meter_no", "Meter"), key: "meter", sortable: false },
  { title: t.t("pages.meter_readings.location", "Location"), key: "location", sortable: false },
  ...(grouped.value ? [] : [customerHeader.value]),
  { title: t.t("pages.meter_readings.period", "Period"), key: "period", sortable: false },
  { title: t.t("pages.meter_readings.readings", "Previous → Current"), key: "readings", sortable: false },
  { title: t.t("pages.meter_readings.consumption", "Consumption"), key: "consumption", sortable: false },
  { title: t.t("pages.meter_readings.type", "Type"), key: "reading_type", sortable: false },
  { title: t.t("pages.meter_readings.reading_date", "Reading Date"), key: "read", sortable: false },
  { title: t.t("pages.meter_readings.read_by", "Read By"), key: "reader", sortable: false },
  { title: t.t("pages.meter_readings.invoice", "Invoice"), key: "invoice", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 150 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const editId = ref(null);
const searchQuery = ref("");
const billingPeriodId = ref(route.query.billing_period_id ? Number(route.query.billing_period_id) : null);
// Branch + zones (empty = all).
const branchId = ref(null);
const zoneIds = ref([]);
const readingType = ref(null);
// "pending": only the period's meters not read yet (from the notice above the list).
const progress = ref(null);
const periods = ref([]);
const zones = ref([]);
// The picked branch's periods; another branch picked moves to its current period.
const branchPeriods = computed(() => periodsOfBranch(periods.value, branchId.value));
watch(branchId, () => {
  if (billingPeriodId.value && !branchPeriods.value.some((p) => p.id === billingPeriodId.value)) {
    billingPeriodId.value = currentPeriodId(branchPeriods.value);
  }
});

const { items, total, meta, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/meter-reading",
  () => ({ keyword: searchQuery.value, billing_period_id: billingPeriodId.value, branch_id: branchId.value, zone_ids: zoneIds.value, reading_type: readingType.value, progress: progress.value }),
  [searchQuery, billingPeriodId, branchId, zoneIds, readingType, progress],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

// A row's meter lines: a customer row has several, a reading row is one.
const lines = (item) => item.meters ?? [item];
const firstPending = (item) => lines(item).find((m) => m.pending);
const pendingOf = (item) => lines(item).filter((m) => m.pending).length;
const cardCustomer = (item) => item.customer ?? item.meter?.connection?.customer;
const cardPhoto = (item) => lines(item).find((m) => m.photo_path)?.photo_path;

// A customer's waiting meters: their readings in one form.
const dialogCustomer = ref(false);
const customerRow = ref(null);
const openCustomer = (item) => {
  customerRow.value = item;
  dialogCustomer.value = true;
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.meter?.meter_number})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/meter-reading/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting reading:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/meter-reading/${viewItem.value.id}` : ""));

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

const editFromView = () => {
  dialogView.value = false;
  openForm(viewItem.value.id);
};

onMounted(async () => {
  const [periodRes, zoneRes] = await Promise.all([
    axiosInstance.get("/billing-period/options"),
    axiosInstance.get("/zone/options"),
  ]);
  periods.value = periodRes.data.data;
  zones.value = zoneRes.data.data;
  // Start on the current (open) period unless a link chose one; changing it
  // fetches by itself.
  if (billingPeriodId.value == null && !route.query.billing_period_id) {
    const current = currentPeriodId(periods.value);
    if (current) {
      billingPeriodId.value = current;
      return;
    }
  }
  fetch();
});
</script>

<style scoped>
/* A customer row: one line per meter, the same height in every column. */
.meter-lines {
  display: flex;
  flex-direction: column;
  padding-block: 6px;
}
.mr-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.mr-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.mr-card-right {
  justify-content: flex-end;
  min-inline-size: 0;
}
.mr-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
.meter-line {
  display: flex;
  align-items: center;
  min-block-size: 40px;
  white-space: nowrap;
}
</style>
