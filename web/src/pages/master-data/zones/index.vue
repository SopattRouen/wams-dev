<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
          </VCol>
          <!-- Branch / zones: a main zone shows with its sub-zones. -->
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="fetch">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-if="hasPermission('create-zones')" v-tooltip="t.t('pages.zones.add', 'Add Zone')" icon rounded="sm" @click="openForm(null)">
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
        <template #item.branch="{ item }">
          <span v-if="item.branch" class="text-no-wrap">{{ item.branch.name_kh }}</span>
          <span v-else class="text-medium-emphasis">-</span>
        </template>
        <template #item.parent="{ item }">
          {{ item.parent ? `${item.parent.code} - ${item.parent.name}` : '-' }}
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.edit', 'Edit')" v-if="hasPermission('edit-zones')" icon variant="text" @click="openForm(item.id)">
              <VIcon icon="mdi-pencil-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="hasPermission('delete-zones')" icon variant="text" color="error" @click="remove(item)">
              <VIcon icon="mdi-trash-can-outline" />
            </VBtn>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per zone -->
        <template #card="{ item }">
          <VCard variant="outlined" class="zn-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="primary" variant="tonal">
                  <VIcon icon="mdi-map-marker-radius-outline" size="24" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="text-h6 text-primary font-weight-bold text-truncate">{{ item.name }}</div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip color="primary" variant="tonal" size="small" class="font-weight-bold">{{ item.code }}</VChip>
                    <VChip v-if="item.parent" color="secondary" variant="outlined" size="small" prepend-icon="mdi-file-tree-outline">{{ item.parent.code }}</VChip>
                  </div>
                  <div v-if="item.branch" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mt-1 text-truncate">
                    <VIcon icon="mdi-office-building-outline" size="16" />{{ item.branch.name_kh }}
                  </div>
                </div>
              </div>

              <div class="zn-card-box mt-3">
                <div class="zn-card-row">
                  <span><VIcon icon="mdi-file-tree-outline" size="16" /> {{ t.t('pages.zones.parent', 'Parent Zone') }}</span>
                  <span class="font-weight-medium text-truncate">{{ item.parent ? `${item.parent.code} - ${item.parent.name}` : '-' }}</span>
                </div>
                <div class="zn-card-row">
                  <span><VIcon icon="mdi-map-marker-multiple-outline" size="16" /> {{ t.t('pages.zones.sub_zones', 'Sub-zones') }}</span>
                  <span class="font-weight-bold text-primary">{{ item.children_count ?? 0 }}</span>
                </div>
                <div class="zn-card-row">
                  <span><VIcon icon="mdi-pipe" size="16" /> {{ t.t('pages.zones.connections', 'Connections') }}</span>
                  <span class="font-weight-bold text-primary">{{ item.connections_count ?? 0 }}</span>
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VBtn v-if="hasPermission('edit-zones')" v-tooltip="t.t('common.edit', 'Edit')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="openForm(item.id)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn v-if="hasPermission('delete-zones')" v-tooltip="t.t('common.delete', 'Delete')" icon variant="tonal" color="error" rounded="lg" size="small" @click="remove(item)">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <ZoneFormDialog v-model="dialogForm" :item-id="editId" :refetch="refetchAll" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="zoneDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-zones')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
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
import ZoneFormDialog from "@/components/customs/zone/ZoneFormDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { zoneDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [searchQuery.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  branchId.value = null;
  zoneIds.value = [];
};


const headers = computed(() => [
  { title: t.t("pages.zones.code", "Code"), key: "code", sortable: false },
  { title: t.t("common.name", "Name"), key: "name", sortable: false },
  { title: t.t("common.branch", "Branch"), key: "branch", sortable: false },
  { title: t.t("pages.zones.parent", "Parent Zone"), key: "parent", sortable: false },
  { title: t.t("pages.zones.sub_zones", "Sub-zones"), key: "children_count", sortable: false },
  { title: t.t("pages.zones.connections", "Connections"), key: "connections_count", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 160 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const editId = ref(null);
const searchQuery = ref("");
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/zone",
  () => ({ keyword: searchQuery.value, branch_id: branchId.value, zone_ids: zoneIds.value }),
  [searchQuery, branchId, zoneIds],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const loadZones = async () => {
  const res = await axiosInstance.get("/zone/options");
  zones.value = res.data.data;
};

const refetchAll = () => Promise.all([fetch(), loadZones()]);

const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.code})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/zone/${item.id}`);
    refetchAll();
  } catch (error) {
    console.error("Error deleting zone:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/zone/${viewItem.value.id}` : ""));

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

const editFromView = () => {
  dialogView.value = false;
  openForm(viewItem.value.id);
};

onMounted(refetchAll);
</script>

<style scoped>
.zn-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.zn-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.zn-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
</style>
