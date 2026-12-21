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
              <VBtn v-if="hasPermission(`create-${perm}`)" v-tooltip="createTitle" icon rounded="sm" @click="openForm(null)">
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
        <template #item.name_kh="{ item }">
          <VChip :color="item.color || 'secondary'">{{ item.name_kh }}</VChip>
        </template>
        <template #item.code="{ item }">
          <span :class="sizes ? 'font-weight-medium' : ''">{{ item.code }}</span>
          <VIcon v-if="item.is_locked" v-tooltip="lockedHint" icon="mdi-lock-outline" size="18" class="ms-1 wams-icon-grey" />
        </template>
        <template #item.status="{ item }">
          <VSwitch v-if="hasPermission(`toggle-${perm}`) && !item.is_locked" :model-value="item.is_active" color="success" hide-details @update:model-value="toggle(item)" />
          <VChip v-else :color="item.is_active ? 'success' : 'error'">
            {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
          </VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-if="hasPermission(`edit-${perm}`)" v-tooltip="t.t('common.edit', 'Edit')" icon variant="text" @click="openForm(item.uuid)">
              <VIcon icon="mdi-pencil-outline" />
            </VBtn>
            <VBtn v-if="hasPermission(`delete-${perm}`) && !item.is_locked" v-tooltip="t.t('common.delete', 'Delete')" icon variant="text" color="error" @click="remove(item)">
              <VIcon icon="mdi-trash-can-outline" />
            </VBtn>
          </div>
        </template>
      </ListTable>
    </VCard>

    <LookupFormDialog v-model="dialogForm" :group="group" :item-id="editId" :create-title="createTitle" :edit-title="editTitle" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="lookupDetail(sizes, icon)">
      <template #actions>
        <VBtn v-if="hasPermission(`edit-${perm}`)" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
          {{ t.t('common.edit', 'Edit') }}
        </VBtn>
      </template>
    </DetailDrawer>
  </div>
</template>

<script setup>
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import LookupFormDialog from "@/components/customs/lookup/LookupFormDialog.vue";
import { useListView } from "@/composables/useListView";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { lookupDetail } from "@/utils/detailViews";
import { hasPermission } from "@/utils/hasPermission";
import { reloadLookups } from "@/utils/lookups";
import { computed, onMounted, ref } from "vue";

// One screen for every Master-data lookup list (customer types, meter sizes).
const props = defineProps({
  group: { type: String, required: true }, // customer_type | meter_size
  perm: { type: String, required: true }, // permission suffix: customer-types
  createTitle: { type: String, default: "" },
  editTitle: { type: String, default: "" },
  icon: { type: String, default: "mdi-account-group-outline" },
});

const t = useTranslateStore();
const listView = useListView();
const sizes = computed(() => props.group === "meter_size");
const lockedHint = computed(() => t.t("pages.lookups.locked_hint", "Used by the system: can be renamed, not deleted or turned off"));

const headers = computed(() => [
  ...(sizes.value
    ? [{ title: t.t("pages.lookups.meter_size", "Meter Size"), key: "code", sortable: false }]
    : [
        { title: t.t("pages.lookups.name_kh", "Name (Khmer)"), key: "name_kh", sortable: false },
        { title: t.t("pages.lookups.name_en", "Name (English)"), key: "name_en", sortable: false },
        { title: t.t("pages.lookups.code", "Code"), key: "code", sortable: false },
      ]),
  { title: t.t("pages.lookups.order", "Order"), key: "sort_order", sortable: false },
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
const isActive = ref(null);

const hasFilters = computed(() => [searchQuery.value, isActive.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  isActive.value = null;
};

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  `/lookup/${props.group}`,
  () => ({ keyword: searchQuery.value, is_active: isActive.value }),
  [searchQuery, isActive],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const openForm = (id) => {
  editId.value = id;
  dialogForm.value = true;
};

const toggle = async (item) => {
  try {
    await axiosInstance.put(`/lookup/${props.group}/${item.uuid}/toggle-status`);
    reloadLookups();
    fetch();
  } catch (error) {
    console.error("Error toggling lookup:", error);
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${sizes.value ? item.code : item.name_kh})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/lookup/${props.group}/${item.uuid}`);
    reloadLookups();
    fetch();
  } catch (error) {
    console.error("Error deleting lookup:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/lookup/${props.group}/${viewItem.value.uuid}` : ""));

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

const editFromView = () => {
  dialogView.value = false;
  openForm(viewItem.value.uuid);
};

onMounted(fetch);
</script>
