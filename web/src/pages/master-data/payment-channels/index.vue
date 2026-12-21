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
              <VBtn v-if="hasPermission('create-payment-channels')" v-tooltip="t.t('pages.payment_channels.add', 'Add Payment Channel')" icon rounded="sm" @click="openForm(null)">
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
          <div class="d-flex align-center gap-3">
            <VAvatar size="36" rounded="lg" color="secondary" variant="tonal">
              <VImg v-if="item.logo_path" :src="fileHref(item.logo_path)" />
              <VIcon v-else icon="mdi-bank-outline" />
            </VAvatar>
            <span class="font-weight-medium">{{ item.name }}</span>
          </div>
        </template>
        <template #item.show_on_invoice="{ item }">
          <VIcon :icon="item.show_on_invoice ? 'mdi-check' : 'mdi-minus'" :color="item.show_on_invoice ? 'success' : 'secondary'" />
        </template>
        <template #item.status="{ item }">
          <VSwitch v-if="hasPermission('toggle-payment-channels')" :model-value="item.is_active" color="success" hide-details @update:model-value="toggle(item)" />
          <VChip v-else :color="item.is_active ? 'success' : 'error'">
            {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
          </VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.edit', 'Edit')" v-if="hasPermission('edit-payment-channels')" icon variant="text" @click="openForm(item.id)">
              <VIcon icon="mdi-pencil-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="hasPermission('delete-payment-channels')" icon variant="text" color="error" @click="remove(item)">
              <VIcon icon="mdi-trash-can-outline" />
            </VBtn>
          </div>
        </template>
      </ListTable>
    </VCard>

    <PaymentChannelFormDialog v-model="dialogForm" :item-id="editId" :refetch="fetch" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="paymentChannelDetail">
      <template #actions>
        <VBtn v-if="hasPermission('edit-payment-channels')" variant="tonal" prepend-icon="mdi-pencil-outline" @click="editFromView">
          {{ t.t('common.edit', 'Edit') }}
        </VBtn>
      </template>
    </DetailDrawer>
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import PaymentChannelFormDialog from "@/components/customs/payment-channel/PaymentChannelFormDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { paymentChannelDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { fileHref } from "@/utils/fileHref";
import { hasPermission } from "@/utils/hasPermission";
import { computed, onMounted, ref } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => [searchQuery.value, isActive.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  isActive.value = null;
};


const headers = computed(() => [
  { title: t.t("pages.payment_channels.code", "Code"), key: "code", sortable: false },
  { title: t.t("common.name", "Name"), key: "name", sortable: false },
  { title: t.t("pages.payment_channels.order", "Order"), key: "sort_order", sortable: false },
  { title: t.t("pages.payment_channels.show_on_invoice", "On Invoice"), key: "show_on_invoice", sortable: false },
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

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/payment-channel",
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
    await axiosInstance.put(`/payment-channel/${item.id}/toggle-status`);
    fetch();
  } catch (error) {
    console.error("Error toggling payment channel:", error);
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
    await axiosInstance.delete(`/payment-channel/${item.id}`);
    fetch();
  } catch (error) {
    console.error("Error deleting payment channel:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/payment-channel/${viewItem.value.id}` : ""));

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
