<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="2">
            <VTextField v-model="year" type="number" clearable variant="outlined" :label="t.t('pages.billing_periods.year', 'Year')" />
          </VCol>
          <!-- Branch / zones: the readings, invoices and charges of each period. -->
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="isClosed" :items="closedOptions" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('common.status', 'Status')" />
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
              <VBtn v-if="hasPermission('create-billing-periods')" v-tooltip="t.t('pages.billing_periods.add', 'Add Billing Period')" icon rounded="sm" @click="openForm(null)">
                <VIcon icon="mdi-plus" />
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />
      <ListTable
        :grid="listView === 'grid'"
        :items-per-page="perPage"
        :page="page"
        :items-length="total"
        :headers="headers"
        :items="items"
        :loading="loading"
        :items-per-page-options="[10, 20, 50]"
        @update:page="onPage"
        @update:items-per-page="onPerPage"
      >
        <template #item.period="{ item }">
          <span class="font-weight-bold">{{ String(item.month).padStart(2, '0') }}/{{ item.year }}</span>
        </template>
        <template #item.branch="{ item }">
          <span class="text-no-wrap">{{ item.branch?.name_kh ?? '-' }}</span>
        </template>
        <template #item.period_from="{ item }"><span class="text-no-wrap">{{ d(item.period_from) }}</span></template>
        <template #item.period_to="{ item }"><span class="text-no-wrap">{{ d(item.period_to) }}</span></template>
        <template #item.invoice_date="{ item }"><span class="text-no-wrap">{{ d(item.invoice_date) }}</span></template>
        <template #item.due_date="{ item }"><span class="text-no-wrap text-error">{{ d(item.due_date) }}</span></template>
        <template #item.readings_count="{ item }">
          <VBtn variant="text" :to="{ name: 'meter-readings', query: { billing_period_id: item.id } }">
            <VIcon start icon="mdi-clipboard-text-outline" /> {{ item.readings_count }}
          </VBtn>
        </template>
        <template #item.invoices_count="{ item }">
          <VBtn variant="text" :to="{ name: 'invoices', query: { billing_period_id: item.id } }">
            <VIcon start icon="mdi-file-document-outline" /> {{ item.invoices_count }}
          </VBtn>
        </template>
        <template #item.invoiced_total="{ item }">{{ riel(item.invoiced_total) }} ៛</template>
        <template #item.status="{ item }">
          <VChip :color="item.is_closed ? 'secondary' : 'success'" :prepend-icon="item.is_closed ? 'mdi-lock-outline' : 'mdi-lock-open-variant-outline'">
            {{ item.is_closed ? t.t('pages.billing_periods.closed', 'Closed') : t.t('pages.billing_periods.open', 'Open') }}
          </VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn
              v-if="!item.is_closed && hasPermission('create-meter-readings')"
              v-tooltip="t.t('pages.billing_periods.enter_readings', 'Enter Readings')"
              icon
              variant="text"
              color="primary"
              :to="{ name: 'meter-readings', query: { billing_period_id: item.id } }"
            >
              <VIcon icon="mdi-clipboard-list-outline" />
            </VBtn>
            <VBtn
              v-if="item.is_closed && canDownload"
              v-tooltip="t.t('dialogs.download_invoices.title', 'Download Invoices')"
              icon
              variant="text"
              color="primary"
              @click="openDownload(item)"
            >
              <VIcon icon="mdi-file-download-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <RowMenu v-if="(hasPermission('edit-billing-periods') && !item.is_closed) || (hasPermission('generate-invoices') && !item.is_closed) || hasPermission('close-billing-periods') || hasPermission('delete-billing-periods')">
              <VListItem v-if="hasPermission('edit-billing-periods') && !item.is_closed" link prepend-icon="mdi-pencil-outline" @click="openForm(item.id)">
                <VListItemTitle>{{ t.t('common.edit', 'Edit') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('generate-invoices') && !item.is_closed" link prepend-icon="mdi-file-document-outline" @click="generate(item)">
                <VListItemTitle>{{ t.t('pages.billing_periods.generate', 'Generate Invoices') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('close-billing-periods')" link :prepend-icon="item.is_closed ? 'mdi-lock-open-variant-outline' : 'mdi-lock-outline'" @click="toggleClose(item)">
                <VListItemTitle>{{ item.is_closed ? t.t('pages.billing_periods.reopen', 'Reopen') : t.t('pages.billing_periods.close', 'Close Period') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('delete-billing-periods')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(item)">
                <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
              </VListItem>
            </RowMenu>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per period -->
        <template #card="{ item }">
          <VCard variant="outlined" class="bp-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" :color="item.is_closed ? 'error' : 'success'" variant="tonal">
                  <VIcon :icon="item.is_closed ? 'mdi-calendar-lock-outline' : 'mdi-calendar-month-outline'" size="24" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <!-- Period on the left, its status at the right end (closed in red) -->
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold">{{ String(item.month).padStart(2, '0') }}/{{ item.year }}</span>
                    <VSpacer />
                    <VChip :color="item.is_closed ? 'error' : 'success'" variant="tonal" size="small" class="flex-shrink-0" :prepend-icon="item.is_closed ? 'mdi-lock-outline' : 'mdi-lock-open-variant-outline'">
                      {{ item.is_closed ? t.t('pages.billing_periods.closed', 'Closed') : t.t('pages.billing_periods.open', 'Open') }}
                    </VChip>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <span class="d-flex align-center gap-1 text-body-2 text-medium-emphasis">
                      <VIcon icon="mdi-calendar-range" size="16" />{{ d(item.period_from) }} → {{ d(item.period_to) }}
                    </span>
                  </div>
                  <div v-if="item.branch" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mt-1 text-truncate">
                    <VIcon icon="mdi-office-building-outline" size="16" />{{ item.branch.name_kh }}
                  </div>
                </div>
              </div>

              <div class="bp-card-box mt-3">
                <div class="bp-card-row">
                  <span><VIcon icon="mdi-calendar-check-outline" size="16" /> {{ t.t('pages.billing_periods.invoice_date_col', 'Invoice Date') }}</span>
                  <span>{{ d(item.invoice_date) }}</span>
                </div>
                <div class="bp-card-row">
                  <span><VIcon icon="mdi-calendar-alert-outline" size="16" /> {{ t.t('pages.billing_periods.due_date_col', 'Due Date') }}</span>
                  <span class="text-error font-weight-medium">{{ d(item.due_date) }}</span>
                </div>
                <div class="bp-card-row bp-card-sep">
                  <span><VIcon icon="mdi-clipboard-text-outline" size="16" /> {{ t.t('pages.billing_periods.readings', 'Readings') }}</span>
                  <RouterLink class="font-weight-bold" :to="{ name: 'meter-readings', query: { billing_period_id: item.id } }">{{ item.readings_count }}</RouterLink>
                </div>
                <div class="bp-card-row">
                  <span><VIcon icon="mdi-file-document-outline" size="16" /> {{ t.t('pages.billing_periods.invoices', 'Invoices') }}</span>
                  <RouterLink class="font-weight-bold" :to="{ name: 'invoices', query: { billing_period_id: item.id } }">{{ item.invoices_count }}</RouterLink>
                </div>
                <div class="bp-card-row">
                  <span><VIcon icon="mdi-cash" size="16" /> {{ t.t('pages.billing_periods.invoiced', 'Charges') }}</span>
                  <span class="font-weight-bold text-primary">{{ riel(item.invoiced_total) }} ៛</span>
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn
                v-if="!item.is_closed && hasPermission('create-meter-readings')"
                variant="tonal"
                color="success"
                size="small"
                prepend-icon="mdi-clipboard-list-outline"
                :to="{ name: 'meter-readings', query: { billing_period_id: item.id } }"
              >
                {{ t.t('pages.billing_periods.enter_readings', 'Enter Readings') }}
              </VBtn>
              <VBtn
                v-if="item.is_closed && canDownload"
                variant="tonal"
                color="primary"
                size="small"
                prepend-icon="mdi-file-download-outline"
                @click="openDownload(item)"
              >
                {{ t.t('dialogs.download_invoices.title', 'Download Invoices') }}
              </VBtn>
              <VSpacer />
              <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="tonal" color="info" rounded="lg" size="small" @click="openView(item)">
                <VIcon icon="mdi-eye-outline" />
              </VBtn>
              <VBtn
                v-if="(hasPermission('edit-billing-periods') && !item.is_closed) || (hasPermission('generate-invoices') && !item.is_closed) || hasPermission('close-billing-periods') || hasPermission('delete-billing-periods')"
                icon
                variant="tonal"
                color="secondary"
                rounded="lg"
                size="small"
              >
                <VIcon icon="mdi-dots-vertical" />
                <VMenu activator="parent">
                  <VList>
                    <VListItem v-if="hasPermission('edit-billing-periods') && !item.is_closed" link prepend-icon="mdi-pencil-outline" @click="openForm(item.id)">
                      <VListItemTitle>{{ t.t('common.edit', 'Edit') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('generate-invoices') && !item.is_closed" link prepend-icon="mdi-file-document-outline" @click="generate(item)">
                      <VListItemTitle>{{ t.t('pages.billing_periods.generate', 'Generate Invoices') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('close-billing-periods')" link :prepend-icon="item.is_closed ? 'mdi-lock-open-variant-outline' : 'mdi-lock-outline'" @click="toggleClose(item)">
                      <VListItemTitle>{{ item.is_closed ? t.t('pages.billing_periods.reopen', 'Reopen') : t.t('pages.billing_periods.close', 'Close Period') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('delete-billing-periods')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(item)">
                      <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <BillingPeriodFormDialog v-model="dialogForm" :item-id="editId" :branch-id="branchId" :refetch="fetch" />
    <DownloadInvoicesDialog v-model="dialogDownload" :period="downloadPeriod" />
    <GenerateInvoiceDialog v-model="dialogGenerate" :billing-period-id="selectedId" :branch-id="branchId" :zone-ids="zoneIds" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="billingPeriodDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-billing-periods') && !viewItem?.is_closed" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
          {{ t.t('common.edit', 'Edit') }}
        </VBtn>
      </template>
    </DetailDrawer>
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import BillingPeriodFormDialog from "@/components/customs/billing-period/BillingPeriodFormDialog.vue";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import DownloadInvoicesDialog from "@/components/customs/invoice/DownloadInvoicesDialog.vue";
import GenerateInvoiceDialog from "@/components/customs/invoice/GenerateInvoiceDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { billingPeriodDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { riel } from "@/utils/waterOptions";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [year.value, isClosed.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  year.value = null;
  isClosed.value = null;
  branchId.value = null;
  zoneIds.value = [];
};

const d = (v) => formatDateBySelectedFormat(v, false);

const headers = computed(() => [
  { title: t.t("pages.billing_periods.period", "Period"), key: "period", sortable: false },
  { title: t.t("common.branch", "Branch"), key: "branch", sortable: false },
  { title: t.t("pages.billing_periods.period_from", "From"), key: "period_from", sortable: false },
  { title: t.t("pages.billing_periods.period_to", "To"), key: "period_to", sortable: false },
  { title: t.t("pages.billing_periods.invoice_date_col", "Invoice Date"), key: "invoice_date", sortable: false },
  { title: t.t("pages.billing_periods.due_date_col", "Due Date"), key: "due_date", sortable: false },
  { title: t.t("pages.billing_periods.readings", "Readings"), key: "readings_count", sortable: false },
  { title: t.t("pages.billing_periods.invoices", "Invoices"), key: "invoices_count", sortable: false },
  { title: t.t("pages.billing_periods.invoiced", "Charges"), key: "invoiced_total", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 170 },
]);

const closedOptions = computed(() => [
  { title: t.t("pages.billing_periods.open", "Open"), value: "0" },
  { title: t.t("pages.billing_periods.closed", "Closed"), value: "1" },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const dialogGenerate = ref(false);

// A closed period's invoices as PDF files (one by one, or all in a folder).
const canDownload = computed(() => hasPermission("view-invoices") || hasPermission("view-meter-readings"));
const dialogDownload = ref(false);
const downloadPeriod = ref(null);
const openDownload = (item) => {
  downloadPeriod.value = item;
  dialogDownload.value = true;
};
const editId = ref(null);
const selectedId = ref(null);
const year = ref(null);
const isClosed = ref(null);
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/billing-period",
  () => ({ year: year.value, is_closed: isClosed.value, branch_id: branchId.value, zone_ids: zoneIds.value }),
  [year, isClosed, branchId, zoneIds],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const generate = (item) => {
  selectedId.value = item.id;
  dialogGenerate.value = true;
};

const toggleClose = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm", "Confirm"),
    message: item.is_closed
      ? t.t("pages.billing_periods.confirm_reopen", "Reopen this period? Readings and invoices can be changed again.")
      : t.t("pages.billing_periods.confirm_close", "Close this period? Its readings and invoices will be locked."),
    type: "primary",
  });
  if (!confirm) return;
  try {
    await axiosInstance.put(`/billing-period/${item.id}/toggle-close`);
    fetch();
  } catch (error) {
    console.error("Error closing period:", error);
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${String(item.month).padStart(2, "0")}/${item.year})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/billing-period/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting billing period:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
// With the list's branch / zones: the detail's figures match the row.
const viewUrl = computed(() => {
  if (!viewItem.value) return "";
  const params = new URLSearchParams();
  if (branchId.value) params.append("branch_id", branchId.value);
  zoneIds.value.forEach((id) => params.append("zone_ids[]", id));
  const query = params.toString();
  return `/billing-period/${viewItem.value.id}${query ? `?${query}` : ""}`;
});

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

const editFromView = () => {
  dialogView.value = false;
  openForm(viewItem.value.id);
};

onMounted(async () => {
  fetch();
  zones.value = (await axiosInstance.get("/zone/options")).data.data;
});
</script>

<style scoped>
.bp-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.bp-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.bp-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
.bp-card-sep {
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  margin-block-start: 2px;
}
</style>
