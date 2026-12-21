<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="requestType" :items="waterOptions('requestType')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.service_requests.type', 'Type')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="status" :items="waterOptions('requestStatus')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('common.status', 'Status')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="assignedTo" :items="staff" item-title="full_name" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.service_requests.assigned_to', 'Assigned To')" />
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
              <VBtn v-if="hasPermission('create-service-requests')" v-tooltip="t.t('pages.service_requests.add', 'New Request')" icon rounded="sm" @click="openForm(null)">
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
        <template #item.ticket_number="{ item }">
          <span class="font-weight-medium text-no-wrap">{{ item.ticket_number }}</span>
        </template>
        <template #item.created_at="{ item }">
          <span class="text-no-wrap">{{ formatDateBySelectedFormat(item.created_at) }}</span>
        </template>
        <template #item.request_type="{ item }">
          <VChip :color="waterColor('requestType', item.request_type)">{{ waterLabel('requestType', item.request_type) }}</VChip>
        </template>
        <template #item.customer="{ item }">{{ item.customer?.full_name ?? '-' }}</template>
        <template #item.phone="{ item }"><span class="text-no-wrap">{{ item.customer?.phone ?? '-' }}</span></template>
        <template #item.location="{ item }">{{ item.connection?.location_code ?? '-' }}</template>
        <template #item.description="{ item }">
          <span class="text-body-2 d-inline-block text-truncate" style="max-inline-size: 260px">{{ item.description || '-' }}</span>
        </template>
        <template #item.assignee="{ item }">{{ item.assignee?.full_name ?? '-' }}</template>
        <template #item.status="{ item }">
          <VChip :color="waterColor('requestStatus', item.status)">{{ waterLabel('requestStatus', item.status) }}</VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <RowMenu v-if="hasPermission('update-status-service-requests') || hasPermission('edit-service-requests') || hasPermission('delete-service-requests')">
              <template v-if="hasPermission('update-status-service-requests')">
                <VListItem
                  v-for="s in waterOptions('requestStatus').filter((o) => o.value !== item.status)"
                  :key="s.value"
                  link
                  prepend-icon="mdi-arrow-right"
                  @click="setStatus(item, s.value)"
                >
                  <VListItemTitle>{{ s.title }}</VListItemTitle>
                </VListItem>
                <VDivider />
              </template>
              <VListItem v-if="hasPermission('edit-service-requests')" link prepend-icon="mdi-pencil-outline" @click="openForm(item.id)">
                <VListItemTitle>{{ t.t('common.edit', 'Edit') }}</VListItemTitle>
              </VListItem>
              <VListItem v-if="hasPermission('delete-service-requests')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(item)">
                <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
              </VListItem>
            </RowMenu>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per request -->
        <template #card="{ item }">
          <VCard variant="outlined" class="sr-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" variant="tonal" :color="waterColor('requestType', item.request_type)">
                  <VIcon icon="mdi-tools" size="24" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ item.customer?.full_name ?? '-' }}</span>
                    <span class="text-medium-emphasis text-no-wrap">· {{ item.ticket_number }}</span>
                    <VSpacer />
                    <VChip size="small" variant="tonal" color="secondary" class="font-weight-bold flex-shrink-0">{{ formatDateBySelectedFormat(item.created_at, false) }}</VChip>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="waterColor('requestStatus', item.status)" variant="tonal" size="small">{{ waterLabel('requestStatus', item.status) }}</VChip>
                    <VChip :color="waterColor('requestType', item.request_type)" variant="outlined" size="small">{{ waterLabel('requestType', item.request_type) }}</VChip>
                  </div>
                </div>
              </div>

              <div class="sr-card-box mt-3">
                <div class="sr-card-row">
                  <span><VIcon icon="mdi-map-marker-outline" size="16" /> {{ t.t('pages.service_requests.location', 'Location') }}</span>
                  <span class="font-weight-medium">{{ item.connection?.location_code ?? '-' }}</span>
                </div>
                <div class="sr-card-row">
                  <span><VIcon icon="mdi-phone-outline" size="16" /> {{ t.t('pages.service_requests.phone', 'Phone') }}</span>
                  <span>{{ item.customer?.phone ?? '-' }}</span>
                </div>
                <div class="sr-card-row">
                  <span><VIcon icon="mdi-account-hard-hat-outline" size="16" /> {{ t.t('pages.service_requests.assigned_to', 'Assigned To') }}</span>
                  <span>{{ item.assignee?.full_name ?? '-' }}</span>
                </div>
                <div v-if="item.description" class="sr-card-desc text-body-2">{{ item.description }}</div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VBtn v-if="hasPermission('update-status-service-requests')" v-tooltip="t.t('common.status', 'Status')" icon variant="tonal" color="info" rounded="lg" size="small">
                <VIcon icon="mdi-swap-horizontal" />
                <VMenu activator="parent">
                  <VList>
                    <VListItem
                      v-for="s in waterOptions('requestStatus').filter((o) => o.value !== item.status)"
                      :key="s.value"
                      link
                      prepend-icon="mdi-arrow-right"
                      @click="setStatus(item, s.value)"
                    >
                      <VListItemTitle>{{ s.title }}</VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </VBtn>
              <VBtn v-if="hasPermission('edit-service-requests')" v-tooltip="t.t('common.edit', 'Edit')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="openForm(item.id)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn v-if="hasPermission('delete-service-requests')" v-tooltip="t.t('common.delete', 'Delete')" icon variant="tonal" color="error" rounded="lg" size="small" @click="remove(item)">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <ServiceRequestFormDialog v-model="dialogForm" :item-id="editId" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="serviceRequestDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-service-requests')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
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
import ServiceRequestFormDialog from "@/components/customs/service-request/ServiceRequestFormDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { serviceRequestDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [searchQuery.value, requestType.value, status.value, assignedTo.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  branchId.value = null;
  zoneIds.value = [];
  requestType.value = null;
  status.value = null;
  assignedTo.value = null;
};


const headers = computed(() => [
  { title: t.t("pages.service_requests.ticket", "Ticket"), key: "ticket_number", sortable: false },
  { title: t.t("pages.service_requests.date", "Date"), key: "created_at", sortable: false },
  { title: t.t("pages.service_requests.type", "Type"), key: "request_type", sortable: false },
  { title: t.t("pages.service_requests.customer", "Customer"), key: "customer", sortable: false },
  { title: t.t("pages.service_requests.phone", "Phone"), key: "phone", sortable: false },
  { title: t.t("pages.service_requests.location", "Location"), key: "location", sortable: false },
  { title: t.t("common.description", "Description"), key: "description", sortable: false },
  { title: t.t("pages.service_requests.assigned_to", "Assigned To"), key: "assignee", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 130 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const editId = ref(null);
const searchQuery = ref("");
const requestType = ref(null);
const status = ref(null);
const assignedTo = ref(null);
const staff = ref([]);
// Branch: the request's branch. Zones: the zone of its connection.
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/service-request",
  () => ({ keyword: searchQuery.value, request_type: requestType.value, status: status.value, assigned_to: assignedTo.value, branch_id: branchId.value, zone_ids: zoneIds.value }),
  [searchQuery, requestType, status, assignedTo, branchId, zoneIds],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const setStatus = async (item, value) => {
  try {
    await axiosInstance.put(`/service-request/${item.id}/status`, { status: value });
    fetch();
  } catch (error) {
    console.error("Error updating status:", error);
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.ticket_number})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/service-request/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting service request:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/service-request/${viewItem.value.id}` : ""));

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
  const [staffRes, zoneRes] = await Promise.all([axiosInstance.get("/employee/options"), axiosInstance.get("/zone/options")]);
  staff.value = staffRes.data.data;
  zones.value = zoneRes.data.data;
});
</script>

<style scoped>
.sr-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.sr-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.sr-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
.sr-card-desc {
  display: -webkit-box;
  overflow: hidden;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  margin-block-start: 4px;
  padding-block: 6px 2px;
  color: rgba(var(--v-theme-on-surface), 0.7);
}
</style>
