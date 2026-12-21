<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="role" :items="waterOptions('employeeRole')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.employees.role', 'Role')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" :label="t.t('pages.employees.zone', 'Zone')" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="isActive" :items="statusOptions" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('common.status', 'Status')" />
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
              <VBtn v-if="hasPermission('create-employees')" v-tooltip="t.t('pages.employees.add', 'Add Employee')" icon rounded="sm" @click="openForm(null)">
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
        <template #item.role="{ item }">
          <VChip :color="waterColor('employeeRole', item.role)">{{ waterLabel('employeeRole', item.role) }}</VChip>
        </template>
        <template #item.phone="{ item }"><span class="text-no-wrap">{{ item.phone ?? '-' }}</span></template>
        <template #item.branch="{ item }">
          <span v-if="item.branch" class="text-no-wrap">{{ item.branch.name_kh }}<VChip v-if="(item.user?.branches?.length ?? 0) > 1" v-tooltip="item.user?.branches.filter((b) => b.id !== item.branch?.id).map((b) => b.name_kh).join(', ')" size="x-small" class="ms-1">+{{ item.user?.branches.length - 1 }}</VChip></span>
          <span v-else class="text-medium-emphasis">-</span>
        </template>
        <template #item.zones="{ item }">
          <span v-if="item.zones?.length" class="text-no-wrap">{{ item.zones.map((z) => z.code).join(', ') }}</span>
          <span v-else class="text-medium-emphasis">-</span>
        </template>
        <template #item.status="{ item }">
          <VSwitch v-if="hasPermission('toggle-employees')" :model-value="item.is_active" color="success" hide-details @update:model-value="toggle(item)" />
          <VChip v-else :color="item.is_active ? 'success' : 'error'">
            {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
          </VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.edit', 'Edit')" v-if="hasPermission('edit-employees')" icon variant="text" @click="openForm(item.id)">
              <VIcon icon="mdi-pencil-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="hasPermission('delete-employees')" icon variant="text" color="error" @click="remove(item)">
              <VIcon icon="mdi-trash-can-outline" />
            </VBtn>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per employee -->
        <template #card="{ item }">
          <VCard variant="outlined" class="em-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" :color="waterColor('employeeRole', item.role)" variant="tonal">
                  <span class="text-h6 font-weight-medium">{{ userInitials(item) }}</span>
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ item.full_name }}</span>
                    <span class="text-medium-emphasis text-no-wrap">· {{ item.employee_code }}</span>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="waterColor('employeeRole', item.role)" variant="tonal" size="small">{{ waterLabel('employeeRole', item.role) }}</VChip>
                    <VChip :color="item.is_active ? 'success' : 'error'" variant="outlined" size="small">
                      {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
                    </VChip>
                  </div>
                  <div v-if="item.branch" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mt-1 text-truncate">
                    <VIcon icon="mdi-office-building-outline" size="16" />{{ item.branch.name_kh }}
                  </div>
                </div>
              </div>

              <div class="em-card-box mt-3">
                <div class="em-card-row">
                  <span><VIcon icon="mdi-account-key-outline" size="16" /> {{ t.t('detail.username', 'Username') }}</span>
                  <span class="font-weight-medium text-truncate">{{ item.username ?? '-' }}</span>
                </div>
                <div class="em-card-row">
                  <span><VIcon icon="mdi-phone-outline" size="16" /> {{ t.t('detail.phone', 'Phone') }}</span>
                  <span>{{ item.phone ?? '-' }}</span>
                </div>
                <div class="em-card-row">
                  <span><VIcon icon="mdi-map-marker-radius-outline" size="16" /> {{ t.t('pages.employees.zones', 'Zones') }}</span>
                  <span class="d-flex align-center gap-1 flex-wrap justify-end">
                    <template v-if="item.zones?.length">
                      <VChip v-for="z in item.zones" :key="z.id" size="x-small" variant="tonal" color="primary">{{ z.code }}</VChip>
                    </template>
                    <span v-else>-</span>
                  </span>
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VSwitch
                v-if="hasPermission('toggle-employees')"
                v-tooltip="t.t('common.status', 'Status')"
                :model-value="item.is_active"
                color="success"
                density="compact"
                hide-details
                class="flex-grow-0 me-1"
                @update:model-value="toggle(item)"
              />
              <VBtn v-if="hasPermission('edit-employees')" v-tooltip="t.t('common.edit', 'Edit')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="openForm(item.id)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn v-if="hasPermission('delete-employees')" v-tooltip="t.t('common.delete', 'Delete')" icon variant="tonal" color="error" rounded="lg" size="small" @click="remove(item)">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <EmployeeFormDialog v-model="dialogForm" :item-id="editId" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="employeeDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-employees')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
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
import EmployeeFormDialog from "@/components/customs/employee/EmployeeFormDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { employeeDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [searchQuery.value, role.value, isActive.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  role.value = null;
  branchId.value = null;
  zoneIds.value = [];
  isActive.value = null;
};


const headers = computed(() => [
  { title: t.t("pages.employees.code", "Code"), key: "employee_code", sortable: false },
  { title: t.t("common.name", "Name"), key: "full_name", sortable: false },
  { title: t.t("pages.employees.role", "Role"), key: "role", sortable: false },
  { title: t.t("pages.employees.username", "Username"), key: "username", sortable: false },
  { title: t.t("pages.employees.phone", "Phone"), key: "phone", sortable: false },
  { title: t.t("common.branch", "Branch"), key: "branch", sortable: false },
  { title: t.t("pages.employees.zones", "Zones"), key: "zones", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 160 },
]);

const statusOptions = computed(() => [
  { title: t.t("common.active", "Active"), value: "1" },
  { title: t.t("common.inactive", "Inactive"), value: "0" },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const editId = ref(null);
const searchQuery = ref("");
const role = ref(null);
// Branch: the employee's branch. Zones: employees working any of them.
const branchId = ref(null);
const zoneIds = ref([]);
const isActive = ref(null);
const zones = ref([]);

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/employee",
  () => ({ keyword: searchQuery.value, role: role.value, branch_id: branchId.value, zone_ids: zoneIds.value, is_active: isActive.value }),
  [searchQuery, role, branchId, zoneIds, isActive],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const toggle = async (item) => {
  try {
    await axiosInstance.put(`/employee/${item.id}/toggle-status`);
    fetch();
  } catch (error) {
    console.error("Error toggling employee:", error);
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.full_name})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/employee/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting employee:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/employee/${viewItem.value.id}` : ""));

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
  const res = await axiosInstance.get("/zone/options");
  zones.value = res.data.data;
});
</script>

<style scoped>
.em-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.em-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.em-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
</style>
