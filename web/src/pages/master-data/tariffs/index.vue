<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
          </VCol>
          <!-- Branch / zones: the tariffs that apply there (incl. "all branches / zones" ones). -->
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="customerType" :items="waterOptions('customerType')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.tariffs.customer_type', 'Customer Type')" />
          </VCol>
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
              <VBtn v-if="hasPermission('create-tariffs')" v-tooltip="t.t('pages.tariffs.add', 'Add Tariff')" icon rounded="sm" @click="openForm(null)">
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
        <template #item.name="{ item }">
          <span class="font-weight-medium">{{ item.name }}</span>
        </template>
        <template #item.customer_type="{ item }">
          <VChip :color="waterColor('customerType', item.customer_type)">{{ waterLabel('customerType', item.customer_type) }}</VChip>
        </template>
        <template #item.blocks="{ item }">
          <div v-for="b in item.blocks" :key="b.id" class="text-no-wrap text-body-2">
            {{ b.from_m3 }} – {{ b.to_m3 ?? '∞' }} m³ : <strong>{{ riel(b.rate) }} ៛</strong>
          </div>
        </template>
        <template #item.branch="{ item }">
          <span v-if="item.branch" class="text-no-wrap">{{ item.branch.name_kh }}</span>
          <span v-else class="text-medium-emphasis">{{ t.t('pages.tariffs.all_branches', 'All branches') }}</span>
        </template>
        <template #item.zones="{ item }">
          <div v-if="item.zone_list?.length" class="d-flex flex-wrap gap-1 py-1" style="max-inline-size: 220px;">
            <VChip v-for="z in item.zone_list" :key="z.id" color="success" prepend-icon="mdi-map-marker-outline">{{ z.code }}</VChip>
          </div>
          <span v-else class="text-medium-emphasis">{{ t.t('pages.tariffs.all_zones', 'All zones') }}</span>
        </template>
        <template #item.meter_sizes="{ item }">
          <div v-if="item.meter_sizes?.length" class="d-flex flex-wrap gap-1 py-1">
            <VChip v-for="sz in item.meter_sizes" :key="sz" color="info" prepend-icon="mdi-gauge">{{ sz }}</VChip>
          </div>
          <span v-else class="text-medium-emphasis">{{ t.t('pages.tariffs.all_sizes', 'All sizes') }}</span>
        </template>
        <template #item.meter_rent="{ item }">{{ riel(item.meter_rent) }} ៛</template>
        <template #item.effective="{ item }">
          <span class="text-no-wrap">{{ d(item.effective_from) }} → {{ item.effective_to ? d(item.effective_to) : t.t('common.present', 'Present') }}</span>
        </template>
        <template #item.status="{ item }">
          <VSwitch v-if="hasPermission('toggle-tariffs')" :model-value="item.is_active" color="success" hide-details @update:model-value="toggle(item)" />
          <VChip v-else :color="item.is_active ? 'success' : 'error'">
            {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
          </VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.edit', 'Edit')" v-if="hasPermission('edit-tariffs')" icon variant="text" @click="openForm(item.id)">
              <VIcon icon="mdi-pencil-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="hasPermission('delete-tariffs')" icon variant="text" color="error" @click="remove(item)">
              <VIcon icon="mdi-trash-can-outline" />
            </VBtn>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per tariff -->
        <template #card="{ item }">
          <VCard variant="outlined" class="tf-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" :color="waterColor('customerType', item.customer_type)" variant="tonal">
                  <VIcon icon="mdi-cash-multiple" size="24" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="text-h6 text-primary font-weight-bold text-truncate">{{ item.name }}</div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="waterColor('customerType', item.customer_type)" variant="tonal" size="small">{{ waterLabel('customerType', item.customer_type) }}</VChip>
                    <VChip :color="item.is_active ? 'success' : 'error'" variant="outlined" size="small">
                      {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
                    </VChip>
                  </div>
                  <div class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mt-1 text-truncate">
                    <VIcon icon="mdi-office-building-outline" size="16" />{{ item.branch ? item.branch.name_kh : t.t('pages.tariffs.all_branches', 'All branches') }}
                  </div>
                </div>
              </div>

              <div class="tf-card-box mt-3">
                <!-- The price blocks: from – to m³ : rate -->
                <div v-for="b in item.blocks" :key="b.id" class="tf-card-row">
                  <span><VIcon icon="mdi-water-outline" size="16" /> {{ b.from_m3 }} – {{ b.to_m3 ?? '∞' }} m³</span>
                  <span class="font-weight-bold text-primary">{{ riel(b.rate) }} ៛</span>
                </div>
                <div class="tf-card-row tf-card-sep">
                  <span><VIcon icon="mdi-gauge" size="16" /> {{ t.t('pages.tariffs.meter_rent', 'Meter Rent') }}</span>
                  <span class="font-weight-medium">{{ riel(item.meter_rent) }} ៛</span>
                </div>
                <div class="tf-card-row">
                  <span><VIcon icon="mdi-map-marker-outline" size="16" /> {{ t.t('pages.tariffs.zones', 'Zones') }}</span>
                  <span class="d-flex align-center gap-1 justify-end tf-card-chips">
                    <template v-if="item.zone_list?.length">
                      <VChip v-for="z in item.zone_list" :key="z.id" size="x-small" variant="tonal" color="success">{{ z.code }}</VChip>
                    </template>
                    <span v-else>{{ t.t('pages.tariffs.all_zones', 'All zones') }}</span>
                  </span>
                </div>
                <div class="tf-card-row">
                  <span><VIcon icon="mdi-ruler" size="16" /> {{ t.t('pages.tariffs.meter_sizes', 'Meter Sizes') }}</span>
                  <span class="d-flex align-center gap-1 justify-end tf-card-chips">
                    <template v-if="item.meter_sizes?.length">
                      <VChip v-for="sz in item.meter_sizes" :key="sz" size="x-small" variant="tonal" color="info">{{ sz }}</VChip>
                    </template>
                    <span v-else>{{ t.t('pages.tariffs.all_sizes', 'All sizes') }}</span>
                  </span>
                </div>
                <div class="tf-card-row">
                  <span><VIcon icon="mdi-calendar-range" size="16" /> {{ t.t('pages.tariffs.effective', 'Effective') }}</span>
                  <span>{{ d(item.effective_from) }} → {{ item.effective_to ? d(item.effective_to) : t.t('common.present', 'Present') }}</span>
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3 gap-2">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VSwitch
                v-if="hasPermission('toggle-tariffs')"
                :model-value="item.is_active"
                color="success"
                density="compact"
                hide-details
                class="flex-grow-0 me-1"
                @update:model-value="toggle(item)"
              />
              <VBtn v-if="hasPermission('edit-tariffs')" v-tooltip="t.t('common.edit', 'Edit')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="openForm(item.id)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn v-if="hasPermission('delete-tariffs')" v-tooltip="t.t('common.delete', 'Delete')" icon variant="tonal" color="error" rounded="lg" size="small" @click="remove(item)">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <TariffFormDialog v-model="dialogForm" :item-id="editId" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="tariffDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-tariffs')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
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
import TariffFormDialog from "@/components/customs/tariff/TariffFormDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { tariffDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { riel, waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [searchQuery.value, customerType.value, isActive.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  customerType.value = null;
  isActive.value = null;
  branchId.value = null;
  zoneIds.value = [];
};

const d = (v) => formatDateBySelectedFormat(v, false);

const headers = computed(() => [
  { title: t.t("common.name", "Name"), key: "name", sortable: false },
  { title: t.t("pages.tariffs.customer_type", "Customer Type"), key: "customer_type", sortable: false },
  { title: t.t("pages.tariffs.blocks", "Price Blocks"), key: "blocks", sortable: false },
  { title: t.t("pages.tariffs.branch", "Branch"), key: "branch", sortable: false },
  { title: t.t("pages.tariffs.zones", "Zones"), key: "zones", sortable: false },
  { title: t.t("pages.tariffs.meter_sizes", "Meter Size"), key: "meter_sizes", sortable: false },
  { title: t.t("pages.tariffs.meter_rent", "Meter Rent"), key: "meter_rent", sortable: false },
  { title: t.t("pages.tariffs.effective", "Effective"), key: "effective", sortable: false },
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
const customerType = ref(null);
const isActive = ref(null);
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/tariff",
  () => ({ keyword: searchQuery.value, customer_type: customerType.value, is_active: isActive.value, branch_id: branchId.value, zone_ids: zoneIds.value }),
  [searchQuery, customerType, isActive, branchId, zoneIds],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const toggle = async (item) => {
  try {
    await axiosInstance.put(`/tariff/${item.id}/toggle-status`);
    fetch();
  } catch (error) {
    console.error("Error toggling tariff:", error);
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.name})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/tariff/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting tariff:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/tariff/${viewItem.value.id}` : ""));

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
.tf-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.tf-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.tf-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
.tf-card-sep {
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  margin-block-start: 2px;
}
.tf-card-chips {
  overflow: hidden;
  min-inline-size: 0;
}
</style>
