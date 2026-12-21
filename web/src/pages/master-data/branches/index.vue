<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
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
              <VBtn v-if="hasPermission('create-branches')" v-tooltip="t.t('pages.branches.add', 'Add Branch')" icon rounded="sm" @click="openForm(null)">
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
        <template #item.code="{ item }">
          <VChip color="primary" variant="tonal" class="font-weight-bold">{{ item.code }}</VChip>
        </template>
        <template #item.name_kh="{ item }">
          <span class="font-weight-medium">{{ item.name_kh }}</span>
        </template>
        <template #item.address_kh="{ item }">
          <div class="text-truncate" style="max-inline-size: 260px;">{{ item.address_kh || '-' }}</div>
        </template>
        <template #item.phones="{ item }">
          <span class="text-no-wrap">{{ item.phones || '-' }}</span>
        </template>
        <template #item.prefixes="{ item }">
          <span class="text-no-wrap">{{ item.invoice_prefix }} / {{ item.receipt_prefix }}</span>
        </template>
        <template #item.status="{ item }">
          <VSwitch v-if="hasPermission('edit-branches')" :model-value="item.is_active" color="success" hide-details @update:model-value="toggle(item)" />
          <VChip v-else :color="item.is_active ? 'success' : 'error'">
            {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
          </VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.edit', 'Edit')" v-if="hasPermission('edit-branches')" icon variant="text" @click="openForm(item.id)">
              <VIcon icon="mdi-pencil-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="hasPermission('delete-branches')" icon variant="text" color="error" @click="remove(item)">
              <VIcon icon="mdi-trash-can-outline" />
            </VBtn>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per branch -->
        <template #card="{ item }">
          <VCard variant="outlined" class="br-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="primary" variant="tonal">
                  <VIcon icon="mdi-office-building-outline" size="24" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="text-h6 text-primary font-weight-bold text-truncate">{{ item.name_kh }}</div>
                  <div v-if="item.name_en" class="text-body-2 text-medium-emphasis text-truncate">{{ item.name_en }}</div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip color="primary" variant="outlined" size="small" class="font-weight-bold">{{ item.code }}</VChip>
                    <VChip :color="item.is_active ? 'success' : 'error'" variant="tonal" size="small">
                      {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
                    </VChip>
                    <span v-if="item.phones" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis text-truncate">
                      <VIcon icon="mdi-phone-outline" size="16" />{{ item.phones }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="br-card-box mt-3">
                <div class="br-card-row">
                  <span><VIcon icon="mdi-map-marker-multiple-outline" size="16" /> {{ t.t('pages.branches.zones', 'Zones') }}</span>
                  <span class="font-weight-bold text-primary">{{ item.zones_count ?? 0 }}</span>
                </div>
                <div class="br-card-row">
                  <span><VIcon icon="mdi-account-group-outline" size="16" /> {{ t.t('pages.branches.employees', 'Employees') }}</span>
                  <span class="font-weight-bold text-primary">{{ item.employees_count ?? 0 }}</span>
                </div>
                <div class="br-card-row">
                  <span><VIcon icon="mdi-file-document-outline" size="16" /> {{ t.t('pages.branches.prefixes', 'Invoice / Receipt prefix') }}</span>
                  <span class="font-weight-medium">{{ item.invoice_prefix }} / {{ item.receipt_prefix }}</span>
                </div>
                <div v-if="item.address_kh" class="br-card-addr text-body-2">
                  <VIcon icon="mdi-map-marker-outline" size="16" /> {{ item.address_kh }}
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VSwitch
                v-if="hasPermission('edit-branches')"
                :model-value="item.is_active"
                color="success"
                density="compact"
                hide-details
                class="flex-grow-0 me-1"
                @update:model-value="toggle(item)"
              />
              <VBtn v-if="hasPermission('edit-branches')" v-tooltip="t.t('common.edit', 'Edit')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="openForm(item.id)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn v-if="hasPermission('delete-branches')" v-tooltip="t.t('common.delete', 'Delete')" icon variant="tonal" color="error" rounded="lg" size="small" @click="remove(item)">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <BranchFormDialog v-model="dialogForm" :item-id="editId" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="branchDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-branches')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
          {{ t.t('common.edit', 'Edit') }}
        </VBtn>
      </template>
    </DetailDrawer>
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import BranchFormDialog from "@/components/customs/branch/BranchFormDialog.vue";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import { useBranches } from "@/composables/useBranches";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { branchDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => [searchQuery.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
};

const { load: reloadBranches } = useBranches();

const headers = computed(() => [
  { title: t.t("pages.branches.code", "Code"), key: "code", sortable: false },
  { title: t.t("common.name", "Name"), key: "name_kh", sortable: false },
  { title: t.t("pages.branches.address_only", "Address"), key: "address_kh", sortable: false },
  { title: t.t("pages.branches.phones", "Phones"), key: "phones", sortable: false },
  { title: t.t("pages.branches.prefixes", "Invoice / Receipt prefix"), key: "prefixes", sortable: false, headerProps: { class: "text-no-wrap" } },
  { title: t.t("pages.branches.zones", "Zones"), key: "zones_count", sortable: false },
  { title: t.t("pages.branches.employees", "Employees"), key: "employees_count", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 160 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const editId = ref(null);
const searchQuery = ref("");

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/branch",
  () => ({ keyword: searchQuery.value }),
  [searchQuery],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const toggle = async (item) => {
  try {
    await axiosInstance.patch(`/branch/${item.id}/toggle-status`);
    fetch();
    reloadBranches(true);
  } catch (error) {
    console.error("Error toggling branch:", error);
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.code})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/branch/${item.id}`);
    fetch();
    reloadBranches(true);
  } catch (error) {
    console.error("Error deleting branch:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/branch/${viewItem.value.id}` : ""));

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

const editFromView = () => {
  dialogView.value = false;
  openForm(viewItem.value.id);
};

onMounted(fetch);
</script>

<style scoped>
.br-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.br-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.br-card-row > span:first-child {
  overflow: hidden;
  color: rgba(var(--v-theme-on-surface), 0.7);
  text-overflow: ellipsis;
}
.br-card-addr {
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
