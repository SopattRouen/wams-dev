<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <v-card>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField
              v-model="searchQuery"
              variant="outlined"
              :label="t.t('pages.settings_role.search_role_label', 'Search Role')"
              prepend-inner-icon="mdi-magnify"
              clearable
            />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect
              v-model="selectedStatus"
              :items="statusOptions"
              item-title="title"
              item-value="value"
              clearable
              clear-icon="mdi-close"
              variant="outlined"
              :label="t.t('pages.settings_role.select_status', 'Select Status')"
            />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="getData">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-if="hasPermission('create-role-setting')" v-tooltip="t.t('pages.settings_role.add_new_role', 'Add New Role')" icon rounded="sm" @click="dialogCreate = true">
                <VIcon icon="mdi-plus" />
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />
      <ListTable
        :grid="listView === 'grid'"
        v-model:items-per-page="perPage"
        v-model:page="page"
        v-model:sort-by="sortBy"
        :items-length="total"
        :headers="headers"
        :items="roleData"
        :loading="loading"
        fixed-header
        show-current-page
        :items-per-page-options="[10, 20, 50]"
        @update:sort-by="handleSortChange"
        @update:page="handlePageChange"
        @update:items-per-page="handlePerPageChange"
      >
        <!-- full name -->
        <template #item.name="{ item }">
          <div class="d-flex align-center">
            <VAvatar size="32" color="primary">
              <v-icon>mdi-account-check-outline</v-icon>
            </VAvatar>
            <div class="d-flex flex-column ms-3">
              <span
                class="d-block font-weight-medium text-high-emphasis text-truncate"
                >{{ item.name }}</span
              >
            </div>
          </div>
        </template>

        <template #item.created_at="{ item }">
          <span>{{
            formTranslater(
              formatDateBySelectedFormat(item.created_at, false, true)
            )
          }}</span>
        </template>

        <template #item.updated_at="{ item }">
          <span>{{ formatDateBySelectedFormat(item.updated_at) }}</span>
        </template>

        <template #item.status="{ item }">
          <v-chip v-if="item.is_active" size="small" color="success">
            {{ t.t('common.active', 'Active') }}
          </v-chip>
          <v-chip v-else size="small" color="error">{{ t.t('common.inactive', 'Inactive') }}</v-chip>
        </template>

        <!-- Actions -->
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-2">
            <VSwitch
              v-if="hasPermission('toggle-role-setting')"
              v-model="item.is_active"
              :loading="pending"
              @change="toggleStatus(item?.id)"
              color="success"
              hide-details
            />
            <RowMenu>
              <VListItem
                link
                @click="editRole(item)"
                v-if="hasPermission('update-role-setting')"
              >
                <template #prepend>
                  <VIcon icon="mdi-pencil-outline" />
                </template>
                <VListItemTitle>{{ t.t('common.edit', 'Edit') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="deleteRole(item)"
                class="text-error"
                v-if="hasPermission('delete-role-setting')"
              >
                <template #prepend>
                  <VIcon icon="mdi-trash-can-outline" />
                </template>
                <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
              </VListItem>
            </RowMenu>
          </div>
        </template>
      </ListTable>
    </v-card>
    <CreateRoleDialog v-model="dialogCreate" :refetch-list="getData" />
    <UpdateRoleDialog
      :init-id="updateId"
      v-model="dialogUpdate"
      :refetch-list="getData"
    />
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { computed, onMounted, ref, watch } from "vue";

import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import CreateRoleDialog from "@/components/customs/settings/role/CreateRoleDialog.vue";
import UpdateRoleDialog from "@/components/customs/settings/role/UpdateRoleDialog.vue";
import { hasPermission } from "@/utils/hasPermission";
import { formTranslater } from "@/utils/formLang";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
const listView = useListView();


const headers = computed(() => [
  {
    title: t.t('common.name', 'Name'),
    key: "name",
    sortable: false,
  },
  {
    title: t.t('common.created_at', 'Created At'),
    key: "created_at",
    sortable: true,
  },
  {
    title: t.t('common.status', 'Status'),
    key: "status",
    sortable: false,
  },
  {
    title: t.t('common.actions', 'Actions'),
    key: "action",
    sortable: false,
  },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const loading = ref(false);
const pending = ref(false);
const roles = ref([]);
const roleData = ref([]);

const updateId = ref(null);

//:::::::::::::::::::::::: DIALOG
const dialogRef = ref();
const dialogCreate = ref(false);
const dialogUpdate = ref(false);
const dialogReset = ref(false);

//:::::::::::::::::::::::: TABLE & PAGINATION
const perPage = ref(10);
const page = ref(1);
const total = ref(0);
const sortBy = ref([]);

//:::::::::::::::::::::::: FILTER
const searchQuery = ref("");
const selectedStatus = ref(null);

// Toolbar: clear every filter at once.
const hasFilters = computed(() => !!searchQuery.value || selectedStatus.value !== null);
const clearFilters = () => {
  searchQuery.value = "";
  selectedStatus.value = null;
};

// Status options
const statusOptions = computed(() => [
  { title: t.t('common.active', 'Active'), value: "1" },
  { title: t.t('common.inactive', 'Inactive'), value: "0" },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS

const setup = async () => {
  loading.value = true;
  try {
    const res = await axiosInstance.get("/setting/setup?select=role");
    roles.value = res.data.data.roles;
  } catch (error) {
    console.error("Error fetching roles:", error);
  } finally {
    loading.value = false;
  }
};

const getData = async () => {
  loading.value = true;
  try {
    // Build query parameters
    const params = new URLSearchParams();

    // Pagination
    params.append("per_page", perPage.value);
    params.append("page", page.value);

    // Search
    if (searchQuery.value) {
      params.append("keyword", searchQuery.value);
    }

    // Filters

    if (selectedStatus.value !== null) {
      params.append("is_active", selectedStatus.value);
    }

    // Sorting
    if (sortBy.value.length > 0) {
      const sortItem = sortBy.value[0];
      params.append("sort_direction", sortItem.order);
    }

    const res = await axiosInstance.get(`/setting/role?${params.toString()}`);
    roleData.value = res.data.data;
    total.value = res.data.meta.total;
  } catch (error) {
    console.error("Error fetching roleData:", error);
  } finally {
    loading.value = false;
  }
};

const toggleStatus = async (id) => {
  pending.value = true;
  try {
    await axiosInstance.put(`/setting/role/${id}/toggle-status`);
    // Refresh current page data
    await getData();
  } catch (error) {
    alert(t.t('pages.settings_role.error_updating_status', 'Error updating status'));
    console.error("Error toggling status:", error);
  } finally {
    pending.value = false;
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ACTION HANDLERS

const editRole = (role) => {
  updateId.value = role.id;
  dialogUpdate.value = true;
};

const deleteRole = async (role) => {
  const confirm = await dialogRef.value.show({
    title: t.t('pages.settings_role.confirm_delete_title', 'Confirm Delete'),
    message: t.t('pages.settings_role.confirm_delete_message', 'Are you sure to delete?'),
    type: "danger",
  });

  if (confirm) {
    try {
      pending.value = true;
      await axiosInstance.delete(`/setting/role/${role.id}`);
      getData();
    } catch (error) {
      console.error("Error creating role:", error);
    } finally {
      pending.value = false;
    }
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: EVENT HANDLERS

const handleSortChange = (newSortBy) => {
  sortBy.value = newSortBy;
  page.value = 1;
  getData();
};

const handlePageChange = (newPage) => {
  page.value = newPage;
  getData();
};

const handlePerPageChange = (newPerPage) => {
  perPage.value = newPerPage;
  page.value = 1; // Reset to first page when items per page changes
  getData();
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: DEBOUNCED FUNCTIONS

const debounce = (func, delay) => {
  let timeoutId;
  return (...args) => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => func.apply(null, args), delay);
  };
};

const debouncedSearch = debounce(() => {
  page.value = 1; // Reset to first page when searching
  getData();
}, 500);

const debouncedFilter = debounce(() => {
  page.value = 1; // Reset to first page when filtering
  getData();
}, 300);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: WATCHERS

watch(searchQuery, () => {
  debouncedSearch();
});

watch([selectedStatus], () => {
  debouncedFilter();
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: INITIAL
onMounted(async () => {
  try {
    await Promise.all([setup(), getData()]);
  } catch (error) {
    console.error("Error during initialization:", error);
  }
});
</script>
