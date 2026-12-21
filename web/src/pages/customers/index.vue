<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="4">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('pages.customers.search', 'Search code, name, phone')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="customerType" :items="waterOptions('customerType')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.customers.type', 'Customer Type')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="status" :items="waterOptions('customerStatus')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('common.status', 'Status')" />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="fetch">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.export', 'Export')" icon rounded="sm" variant="tonal" color="success" :loading="exporting" @click="exportExcel">
                <VIcon icon="mdi-file-excel-outline" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-if="hasPermission('create-customers')" v-tooltip="t.t('pages.customers.add', 'Add Customer')" icon rounded="sm" @click="openForm(null)">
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
        <template #item.full_name="{ item }">
          <div class="d-flex align-center">
            <VAvatar size="32" color="primary" variant="tonal"><span class="text-sm font-weight-medium">{{ userInitials(item) }}</span></VAvatar>
            <div class="d-flex flex-column ms-3">
              <span class="font-weight-medium text-high-emphasis">{{ item.full_name }}</span>
            </div>
          </div>
        </template>
        <template #item.customer_type="{ item }">
          <VChip :color="waterColor('customerType', item.customer_type)">{{ waterLabel('customerType', item.customer_type) }}</VChip>
        </template>
        <template #item.address="{ item }">
          <span class="text-body-2">{{ [item.village, item.commune, item.district, item.province].filter(Boolean).join(', ') || '-' }}</span>
        </template>
        <template #item.branch="{ item }">
          <span v-if="item.branch" class="text-no-wrap">{{ item.branch.name_kh }}</span>
          <span v-else class="text-medium-emphasis">-</span>
        </template>
        <template #item.connections_count="{ item }">
          <VBtn variant="text" :disabled="!hasPermission('edit-customers')" @click="openForm(item.id)">
            <VIcon start icon="mdi-pipe" /> {{ item.connections_count }}
          </VBtn>
        </template>
        <template #item.status="{ item }">
          <VChip :color="waterColor('customerStatus', item.status)">{{ waterLabel('customerStatus', item.status) }}</VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <RowMenu v-if="hasPermission('edit-customers') || hasPermission('create-connections') || hasPermission('view-invoices') || hasPermission('create-payments') || hasPermission('delete-customers')">
              <VListItem v-if="hasPermission('edit-customers')" link prepend-icon="mdi-pencil-outline" @click="openForm(item.id)">
                <VListItemTitle>{{ t.t('common.edit', 'Edit') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('edit-customers') && hasPermission('create-connections')" link prepend-icon="mdi-pipe" @click="addConnection(item)">
                <VListItemTitle>{{ t.t('pages.customers.add_connection', 'Add Connection') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('view-invoices')" link prepend-icon="mdi-file-document-outline" :to="{ name: 'invoices', query: { customer_id: item.id } }">
                <VListItemTitle>{{ t.t('pages.customers.invoices', 'Invoices') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('create-payments')" link prepend-icon="mdi-cash" @click="receivePayment(item)">
                <VListItemTitle>{{ t.t('pages.customers.receive_payment', 'Receive Payment') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('delete-customers')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(item)">
                <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
              </VListItem>
            </RowMenu>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per customer, a line per connection -->
        <template #card="{ item }">
          <VCard variant="outlined" class="cu-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="primary" variant="tonal">
                  <span class="text-h6 font-weight-medium">{{ userInitials(item) }}</span>
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ item.full_name }}</span>
                    <span class="text-medium-emphasis text-no-wrap">· {{ item.customer_code }}</span>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="waterColor('customerStatus', item.status)" variant="tonal" size="small">{{ waterLabel('customerStatus', item.status) }}</VChip>
                    <VChip :color="waterColor('customerType', item.customer_type)" variant="outlined" size="small">{{ waterLabel('customerType', item.customer_type) }}</VChip>
                    <span v-if="item.phone" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis">
                      <VIcon icon="mdi-phone-outline" size="16" />{{ item.phone }}
                    </span>
                  </div>
                  <div v-if="item.branch" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mt-1 text-truncate">
                    <VIcon icon="mdi-office-building-outline" size="16" />{{ item.branch.name_kh }}
                  </div>
                </div>
              </div>

              <div class="cu-card-box mt-3">
                <!-- One line per connection: location · zone, meter -->
                <div v-for="c in item.connections ?? []" :key="c.id" class="cu-card-row">
                  <span class="d-flex align-center gap-1 flex-wrap">
                    <VIcon icon="mdi-pipe" size="16" :color="c.status === 'active' ? 'success' : 'warning'" />
                    <b class="text-high-emphasis">{{ c.location_code }}</b>
                    <span v-if="c.zone" class="text-medium-emphasis">· {{ c.zone.code }}</span>
                  </span>
                  <span class="d-flex align-center gap-1 text-medium-emphasis">
                    <VIcon icon="mdi-gauge" size="16" />{{ c.active_meter?.meter_number ?? '-' }}
                  </span>
                </div>
                <div v-if="!item.connections?.length" class="cu-card-row text-medium-emphasis">
                  <span><VIcon icon="mdi-pipe-disconnected" size="16" /> {{ t.t('pages.customers.connections', 'Connections') }}</span>
                  <span>0</span>
                </div>
                <div v-if="address(item)" class="cu-card-addr text-body-2">
                  <VIcon icon="mdi-map-marker-outline" size="16" /> {{ address(item) }}
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VBtn v-if="hasPermission('create-payments')" v-tooltip="t.t('pages.customers.receive_payment', 'Receive Payment')" icon variant="tonal" color="success" rounded="lg" size="small" @click="receivePayment(item)">
                <VIcon icon="mdi-cash" />
              </VBtn>
              <VBtn v-if="hasPermission('edit-customers')" v-tooltip="t.t('common.edit', 'Edit')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="openForm(item.id)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn icon variant="tonal" color="secondary" rounded="lg" size="small">
                <VIcon icon="mdi-dots-vertical" />
                <VMenu activator="parent">
                  <VList>
                    <VListItem v-if="hasPermission('edit-customers') && hasPermission('create-connections')" link prepend-icon="mdi-pipe" @click="addConnection(item)">
                      <VListItemTitle>{{ t.t('pages.customers.add_connection', 'Add Connection') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('view-invoices')" link prepend-icon="mdi-file-document-outline" :to="{ name: 'invoices', query: { customer_id: item.id } }">
                      <VListItemTitle>{{ t.t('pages.customers.invoices', 'Invoices') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('delete-customers')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(item)">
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

    <CustomerFormDialog v-model="dialogForm" :item-id="editId" :add-connection="withNewConnection" :refetch="fetch" />
    <PaymentFormDialog v-model="dialogPayment" :customer-id="selectedCustomerId" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="customerDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-customers')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
          {{ t.t('common.edit', 'Edit') }}
        </VBtn>
      </template>
    </DetailDrawer>
  </div>
</template>

<script setup>
import { userInitials } from "@/utils/fileHref";
import { useListView } from "@/composables/useListView";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import CustomerFormDialog from "@/components/customs/customer/CustomerFormDialog.vue";
import PaymentFormDialog from "@/components/customs/payment/PaymentFormDialog.vue";
import { downloadBase64Excel, useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { customerDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => zoneIds.value.length || [searchQuery.value, branchId.value, customerType.value, status.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  branchId.value = null;
  zoneIds.value = [];
  customerType.value = null;
  status.value = null;
};


const headers = computed(() => [
  { title: t.t("pages.customers.code", "Code"), key: "customer_code", sortable: false },
  { title: t.t("common.name", "Name"), key: "full_name", sortable: false },
  { title: t.t("pages.customers.type", "Type"), key: "customer_type", sortable: false },
  { title: t.t("pages.customers.phone", "Phone"), key: "phone", sortable: false },
  { title: t.t("pages.customers.address", "Address"), key: "address", sortable: false },
  { title: t.t("common.branch", "Branch"), key: "branch", sortable: false },
  { title: t.t("pages.customers.connections", "Connections"), key: "connections_count", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 130 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const dialogPayment = ref(false);
const editId = ref(null);
const withNewConnection = ref(false);
const selectedCustomerId = ref(null);
const exporting = ref(false);
const searchQuery = ref("");
const customerType = ref(null);
const status = ref(null);
// Only in "All branches" mode: a branch user, or a branch picked in the
// navbar switcher, already limits the list to one branch.
const branchId = ref(null);
// Zones: customers with a connection in them.
const zoneIds = ref([]);
const zones = ref([]);

const { items, total, page, perPage, loading, fetch, onPage, onPerPage, filterParams } = useServerTable(
  "/customer",
  () => ({ keyword: searchQuery.value, customer_type: customerType.value, status: status.value, branch_id: branchId.value, zone_ids: zoneIds.value }),
  [searchQuery, customerType, status, branchId, zoneIds],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id, addConnection = false) => {
  editId.value = id;
  withNewConnection.value = addConnection;
  dialogForm.value = true;
};

// Connections and meters are edited in the customer form.
const addConnection = (item) => openForm(item.id, true);

const receivePayment = (item) => {
  selectedCustomerId.value = item.id;
  dialogPayment.value = true;
};

const exportExcel = async () => {
  exporting.value = true;
  try {
    const res = await axiosInstance.get(`/customer/export/excel?${filterParams().toString()}`);
    downloadBase64Excel(res.data.data, res.data.filename);
  } catch (error) {
    console.error("Error exporting customers:", error);
  } finally {
    exporting.value = false;
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.customer_code} - ${item.full_name})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/customer/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting customer:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/customer/${viewItem.value.id}` : ""));

const address = (item) => [item.village, item.commune, item.district, item.province].filter(Boolean).join(", ");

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
.cu-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.cu-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.cu-card-addr {
  overflow: hidden;
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  margin-block-start: 4px;
  padding-block: 6px 2px;
  color: rgba(var(--v-theme-on-surface), 0.7);
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
