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
              :label="t.t('pages.users.search_user', 'Search User')"
              prepend-inner-icon="mdi-magnify"
              clearable
            />
          </VCol>
          <!-- 👉 Branch + zones (zones: the user's staff record) -->
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />

          <!-- 👉 Select Role -->
          <VCol cols="12" sm="6" md="2">
            <VSelect
              v-model="selectedRole"
              :items="roles"
              item-title="name"
              item-value="id"
              clearable
              clear-icon="mdi-close"
              variant="outlined"
              :label="t.t('pages.users.select_role', 'Select Role')"
            />
          </VCol>

          <!-- 👉 Select Status -->
          <VCol cols="12" sm="6" md="2">
            <VSelect
              v-model="selectedStatus"
              :items="statusOptions"
              item-title="title"
              item-value="value"
              clearable
              clear-icon="mdi-close"
              variant="outlined"
              :label="t.t('pages.users.select_status', 'Select Status')"
            />
          </VCol>

          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn
                v-tooltip="t.t('common.refresh', 'Refresh')"
                icon
                rounded="sm"
                variant="tonal"
                color="primary"
                :loading="loading"
                :aria-label="t.t('common.refresh', 'Refresh')"
                @click="getUsers"
              >
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <VBtn
                v-if="hasPermission('view-users')"
                v-tooltip="t.t('pages.users.export_excel', 'Export')"
                icon
                rounded="sm"
                variant="tonal"
                color="success"
                :loading="exporting"
                :aria-label="t.t('pages.users.export_excel', 'Export')"
                @click="exportUsers"
              >
                <VIcon icon="mdi-file-excel-outline" />
              </VBtn>

              <!-- 👉 Show / hide columns -->
              <VMenu :close-on-content-click="false" location="bottom end">
                <template #activator="{ props: menuProps }">
                  <VBtn
                    v-bind="menuProps"
                    v-tooltip="t.t('pages.users.manage_columns', 'Columns')"
                    icon
                    rounded="sm"
                    variant="tonal"
                    color="secondary"
                    :aria-label="t.t('pages.users.manage_columns', 'Columns')"
                  >
                    <VIcon icon="mdi-view-column-outline" />
                  </VBtn>
                </template>

                <VCard min-width="240" class="border rounded-sm elevation-4">
                  <VCardItem class="py-2.5 px-3 border-b">
                    <VCardTitle class="text-subtitle-2 font-weight-bold">
                      {{ t.t('pages.users.manage_columns_title', 'Manage Columns') }}
                    </VCardTitle>
                    <template #append>
                      <VBtn size="x-small" variant="text" color="primary" @click="resetColumns">
                        {{ t.t('common.reset', 'Reset') }}
                      </VBtn>
                    </template>
                  </VCardItem>
                  <div class="py-1 px-1" style="max-height: 320px; overflow-y: auto">
                    <VCheckbox
                      v-for="col in toggleableColumns"
                      :key="col.key"
                      :model-value="!hiddenColumns.includes(col.key)"
                      :label="col.title"
                      hide-details
                      density="compact"
                      class="px-2"
                      @update:model-value="toggleColumn(col.key)"
                    />
                  </div>
                </VCard>
              </VMenu>
              <ListViewToggle v-model="listView" />
              <VBtn
                v-if="hasPermission('create-users')"
                v-tooltip="t.t('pages.users.add_new_user', 'Add New User')"
                icon
                rounded="sm"
                :aria-label="t.t('pages.users.add_new_user', 'Add New User')"
                @click="dialogCreate = true"
              >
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
        :headers="visibleHeaders"
        :items="users"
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
            <VAvatar size="32" color="primary" variant="tonal">
              <VImg v-if="userPhoto(item)" :src="userPhoto(item)" cover />
              <span v-else class="text-sm font-weight-medium">{{ userInitials(item) }}</span>
            </VAvatar>
            <div class="d-flex flex-column ms-3">
              <div class="d-flex align-center gap-1">
                <span
                  class="d-block font-weight-medium text-high-emphasis text-truncate"
                >
                  {{ item.name }}
                </span>
                <VIcon
                  v-if="item.is_reporter"
                  icon="mdi-newspaper-variant-outline"
                  size="16"
                  color="primary"
                  v-tooltip="t.t('pages.users.reporter', 'Reporter')"
                />
              </div>
            </div>
          </div>
        </template>

        <template #item.branch="{ item }">
          <span v-if="item.branch" class="text-no-wrap">{{ item.branch.name_kh }}<VChip v-if="(item.branches?.length ?? 0) > 1" v-tooltip="item.branches.filter((b) => b.id !== item.branch?.id).map((b) => b.name_kh).join(', ')" size="x-small" class="ms-1">+{{ item.branches.length - 1 }}</VChip></span>
          <span v-else class="text-medium-emphasis">{{ t.t('common.all_branches', 'All branches') }}</span>
        </template>
        <template #item.email="{ item }">
          <span class="text-no-wrap">{{ item.email }}</span>
        </template>
        <template #item.phone_number="{ item }">
          <span class="text-no-wrap">{{ item.phone_number ?? '-' }}</span>
        </template>
        <template #item.roles="{ item }">
          <span class="text-no-wrap">{{ (item.roles || []).map((r) => r.name).join(', ') || '-' }}</span>
        </template>

        <template #item.created_at="{ item }">
          <span class="text-no-wrap">{{ formatDateBySelectedFormat(item.created_at) }}</span>
        </template>

        <template #item.status="{ item }">
          <v-chip v-if="item.is_active" size="small" color="success">
            {{ t.t('common.active', 'Active') }}
          </v-chip>
          <v-chip v-else size="small" color="error">{{ t.t('common.inactive', 'Inactive') }}</v-chip>
        </template>

        <template #item.enable_2fa="{ item }">
          <v-chip v-if="item.enable_2fa" size="small" color="success">
            {{ t.t('common.active', 'Active') }}
          </v-chip>
          <v-chip v-else size="small" color="error">{{ t.t('common.inactive', 'Inactive') }}</v-chip>
        </template>

        <!-- Actions -->
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-2">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VSwitch
              v-if="hasPermission('ban-users')"
              v-model="item.is_active"
              :loading="pending"
              @change="toggleStatus(item?.id)"
              color="success"
              hide-details
            />
            <RowMenu v-if="hasPermission('edit-users') || hasPermission('update-permission-users') || hasPermission('reset-password-users') || (!item.enable_2fa && hasPermission('enable-2fa-users')) || hasPermission('disable-2fa-users') || hasPermission('logout-users') || hasPermission('delete-users')">
              <VListItem
                link
                @click="editUser(item)"
                v-if="hasPermission('edit-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-pencil-outline" />
                </template>
                <VListItemTitle>{{ t.t('pages.users.edit_user', 'Edit User') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="editPermission(item)"
                v-if="hasPermission('update-permission-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-account-cog-outline" />
                </template>
                <VListItemTitle>{{ t.t('pages.users.edit_permission', 'Edit Permission') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="resetPassword(item)"
                v-if="hasPermission('reset-password-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-lock-reset" />
                </template>
                <VListItemTitle>{{ t.t('pages.users.reset_password', 'Reset Password') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="enable2fa(item)"
                v-if="!item.enable_2fa && hasPermission('enable-2fa-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-shield-lock-outline" />
                </template>
                <VListItemTitle>{{ t.t('pages.users.enable_2fa', 'Enable 2FA') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="disable2fa(item)"
                v-else
                v-if="hasPermission('disable-2fa-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-shield-remove-outline" />
                </template>
                <VListItemTitle>{{ t.t('pages.users.disable_2fa', 'Disable 2FA') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="logoutUser(item)"
                class="text-warning"
                v-if="hasPermission('logout-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-logout" />
                </template>
                <VListItemTitle>{{ t.t('pages.users.logout', 'Logout') }}</VListItemTitle>
              </VListItem>
              <VListItem
                link
                @click="deleteUser(item)"
                class="text-error"
                v-if="hasPermission('delete-users')"
              >
                <template #prepend>
                  <VIcon icon="mdi-trash-can-outline" />
                </template>
                <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
              </VListItem>
            </RowMenu>
          </div>
        </template>
        <!-- 👉 Card view: one compact card per user -->
        <template #card="{ item }">
          <VCard variant="outlined" class="us-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="primary" variant="tonal">
                  <VImg v-if="userPhoto(item)" :src="userPhoto(item)" cover />
                  <span v-else class="text-h6 font-weight-medium">{{ userInitials(item) }}</span>
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ item.name }}</span>
                    <VIcon v-if="item.is_reporter" v-tooltip="t.t('pages.users.reporter', 'Reporter')" icon="mdi-newspaper-variant-outline" size="16" color="primary" />
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="item.is_active ? 'success' : 'error'" variant="tonal" size="small">
                      {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
                    </VChip>
                    <VChip :color="item.enable_2fa ? 'success' : 'secondary'" variant="outlined" size="small" prepend-icon="mdi-shield-lock-outline">2FA</VChip>
                  </div>
                  <div class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mt-1 text-truncate">
                    <VIcon icon="mdi-office-building-outline" size="16" />{{ item.branch ? item.branch.name_kh : t.t('common.all_branches', 'All branches') }}
                  </div>
                </div>
              </div>

              <div class="us-card-box mt-3">
                <div class="us-card-row">
                  <span><VIcon icon="mdi-account-key-outline" size="16" /> {{ t.t('detail.username', 'Username') }}</span>
                  <span class="font-weight-medium text-truncate">{{ item.email }}</span>
                </div>
                <div class="us-card-row">
                  <span><VIcon icon="mdi-phone-outline" size="16" /> {{ t.t('detail.phone', 'Phone') }}</span>
                  <span>{{ item.phone_number ?? '-' }}</span>
                </div>
                <div class="us-card-row">
                  <span><VIcon icon="mdi-shield-account-outline" size="16" /> {{ t.t('pages.users.roles', 'Roles') }}</span>
                  <span class="d-flex align-center gap-1 justify-end us-card-roles">
                    <template v-if="item.roles?.length">
                      <VChip v-for="r in item.roles" :key="r.id" size="x-small" variant="tonal" color="primary">{{ r.name }}</VChip>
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
                v-if="hasPermission('ban-users')"
                v-model="item.is_active"
                :loading="pending"
                color="success"
                density="compact"
                hide-details
                class="flex-grow-0 me-1"
                @change="toggleStatus(item?.id)"
              />
              <VBtn v-if="hasPermission('edit-users')" v-tooltip="t.t('pages.users.edit_user', 'Edit User')" icon variant="tonal" color="warning" rounded="lg" size="small" @click="editUser(item)">
                <VIcon icon="mdi-pencil-outline" />
              </VBtn>
              <VBtn
                v-if="hasPermission('update-permission-users') || hasPermission('reset-password-users') || hasPermission('enable-2fa-users') || hasPermission('disable-2fa-users') || hasPermission('logout-users') || hasPermission('delete-users')"
                icon
                variant="tonal"
                color="secondary"
                rounded="lg"
                size="small"
              >
                <VIcon icon="mdi-dots-vertical" />
                <VMenu activator="parent">
                  <VList>
                    <VListItem v-if="hasPermission('update-permission-users')" link prepend-icon="mdi-account-cog-outline" @click="editPermission(item)">
                      <VListItemTitle>{{ t.t('pages.users.edit_permission', 'Edit Permission') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('reset-password-users')" link prepend-icon="mdi-lock-reset" @click="resetPassword(item)">
                      <VListItemTitle>{{ t.t('pages.users.reset_password', 'Reset Password') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="!item.enable_2fa && hasPermission('enable-2fa-users')" link prepend-icon="mdi-shield-lock-outline" @click="enable2fa(item)">
                      <VListItemTitle>{{ t.t('pages.users.enable_2fa', 'Enable 2FA') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="item.enable_2fa && hasPermission('disable-2fa-users')" link prepend-icon="mdi-shield-remove-outline" @click="disable2fa(item)">
                      <VListItemTitle>{{ t.t('pages.users.disable_2fa', 'Disable 2FA') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('logout-users')" link class="text-warning" prepend-icon="mdi-logout" @click="logoutUser(item)">
                      <VListItemTitle>{{ t.t('pages.users.logout', 'Logout') }}</VListItemTitle>
                    </VListItem>
                    <VListItem v-if="hasPermission('delete-users')" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="deleteUser(item)">
                      <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </v-card>
    <VDialog v-model="dialogEnable" width="500">
      <DialogCloseBtn @click="closeQr" />
      <VCard :title="t.t('pages.users.qr_code', 'QR CODE')">
        <VCardText>
          <div
            style="
              display: flex;
              justify-content: center;
              align-items: center;
              padding: 16px;
            "
          >
            <QRCodeVue :value="qrCode2fa" :size="200" />
          </div>
        </VCardText>
      </VCard>
    </VDialog>

    <DetailDrawer v-model="dialogView" :item="viewItem" :build="userDetail" />
    <CreateUserDialog v-model="dialogCreate" :refetch-user-list="getUsers" />
    <UpdateUserDialog
      :user-id="updateUserId"
      v-model="dialogUpdate"
      :refetch-user-list="getUsers"
    />
    <UpdateUserPermissionDialog
      :user-id="updateUserId"
      v-model="dialogUpdatePermission"
      :refetch-user-list="getUsers"
    />
    <ResetPasswordDialog
      :user-id="updateUserId"
      v-model="dialogReset"
      :refetch-user-list="getUsers"
    />
  </div>
</template>

<script setup>
import { userInitials, userPhoto } from "@/utils/fileHref";
import { useListView } from "@/composables/useListView";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { computed, onMounted, ref, watch } from "vue";

import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import CreateUserDialog from "@/components/customs/user/CreateUserDialog.vue";
import ResetPasswordDialog from "@/components/customs/user/ResetPasswordDialog.vue";
import UpdateUserDialog from "@/components/customs/user/UpdateUserDialog.vue";
import UpdateUserPermissionDialog from "@/components/customs/user/UpdateUserPermissionDialog.vue";
import { hasPermission } from "@/utils/hasPermission";
import QRCodeVue from "qrcode.vue";
import { useTranslateStore } from "@/stores/translate";
import { userDetail } from "@/utils/detailViews";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
const hasFilters = computed(() => branchId.value || zoneIds.value.length || [searchQuery.value, selectedRole.value, selectedStatus.value].some((v) => v !== null && v !== undefined && v !== ""));
const clearFilters = () => {
  searchQuery.value = "";
  selectedRole.value = null;
  selectedStatus.value = null;
  branchId.value = null;
  zoneIds.value = [];
};


const headers = computed(() => [
  {
    title: t.t('common.name', 'Name'),
    key: "name",
    sortable: false,
  },
  {
    title: t.t('pages.users.column_title', 'Title'),
    key: "title",
    sortable: false,
  },
  {
    title: t.t('pages.users.roles', 'Roles'),
    key: "roles",
    sortable: false,
  },
  {
    title: t.t('pages.users.username', 'Username'),
    key: "email",
    sortable: false,
  },
  {
    title: t.t('pages.users.phone', 'Phone'),
    key: "phone_number",
    sortable: false,
  },
  {
    title: t.t('common.branch', 'Branch'),
    key: "branch",
    sortable: false,
  },
  {
    title: t.t('common.created_at', 'Created At'),
    key: "created_at",
    sortable: false,
  },
  {
    title: t.t('pages.users.two_fa', '2FA'),
    key: "enable_2fa",
    sortable: false,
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
    width: 200,
    minWidth: 200,
  },
]);

//:::::::::::::::::::::::: COLUMN VISIBILITY (remembered per browser)
// Name and Actions are always shown; every other column can be hidden.
const ALWAYS_VISIBLE = ["name", "action"];
const COLUMNS_STORAGE_KEY = "users:hidden-columns";

const loadHiddenColumns = () => {
  try {
    const saved = JSON.parse(localStorage.getItem(COLUMNS_STORAGE_KEY) || "[]");
    return Array.isArray(saved) ? saved : [];
  } catch {
    return [];
  }
};

const hiddenColumns = ref(loadHiddenColumns());

watch(hiddenColumns, (value) => {
  try {
    localStorage.setItem(COLUMNS_STORAGE_KEY, JSON.stringify(value));
  } catch {
    /* storage unavailable — ignore */
  }
}, { deep: true });

const toggleableColumns = computed(() =>
  headers.value.filter((h) => !ALWAYS_VISIBLE.includes(h.key)),
);

const visibleHeaders = computed(() =>
  headers.value.filter((h) => !hiddenColumns.value.includes(h.key)),
);

const toggleColumn = (key) => {
  hiddenColumns.value = hiddenColumns.value.includes(key)
    ? hiddenColumns.value.filter((k) => k !== key)
    : [...hiddenColumns.value, key];
};

const resetColumns = () => {
  hiddenColumns.value = [];
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const loading = ref(false);
const exporting = ref(false);
const pending = ref(false);
const roles = ref([]);
const users = ref([]);
const dialogEnable = ref(false);
const qrCode2fa = ref(null);

const updateUserId = ref(null);

//:::::::::::::::::::::::: DIALOG
const dialogRef = ref();
const dialogCreate = ref(false);
const dialogUpdate = ref(false);
const dialogUpdatePermission = ref(false);
const dialogReset = ref(false);

//:::::::::::::::::::::::: TABLE & PAGINATION
const perPage = ref(10);
const page = ref(1);
const total = ref(0);
const sortBy = ref([]);

//:::::::::::::::::::::::: FILTER
const searchQuery = ref("");
const selectedRole = ref(null);
const selectedStatus = ref(null);
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);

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

// Filter params shared by the list and the export, so "Export Excel"
// always reflects whatever is currently searched/filtered on screen.
const buildFilterParams = () => {
  const params = new URLSearchParams();

  if (searchQuery.value) {
    params.append("keyword", searchQuery.value);
  }

  if (selectedRole.value) {
    params.append("role_id", selectedRole.value);
  }

  if (selectedStatus.value !== null) {
    params.append("is_active", selectedStatus.value);
  }

  if (branchId.value) params.append("branch_id", branchId.value);
  zoneIds.value.forEach((id) => params.append("zone_ids[]", id));

  return params;
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

const getUsers = async () => {
  loading.value = true;
  try {
    // Build query parameters
    const params = buildFilterParams();

    // Pagination
    params.append("per_page", perPage.value);
    params.append("page", page.value);

    // Sorting
    if (sortBy.value.length > 0) {
      const sortItem = sortBy.value[0];
      params.append("sort_direction", sortItem.order);
    }

    const res = await axiosInstance.get(`/user?${params.toString()}`);
    users.value = res.data.data;
    total.value = res.data.meta.total;
  } catch (error) {
    console.error("Error fetching users:", error);
  } finally {
    loading.value = false;
  }
};

const exportUsers = async () => {
  exporting.value = true;
  try {
    const params = buildFilterParams();
    const res = await axiosInstance.get(`/user/export/excel?${params.toString()}`);

    const bin = atob(res.data.data);
    const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
    const url = URL.createObjectURL(
      new Blob([bytes], {
        type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
      }),
    );
    const a = document.createElement("a");
    a.href = url;
    a.download = res.data.filename || "users-export.xlsx";
    a.click();
    URL.revokeObjectURL(url);
  } catch (error) {
    console.error("Error exporting users:", error);
  } finally {
    exporting.value = false;
  }
};

const toggleStatus = async (id) => {
  pending.value = true;
  try {
    await axiosInstance.put(`/user/${id}/toggle-status`);
    // Refresh current page data
    await getUsers();
  } catch (error) {
    alert(t.t('pages.users.error_updating_status', 'Error updating status'));
    console.error("Error toggling status:", error);
  } finally {
    pending.value = false;
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ACTION HANDLERS

const toggleReporter = async (user) => {
  const confirm = await dialogRef.value.show({
    title: t.t('common.confirm', 'Confirm'),
    message: t.t('dialogs.confirm.are_you_sure', 'Are you sure?'),
    type: "primary",
  });

  if (confirm) {
    try {
      pending.value = true;
      await axiosInstance.put(`/user/${user.id}/toggle-reporter`);
      getUsers()
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};

const editUser = (user) => {
  updateUserId.value = user.id;
  dialogUpdate.value = true;
};

const editPermission = (user) => {
  updateUserId.value = user.id;
  dialogUpdatePermission.value = true;
};

const resetPassword = (user) => {
  updateUserId.value = user.id;
  dialogReset.value = true;
};

const enable2fa = async (user) => {
  const confirm = await dialogRef.value.show({
    title: t.t('common.confirm', 'Confirm'),
    message: t.t('dialogs.confirm.are_you_sure', 'Are you sure?'),
    type: "primary",
  });

  if (confirm) {
    try {
      pending.value = true;
      const res = await axiosInstance.put(`/user/${user.id}/enable-2fa`);
      qrCode2fa.value = res.data.otpauth_url;
      dialogEnable.value = true;
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};

const disable2fa = async (user) => {
  const confirm = await dialogRef.value.show({
    title: t.t('common.confirm', 'Confirm'),
    message: t.t('dialogs.confirm.are_you_sure', 'Are you sure?'),
    type: "primary",
  });

  if (confirm) {
    try {
      pending.value = true;
      await axiosInstance.put(`/user/${user.id}/disable-2fa`);
      getUsers();
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};

const closeQr = () => {
  dialogEnable.value = false;
  getUsers();
};

const deleteUser = async (user) => {
  const confirm = await dialogRef.value.show({
    title: t.t('pages.users.confirm_back_title', 'Confirm Back'),
    message: t.t('pages.users.confirm_back_message', 'Your data will be lost after back?'),
    type: "danger",
  });

  if (confirm) {
    try {
      pending.value = true;
      await axiosInstance.delete(`/user/${user.id}`);
      getUsers();
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};

const logoutUser = async (user) => {
  const confirm = await dialogRef.value.show({
    title: t.t('pages.users.confirm_logout_title', 'Confirm Logout'),
    message: t.t('pages.users.confirm_logout_message', 'Are you sure to logout this User?'),
    type: "primary",
  });

  if (confirm) {
    try {
      pending.value = true;
      await axiosInstance.delete(`/user/${user.id}/logout`);
      getUsers();
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: EVENT HANDLERS

const handleSortChange = (newSortBy) => {
  sortBy.value = newSortBy;
  page.value = 1;
  getUsers();
};

const handlePageChange = (newPage) => {
  page.value = newPage;
  getUsers();
};

const handlePerPageChange = (newPerPage) => {
  perPage.value = newPerPage;
  page.value = 1; // Reset to first page when items per page changes
  getUsers();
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
  getUsers();
}, 500);

const debouncedFilter = debounce(() => {
  page.value = 1; // Reset to first page when filtering
  getUsers();
}, 300);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: WATCHERS

watch(searchQuery, () => {
  debouncedSearch();
});

watch([selectedRole, selectedStatus, branchId, zoneIds], () => {
  debouncedFilter();
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: INITIAL
onMounted(async () => {
  try {
    await Promise.all([
      setup(),
      getUsers(),
      axiosInstance.get("/zone/options").then((res) => (zones.value = res.data.data)),
    ]);
  } catch (error) {
    console.error("Error during initialization:", error);
  }
});
</script>

<style scoped>
.us-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.us-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 30px;
  white-space: nowrap;
}
.us-card-row > span:first-child {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
.us-card-roles {
  overflow: hidden;
  min-inline-size: 0;
}
</style>
