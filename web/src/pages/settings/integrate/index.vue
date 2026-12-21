<template>
  <ConfirmDialog ref="dialogRef" />
  <VCard>
    <!-- ───────────────────────── HEADER ───────────────────────── -->
    <VCardText>
      <VRow dense class="list-toolbar">
        <VCol cols="12" sm="6" md="3">
          <VTextField
            v-model="searchQuery"
            :label="t.t('common.search', 'Search')"
            prepend-inner-icon="mdi-magnify"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
          />
        </VCol>
        <VCol cols="12" sm="6" md="2">
          <VAutocomplete
            v-model="selectedIsActive"
            :items="[
              { id: '1', name: t.t('common.active', 'Active') },
              { id: '0', name: t.t('common.inactive', 'Inactive') },
            ]"
            item-title="name"
            item-value="id"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
            :label="t.t('common.status', 'Status')"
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
            <VBtn v-tooltip="t.t('pages.settings_integrate.new_integration', 'New Integration')" icon rounded="sm" @click="openCreateDialog">
              <VIcon icon="mdi-plus" />
            </VBtn>
          </div>
        </VCol>
      </VRow>
    </VCardText>

    <VDivider />

    <!-- ───────────────────────── TABLE ───────────────────────── -->
    <ListTable
      :grid="listView === 'grid'"
      v-model:items-per-page="perPage"
      v-model:page="page"
      v-model:sort-by="sortBy"
      :items-length="total"
      :headers="headers"
      :items="data"
      :loading="loading"
      fixed-header
      show-current-page
      :items-per-page-options="[10, 20, 50]"
      @update:sort-by="handleSortChange"
      @update:page="handlePageChange"
      @update:items-per-page="handlePerPageChange"
      :items-per-page-text="
        t.t('pages.settings_integrate.item_per_page', 'Item Per Page')
      "
    >
      <!-- Name -->
      <template #item.name="{ item }">
        <div class="d-flex flex-column">
          <span class="text-sm font-semibold">{{ item.name }}</span>
        </div>
      </template>

      <!-- Permissions -->
      <template #item.permissions="{ item }">
        <div class="d-flex flex-wrap gap-1" style="max-width: 280px">
          <VChip
            v-for="perm in (item.permissions ?? []).slice(0, 3)"
            :key="perm"
            size="x-small"
            color="primary"
            variant="tonal"
          >
            {{ perm }}
          </VChip>
          <VChip
            v-if="(item.permissions ?? []).length > 3"
            size="x-small"
            color="secondary"
            variant="tonal"
          >
            +{{ item.permissions.length - 3 }} {{ t.t('pages.settings_integrate.more', 'more') }}
          </VChip>
          <span
            v-if="!(item.permissions ?? []).length"
            class="text-medium-emphasis text-xs"
            >—</span
          >
        </div>
      </template>

      <!-- Rate Limit -->
      <template #item.rate_limit="{ item }">
        <span class="text-sm  "
          >{{ item.rate_limit?.toLocaleString() }}/hr</span
        >
      </template>

      <!-- Is Active -->
      <template #item.is_active="{ item }">
        <VChip
          size="small"
          :color="item.is_active ? 'success' : 'secondary'"
          variant="tonal"
        >
          <VIcon
            start
            :icon="
              item.is_active ? 'mdi-check-circle-outline' : 'mdi-minus-circle-outline'
            "
            size="12"
          />
          {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
        </VChip>
      </template>

      <!-- Expires At -->
      <template #item.expires_at="{ item }">
        <span class="text-medium-emphasis">
          {{
            item.expires_at ? formatDateBySelectedFormat(item.expires_at) : "—"
          }}
        </span>
      </template>

      <!-- Last Used At -->
      <template #item.last_used_at="{ item }">
        <span class="text-medium-emphasis">
          {{
            item.last_used_at
              ? formatDateBySelectedFormat(item.last_used_at)
              : "Never"
          }}
        </span>
      </template>

      <!-- Created By -->
      <template #item.created_by="{ item }">
        <span class="text-sm">{{ item.created_by?.name ?? "—" }}</span>
      </template>

      <!-- Actions -->
      <template #item.actions="{ item }">
        <div class="d-flex gap-1">
          <VBtn
            size="small"
            variant="tonal"
            color="info"
            @click="handleDetail(item)"
          >
            <VIcon start icon="mdi-eye-outline" size="14" />
            View
          </VBtn>
          <VBtn
            size="small"
            variant="tonal"
            color="warning"
            @click="handleEdit(item)"
          >
            <VIcon start icon="mdi-pencil-outline" size="14" />
            Edit
          </VBtn>
          <VBtn
            size="small"
            variant="tonal"
            color="error"
            @click="handleDelete(item)"
          >
            <VIcon start icon="mdi-trash-can-outline" size="14" />
            Delete
          </VBtn>
        </div>
      </template>
    </ListTable>
  </VCard>

  <!-- ───────────────────────── CREATE DIALOG ───────────────────────── -->
  <VDialog v-model="dialogCreate" max-width="1200" persistent scrollable>
    <VCard :loading="loadingModules">
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span class="text-base font-semibold">New Integration</span>
        <VBtn
          icon="mdi-close"
          variant="text"
          size="small"
          :disabled="pending"
          @click="closeCreateDialog"
        />
      </VCardTitle>

      <VDivider />

      <VCardText>
        <VRow dense>
          <!-- ── Basic Info ── -->
          <VCol cols="12">
            <VTextField
              v-model="form.name"
              label="Name *"
              placeholder="e.g. Payment Service"
              :error-messages="formErrors.name"
              clearable
              clear-icon="mdi-close"
            />
          </VCol>

          <VCol cols="12">
            <VCombobox
              v-model="form.allowed_ips"
              label="Allowed IPs"
              multiple
              chips
              closable-chips
              clearable
              clear-icon="mdi-close"
              :error-messages="formErrors.allowed_ips"
              hint="Type and press Enter to add IPs (leave empty to allow all)"
              persistent-hint
            />
          </VCol>

          <VCol cols="6">
            <VTextField
              v-model.number="form.rate_limit"
              label="Rate Limit (per hour)"
              type="number"
              placeholder="1000"
              :error-messages="formErrors.rate_limit"
              prepend-inner-icon="mdi-gauge"
            />
          </VCol>

          <VCol cols="6">
            <AppDateTimePicker
              v-model="form.expires_at"
              placeholder="Expires At (optional)"
              :config="{ dateFormat: 'Y-m-d' }"
              clearable
            />
          </VCol>

          <VCol cols="12">
            <VSwitch
              v-model="form.is_active"
              label="Active"
              color="success"
              hide-details
            />
          </VCol>

          <!-- ── Permissions ── -->
          <VCol cols="12" class="mt-2">
            <h6 class="text-h6 mb-3">Permissions</h6>

            <!-- Search & Filter Bar -->
            <VRow dense class="mb-3">
              <VCol cols="12" md="6">
                <VTextField
                  v-model="form.searchPermission"
                  label="Search permission..."
                  prepend-inner-icon="mdi-magnify"
                  clearable
                  clear-icon="mdi-close"
                  hide-details
                />
              </VCol>
              <VCol cols="12" md="6">
                <VAutocomplete
                  v-model="form.selectedModuleFilter"
                  :items="moduleFilterOptions"
                  item-title="name"
                  item-value="id"
                  label="Filter by module..."
                  prepend-inner-icon="mdi-filter-outline"
                  clearable
                  clear-icon="mdi-close"
                  hide-details
                  multiple
                  chips
                  closable-chips
                />
              </VCol>
            </VRow>

            <!-- No results -->
            <div
              v-if="filteredModulesCreate.length === 0"
              class="text-center text-medium-emphasis py-6"
            >
              <VIcon size="32" class="mb-2">mdi-emoticon-neutral-outline</VIcon>
              <div class="text-sm">
                No modules or permissions match your search.
              </div>
            </div>

            <!-- Module list -->
            <div
              v-for="module in filteredModulesCreate"
              :key="module.id"
              class="mb-4"
            >
              <h6
                class="text-subtitle-1 mb-2 d-flex align-center border rounded-md"
              >
                <VCheckbox
                  :label="module.name"
                  :model-value="
                    isModuleFullySelected(module, form.selectedPermissions)
                  "
                  :indeterminate="
                    isModuleIndeterminate(module, form.selectedPermissions)
                  "
                  @change="
                    toggleModulePermissions(module, form.selectedPermissions)
                  "
                  hide-details
                  class="me-2"
                  color="success"
                />
              </h6>
              <VRow>
                <VCol
                  v-for="permission in module.filteredPermissions"
                  :key="permission.id"
                  cols="4"
                >
                  <VCheckbox
                    :label="permission.name"
                    :value="permission.name"
                    v-model="form.selectedPermissions"
                    hide-details
                  />
                </VCol>
              </VRow>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <VCardActions class="pa-4 justify-end gap-2">
        <VBtn
          variant="tonal"
          color="secondary"
          :disabled="pending"
          @click="closeCreateDialog"
          >Cancel</VBtn
        >
        <VBtn color="primary" :loading="pending" @click="handleCreate">
          <VIcon start icon="mdi-plus" size="14" />
          Create
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>

  <!-- ───────────────────────── EDIT DIALOG ───────────────────────── -->
  <VDialog v-model="dialogEdit" max-width="1200" persistent scrollable>
    <VCard :loading="loadingModules">
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span class="text-base font-semibold">Edit Integration</span>
        <VBtn
          icon="mdi-close"
          variant="text"
          size="small"
          :disabled="pending"
          @click="closeEditDialog"
        />
      </VCardTitle>

      <VDivider />

      <VCardText>
        <VRow dense>
          <!-- ── Basic Info ── -->
          <VCol cols="6">
            <VTextField
              v-model="editForm.name"
              label="Name *"
              :error-messages="editFormErrors.name"
              clearable
              clear-icon="mdi-close"
            />
          </VCol>

          <VCol cols="6">
            <VCombobox
              v-model="editForm.allowed_ips"
              label="Allowed IPs"
              multiple
              chips
              closable-chips
              clearable
              clear-icon="mdi-close"
              :error-messages="editFormErrors.allowed_ips"
              hint="Leave empty to allow all IPs"
              persistent-hint
            />
          </VCol>

          <VCol cols="6">
            <VTextField
              v-model.number="editForm.rate_limit"
              label="Rate Limit (per hour)"
              type="number"
              :error-messages="editFormErrors.rate_limit"
              prepend-inner-icon="mdi-gauge"
            />
          </VCol>

          <VCol cols="6">
            <AppDateTimePicker
              v-model="editForm.expires_at"
              placeholder="Expires At (optional)"
              :config="{ dateFormat: 'Y-m-d' }"
              clearable
            />
          </VCol>

          <VCol cols="12">
            <VSwitch
              v-model="editForm.is_active"
              label="Active"
              color="success"
              hide-details
            />
          </VCol>

          <!-- ── Permissions ── -->
          <VCol cols="12" class="mt-2">
            <h6 class="text-h6 mb-3">Permissions</h6>

            <!-- Search & Filter Bar -->
            <VRow dense class="mb-3">
              <VCol cols="12" md="6">
                <VTextField
                  v-model="editForm.searchPermission"
                  label="Search permission..."
                  prepend-inner-icon="mdi-magnify"
                  clearable
                  clear-icon="mdi-close"
                  hide-details
                />
              </VCol>
              <VCol cols="12" md="6">
                <VAutocomplete
                  v-model="editForm.selectedModuleFilter"
                  :items="moduleFilterOptions"
                  item-title="name"
                  item-value="id"
                  label="Filter by module..."
                  prepend-inner-icon="mdi-filter-outline"
                  clearable
                  clear-icon="mdi-close"
                  hide-details
                  multiple
                  chips
                  closable-chips
                />
              </VCol>
            </VRow>

            <!-- No results -->
            <div
              v-if="filteredModulesEdit.length === 0"
              class="text-center text-medium-emphasis py-6"
            >
              <VIcon size="32" class="mb-2">mdi-emoticon-neutral-outline</VIcon>
              <div class="text-sm">
                No modules or permissions match your search.
              </div>
            </div>

            <!-- Module list -->
            <div
              v-for="module in filteredModulesEdit"
              :key="module.id"
              class="mb-4"
            >
              <h6
                class="text-subtitle-1 mb-2 d-flex align-center border rounded-md"
              >
                <VCheckbox
                  :label="module.name"
                  :model-value="
                    isModuleFullySelected(module, editForm.selectedPermissions)
                  "
                  :indeterminate="
                    isModuleIndeterminate(module, editForm.selectedPermissions)
                  "
                  @change="
                    toggleModulePermissions(
                      module,
                      editForm.selectedPermissions,
                    )
                  "
                  hide-details
                  class="me-2"
                  color="success"
                />
              </h6>
              <VRow>
                <VCol
                  v-for="permission in module.filteredPermissions"
                  :key="permission.id"
                  cols="4"
                >
                  <VCheckbox
                    :label="permission.name"
                    :value="permission.name"
                    v-model="editForm.selectedPermissions"
                    hide-details
                  />
                </VCol>
              </VRow>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <VCardActions class="pa-4 justify-end gap-2">
        <VBtn
          variant="tonal"
          color="secondary"
          :disabled="pending"
          @click="closeEditDialog"
          >Cancel</VBtn
        >
        <VBtn
          variant="flat"
          color="primary"
          :loading="pending"
          @click="handleUpdate"
        >
          <VIcon start icon="mdi-content-save-outline" size="14" />
          Save
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>

  <!-- ───────────────────────── DETAIL DIALOG ───────────────────────── -->
  <VDialog v-model="dialogDetail" max-width="680" scrollable>
    <VCard v-if="selectedItem">
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <div class="d-flex align-center gap-3">
          <VChip
            :color="selectedItem.is_active ? 'success' : 'secondary'"
            variant="tonal"
            size="small"
          >
            <VIcon
              start
              :icon="
                selectedItem.is_active
                  ? 'mdi-check-circle-outline'
                  : 'mdi-minus-circle-outline'
              "
              size="12"
            />
            {{ selectedItem.is_active ? "Active" : "Inactive" }}
          </VChip>
          <span class="text-base font-semibold">{{ selectedItem.name }}</span>
        </div>
        <VBtn
          icon="mdi-close"
          variant="text"
          size="small"
          @click="dialogDetail = false"
        />
      </VCardTitle>

      <VDivider />

      <!-- API Key -->
      <VCardText class="pb-0">
        <div class="meta-block mb-3">
          <div class="meta-label mb-2">API Key</div>
          <div class="d-flex align-center gap-2">
            <code class="text-sm flex-grow-1" style="word-break: break-all">{{
              selectedItem.api_key
            }}</code>
            <VBtn
              size="x-small"
              variant="tonal"
              icon="mdi-content-copy"
              @click="copyToClipboard(selectedItem.api_key)"
            />
          </div>
        </div>

        <VRow dense>
          <VCol cols="6" md="4">
            <div class="meta-block">
              <div class="meta-label">Rate Limit</div>
              <div class="text-sm   mt-1">
                {{ selectedItem.rate_limit?.toLocaleString() }}/hr
              </div>
            </div>
          </VCol>
          <VCol cols="6" md="4">
            <div class="meta-block">
              <div class="meta-label">Expires At</div>
              <div class="text-sm mt-1">
                {{
                  selectedItem.expires_at
                    ? formatDateBySelectedFormat(selectedItem.expires_at)
                    : "Never"
                }}
              </div>
            </div>
          </VCol>
          <VCol cols="6" md="4">
            <div class="meta-block">
              <div class="meta-label">Last Used</div>
              <div class="text-sm mt-1">
                {{
                  selectedItem.last_used_at
                    ? formatDateBySelectedFormat(selectedItem.last_used_at)
                    : "Never"
                }}
              </div>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider class="my-3" />

      <!-- Permissions -->
      <VCardText class="pb-0" v-if="(selectedItem.permissions ?? []).length">
        <div class="meta-label mb-2">Permissions</div>
        <div class="d-flex flex-wrap gap-1">
          <VChip
            v-for="perm in selectedItem.permissions"
            :key="perm"
            size="small"
            color="primary"
            variant="tonal"
          >
            {{ perm }}
          </VChip>
        </div>
      </VCardText>

      <!-- Allowed IPs -->
      <VCardText class="pb-0" v-if="(selectedItem.allowed_ips ?? []).length">
        <div class="meta-label mb-2">Allowed IPs</div>
        <div class="d-flex flex-wrap gap-1">
          <VChip
            v-for="ip in selectedItem.allowed_ips"
            :key="ip"
            size="small"
            color="info"
            variant="tonal"
            prepend-icon="mdi-network-outline"
          >
            {{ ip }}
          </VChip>
        </div>
      </VCardText>

      <VDivider class="my-3" />

      <!-- Meta -->
      <VCardText class="pb-0">
        <VRow dense>
          <VCol cols="6" md="4">
            <div class="meta-block">
              <div class="meta-label">Created By</div>
              <div class="text-sm mt-1">
                {{ selectedItem.created_by?.name ?? "—" }}
              </div>
            </div>
          </VCol>
          <VCol cols="6" md="4">
            <div class="meta-block">
              <div class="meta-label">Updated By</div>
              <div class="text-sm mt-1">
                {{ selectedItem.updated_by?.name ?? "—" }}
              </div>
            </div>
          </VCol>
          <VCol cols="6" md="4">
            <div class="meta-block">
              <div class="meta-label">Created At</div>
              <div class="text-sm mt-1">
                {{ formatDateBySelectedFormat(selectedItem.created_at) }}
              </div>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider class="my-3" />

      <VCardActions class="pa-4 justify-space-between">
        <VBtn
          color="warning"
          variant="tonal"
          prepend-icon="mdi-refresh"
          :loading="pending"
          @click="handleRegenerate(selectedItem)"
        >
          Regenerate Key
        </VBtn>
        <VBtn variant="tonal" color="secondary" @click="dialogDetail = false"
          >Close</VBtn
        >
      </VCardActions>
    </VCard>
  </VDialog>

  <!-- ───────────────────────── NEW KEY DIALOG ───────────────────────── -->
  <VDialog v-model="dialogNewKey" max-width="520" persistent>
    <VCard>
      <VCardTitle class="d-flex align-center gap-2 pa-4">
        <VIcon icon="mdi-key-outline" color="warning" />
        <span class="text-base font-semibold">Save Your Credentials</span>
      </VCardTitle>

      <VDivider />

      <VCardText>
        <NoticeAlert color="warning" class="mb-4" compact>
          This is the only time the secret will be shown. Copy and store it
          safely.
        </NoticeAlert>

        <div class="meta-block mb-3">
          <div class="meta-label mb-1">API Key</div>
          <div class="d-flex align-center gap-2">
            <code class="text-sm flex-grow-1" style="word-break: break-all">{{
              newKeyData.api_key
            }}</code>
            <VBtn
              size="x-small"
              variant="tonal"
              icon="mdi-content-copy"
              @click="copyToClipboard(newKeyData.api_key)"
            />
          </div>
        </div>

        <div class="meta-block">
          <div class="meta-label mb-1">Secret</div>
          <div class="d-flex align-center gap-2">
            <code class="text-sm flex-grow-1" style="word-break: break-all">{{
              newKeyData.secret
            }}</code>
            <VBtn
              size="x-small"
              variant="tonal"
              icon="mdi-content-copy"
              @click="copyToClipboard(newKeyData.secret)"
            />
          </div>
        </div>
      </VCardText>

      <VDivider />

      <VCardActions class="pa-4 justify-end">
        <VBtn variant="flat" color="primary" @click="closeNewKeyDialog"
          >I've saved these credentials</VBtn
        >
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import { onMounted, ref, watch, computed } from "vue";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import { formatDateBySelectedFormat } from "@/utils/format";
import axiosInstance from "@/utils/axiosInstance";
import AppDateTimePicker from "@/@core/components/app-form-elements/AppDateTimePicker.vue";

const t = useTranslateStore();
const listView = useListView();

//::::::::::::::::::::::::::::::::::::::::::::::::::::: HEADERS
const headers = ref([
  { title: "Name ", key: "name", sortable: false, minWidth: 220 },
  { title: "Status", key: "is_active", sortable: false, minWidth: 220 },
  { title: "Expires At", key: "expires_at", sortable: false, minWidth: 220 },
  { title: "Last Used", key: "last_used_at", sortable: false, minWidth: 220 },
  { title: "Created By", key: "created_by", sortable: false, minWidth: 220 },
  { title: "", key: "actions", sortable: false, minWidth: 220 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const loading = ref(false);
const loadingModules = ref(false);
const pending = ref(false);
const data = ref([]);
const total = ref(0);
const modules = ref([]);
const { trigger } = useSnackbar();

//:::::::::::::::::::::::: DIALOGS
const dialogRef = ref();
const dialogCreate = ref(false);
const dialogEdit = ref(false);
const dialogDetail = ref(false);
const dialogNewKey = ref(false);
const selectedItem = ref(null);
const newKeyData = ref({ api_key: "", secret: "" });

//:::::::::::::::::::::::: TABLE & PAGINATION
const perPage = ref(10);
const page = ref(1);
const sortBy = ref([]);

//:::::::::::::::::::::::: FILTER
const searchQuery = ref("");

// Toolbar: clear every filter at once.
const hasFilters = computed(() => !!searchQuery.value || (selectedIsActive.value !== null && selectedIsActive.value !== undefined));
const clearFilters = () => {
  searchQuery.value = "";
  selectedIsActive.value = null;
};
const selectedIsActive = ref(null);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FORM — CREATE
const defaultForm = () => ({
  name: "",
  allowed_ips: [],
  rate_limit: 1000,
  expires_at: null,
  is_active: true,
  selectedPermissions: [],
  searchPermission: "",
  selectedModuleFilter: [],
});

const form = ref(defaultForm());
const formErrors = ref({});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FORM — EDIT
const defaultEditForm = () => ({
  name: "",
  allowed_ips: [],
  rate_limit: 1000,
  expires_at: null,
  is_active: true,
  selectedPermissions: [],
  searchPermission: "",
  selectedModuleFilter: [],
});

const editForm = ref(defaultEditForm());
const editFormErrors = ref({});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: MODULE FILTER OPTIONS (shared)
const moduleFilterOptions = computed(() =>
  modules.value.map((m) => ({ id: m.id, name: m.name })),
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FILTERED MODULES — CREATE
const filteredModulesCreate = computed(() => {
  return modules.value
    .filter((module) => {
      if (!form.value.selectedModuleFilter.length) return true;
      return form.value.selectedModuleFilter.includes(module.id);
    })
    .map((module) => {
      const keyword = form.value.searchPermission?.toLowerCase().trim() ?? "";
      const filteredPermissions = keyword
        ? module.permissions.filter((p) =>
            p.name.toLowerCase().includes(keyword),
          )
        : module.permissions;
      return { ...module, filteredPermissions };
    })
    .filter((module) => module.filteredPermissions.length > 0);
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FILTERED MODULES — EDIT
const filteredModulesEdit = computed(() => {
  return modules.value
    .filter((module) => {
      if (!editForm.value.selectedModuleFilter.length) return true;
      return editForm.value.selectedModuleFilter.includes(module.id);
    })
    .map((module) => {
      const keyword =
        editForm.value.searchPermission?.toLowerCase().trim() ?? "";
      const filteredPermissions = keyword
        ? module.permissions.filter((p) =>
            p.name.toLowerCase().includes(keyword),
          )
        : module.permissions;
      return { ...module, filteredPermissions };
    })
    .filter((module) => module.filteredPermissions.length > 0);
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: PERMISSION HELPERS (name-based)
const isModuleFullySelected = (module, selectedPermissions) => {
  return module.permissions.every((p) => selectedPermissions.includes(p.name));
};

const isModuleIndeterminate = (module, selectedPermissions) => {
  const count = module.permissions.filter((p) =>
    selectedPermissions.includes(p.name),
  ).length;
  return count > 0 && count < module.permissions.length;
};

const toggleModulePermissions = (module, selectedPermissions) => {
  const allNames = module.permissions.map((p) => p.name);
  const fullySelected = isModuleFullySelected(module, selectedPermissions);

  if (fullySelected) {
    //:::::: Uncheck all permissions in this module
    const filtered = selectedPermissions.filter(
      (name) => !allNames.includes(name),
    );
    selectedPermissions.splice(0, selectedPermissions.length, ...filtered);
  } else {
    //:::::: Check all missing permissions in this module
    const merged = Array.from(new Set([...selectedPermissions, ...allNames]));
    selectedPermissions.splice(0, selectedPermissions.length, ...merged);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: HELPERS
const copyToClipboard = async (text) => {
  try {
    await navigator.clipboard.writeText(text);
    trigger({ message: "Copied to clipboard", type: "success" });
  } catch {
    trigger({ message: "Failed to copy", type: "error" });
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FETCH MODULES
const fetchModules = async () => {
  loadingModules.value = true;
  try {
    const res = await axiosInstance.get("/setting/module");
    modules.value = res.data.data;
  } catch (error) {
    console.error("Error fetching modules:", error);
    trigger({ message: "Failed to load permissions", type: "error" });
  } finally {
    loadingModules.value = false;
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FETCH LIST
const getData = async () => {
  loading.value = true;
  try {
    const params = new URLSearchParams();

    params.append("per_page", perPage.value);
    params.append("page", page.value);

    if (searchQuery.value) params.append("keyword", searchQuery.value);
    if (selectedIsActive.value !== null && selectedIsActive.value !== undefined)
      params.append("is_active", selectedIsActive.value);
    if (sortBy.value.length > 0)
      params.append("sort_direction", sortBy.value[0].order);

    const res = await axiosInstance.get(
      `/setting/integration?${params.toString()}`,
    );
    data.value = res.data.data;
    total.value = res.data.meta.total;
  } catch (error) {
    console.error("Error fetching:", error);
    trigger({ message: "Failed to load integrations", type: "error" });
  } finally {
    loading.value = false;
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: OPEN / CLOSE DIALOGS
const openCreateDialog = async () => {
  form.value = defaultForm();
  formErrors.value = {};
  dialogCreate.value = true;
  await fetchModules();
};

const closeCreateDialog = () => {
  dialogCreate.value = false;
  form.value = defaultForm();
  formErrors.value = {};
};

const openEditDialog = async (item) => {
  //:::::: permissions is already string[] of names stored in the DB
  editForm.value = {
    name: item.name,
    allowed_ips: item.allowed_ips ?? [],
    rate_limit: item.rate_limit,
    expires_at: item.expires_at,
    is_active: item.is_active,
    selectedPermissions: item.permissions ?? [],
    searchPermission: "",
    selectedModuleFilter: [],
  };
  editFormErrors.value = {};
  selectedItem.value = item;
  dialogEdit.value = true;
  await fetchModules();
};

const closeEditDialog = () => {
  dialogEdit.value = false;
  editForm.value = defaultEditForm();
  editFormErrors.value = {};
  selectedItem.value = null;
};

const closeNewKeyDialog = () => {
  dialogNewKey.value = false;
  newKeyData.value = { api_key: "", secret: "" };
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ACTION HANDLERS
const handleDetail = (item) => {
  selectedItem.value = item;
  dialogDetail.value = true;
};

const handleEdit = (item) => {
  openEditDialog(item);
};

const handleDelete = async (item) => {
  const confirm = await dialogRef.value.show({
    title: "Confirm",
    message: "Are you sure?",
    type: "danger",
  });
  if (!confirm) return;

  try {
    await axiosInstance.delete(`/setting/integration/${item.id}`);
    trigger({ message: "Integration deleted successfully", type: "success" });
    getData();
  } catch (error) {
    console.error("Error deleting:", error);
    trigger({ message: "Failed to delete integration", type: "error" });
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: CRUD
const handleCreate = async () => {
  pending.value = true;
  formErrors.value = {};

  try {
    const res = await axiosInstance.post("/setting/integration", {
      name: form.value.name,
      permissions: form.value.selectedPermissions,
      allowed_ips: form.value.allowed_ips,
      rate_limit: form.value.rate_limit,
      expires_at: form.value.expires_at,
      is_active: form.value.is_active,
    });

    closeCreateDialog();
    trigger({ message: "Integration created successfully", type: "success" });
    getData();

    //:::::: Show the new API key & secret once
    newKeyData.value = res.data.data;
    dialogNewKey.value = true;
  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = error.response.data.errors ?? {};
    } else {
      trigger({ message: "Failed to create integration", type: "error" });
    }
  } finally {
    pending.value = false;
  }
};

const handleUpdate = async () => {
  pending.value = true;
  editFormErrors.value = {};

  try {
    await axiosInstance.put(`/setting/integration/${selectedItem.value.id}`, {
      name: editForm.value.name,
      permissions: editForm.value.selectedPermissions,
      allowed_ips: editForm.value.allowed_ips,
      rate_limit: editForm.value.rate_limit,
      expires_at: editForm.value.expires_at,
      is_active: editForm.value.is_active,
    });

    closeEditDialog();
    trigger({ message: "Integration updated successfully", type: "success" });
    getData();
  } catch (error) {
    if (error.response?.status === 422) {
      editFormErrors.value = error.response.data.errors ?? {};
    } else {
      trigger({ message: "Failed to update integration", type: "error" });
    }
  } finally {
    pending.value = false;
  }
};

const handleRegenerate = async (item) => {
  const confirmed = await dialogRef.value.open({
    title: "Regenerate API Key",
    message: `This will invalidate the current API key for "${item.name}". Continue?`,
    confirmText: "Regenerate",
    confirmColor: "warning",
  });

  if (!confirmed) return;

  pending.value = true;

  try {
    const res = await axiosInstance.patch(
      `/setting/integration/${item.id}/regenerate`,
    );
    trigger({ message: "API key regenerated successfully", type: "success" });
    dialogDetail.value = false;
    getData();

    //:::::: Show the new API key & secret once
    newKeyData.value = res.data.data;
    dialogNewKey.value = true;
  } catch (error) {
    console.error("Error regenerating:", error);
    trigger({ message: "Failed to regenerate API key", type: "error" });
  } finally {
    pending.value = false;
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
  page.value = 1;
  getData();
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: DEBOUNCE
const debounce = (func, delay) => {
  let timeoutId;
  return (...args) => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => func.apply(null, args), delay);
  };
};

const debouncedSearch = debounce(() => {
  page.value = 1;
  getData();
}, 500);

const debouncedFilter = debounce(() => {
  page.value = 1;
  getData();
}, 300);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: WATCHERS
watch(searchQuery, debouncedSearch);
watch(selectedIsActive, debouncedFilter);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: INITIAL
onMounted(async () => {
  try {
    await getData();
  } catch (error) {
    console.error("Error during initialization:", error);
  }
});
</script>

<style scoped>
.meta-block {
  background: rgba(var(--v-theme-on-surface), 0.03);
  border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
  border-radius: 8px;
  padding: 10px 14px;
}

.meta-label {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: rgba(var(--v-theme-on-surface), 0.45);
}
</style>
