<template>
  <ConfirmDialog ref="dialogRef" />

  <!-- Hidden File Input for CSV Import -->
  <input
    ref="fileInputRef"
    type="file"
    accept=".csv"
    hidden
    @change="importPermission"
  />

  <VCard class="border-surface-variant rounded-sm overflow-hidden bg-surface elevation-0" :loading="loading">
    <!-- Header & Action Toolbar -->
    <div class="px-6 py-5 border-b d-flex flex-wrap align-center justify-space-between ga-4">
      <div class="d-flex align-center ga-3">
        <VAvatar color="primary" variant="tonal" size="42" rounded="lg">
          <VIcon icon="mdi-shield-lock-outline" size="24" />
        </VAvatar>
        <div>
          <h3 class="text-h6 font-weight-bold text-high-emphasis tracking-tight mb-0">
            {{ t.t('pages.settings_permission.title', 'Permission Management') }}
          </h3>
          <span class="text-caption text-medium-emphasis">
            {{ t.t('pages.settings_permission.subtitle', 'Configure system access rights and module privileges') }}
          </span>
        </div>
      </div>

      <!-- Actions Group -->
      <div class="d-flex align-center flex-wrap ga-2">
        <VBtn
          v-if="hasPermission('export-permission-setting')"
          prepend-icon="mdi-download-outline"
          variant="tonal"
          color="secondary"
          size="small"
          class="font-weight-medium"
          :loading="exporting"
          @click="exportPermission"
        >
          {{ t.t('common.export', 'Export') }}
        </VBtn>

        <VBtn
          v-if="hasPermission('import-permission-setting')"
          prepend-icon="mdi-upload"
          variant="tonal"
          color="secondary"
          size="small"
          class="font-weight-medium"
          :loading="importing"
          @click="triggerImport"
        >
          {{ t.t('common.import', 'Import') }}
        </VBtn>

        <VBtn
          v-if="hasPermission('create-module-setting')"
          prepend-icon="mdi-plus"
          color="primary"
          size="small"
          class="font-weight-medium shadow-sm"
          @click="dialogCreate = true"
        >
          {{ t.t('pages.settings_permission.add_module', 'Add Module') }}
        </VBtn>
      </div>
    </div>

    <!-- Search & Filters Toolbar -->
    <div class="px-6 py-4 bg-surface-variant-light border-b">
      <VRow dense class="align-center ga-3 ga-md-0">
        <VCol cols="12" md="4" lg="3">
          <VAutocomplete
            v-model="selectedModules"
            :items="moduleOptions"
            item-title="name"
            item-value="id"
            :placeholder="t.t('pages.settings_permission.filter_by_module_placeholder', 'Filter by module...')"
            prepend-inner-icon="mdi-folder-outline"
            variant="outlined"
            multiple
            chips
            closable-chips
            clearable
            hide-details
            class="bg-surface rounded-lg"
            @click:clear="selectedModules = []"
          />
        </VCol>
        <VCol cols="12" md="8" lg="9">
          <VTextField
            v-model="searchQuery"
            prepend-inner-icon="mdi-magnify"
            :placeholder="t.t('pages.settings_permission.search_permissions_placeholder', 'Search permissions by keyword or action...')"
            variant="outlined"
            clearable
            hide-details
            class="bg-surface rounded-lg"
            @click:clear="searchQuery = ''"
          />
        </VCol>
      </VRow>
    </div>

    <!-- Main Content Body -->
    <VCardText class="pa-6">
      <!-- Loading State -->
      <div v-if="loading" class="d-flex flex-column align-center justify-center py-16 ga-3">
        <VProgressCircular indeterminate color="primary" size="44" width="3" />
        <span class="text-caption text-medium-emphasis">
          {{ t.t('pages.settings_permission.loading_permissions', 'Loading permissions...') }}
        </span>
      </div>

      <!-- Filtered Modules Content -->
      <div v-else-if="filteredPermissions.length > 0" class="d-flex flex-column ga-6">
        <VCard
          v-for="module in filteredPermissions"
          :key="module.id"
          variant="outlined"
          class="border-surface-variant rounded-sm overflow-hidden bg-surface transition-all"
          :class="{ 'module-card-disabled': !module.is_active }"
        >
          <!-- Module Header -->
          <div class="px-5 py-3 d-flex align-center justify-space-between bg-surface-variant-light border-b">
            <div class="d-flex align-center ga-3">
              <VAvatar size="32" :color="module.is_active ? 'primary' : 'secondary'" variant="tonal" rounded="md">
                <VIcon icon="mdi-folder-outline" size="18" />
              </VAvatar>
              <div class="d-flex align-center ga-2">
                <h6 class="text-subtitle-1 font-weight-bold text-high-emphasis mb-0">
                  <span v-html="highlightText(module.name, searchQuery)" />
                </h6>
                <VChip size="x-small" variant="tonal" color="default" class="font-mono">
                  {{ module.permissions?.length || 0 }} {{ t.t('pages.settings_permission.rules', 'rules') }}
                </VChip>
              </div>
            </div>

            <!-- Module Controls -->
            <div class="d-flex align-center ga-2">
              <VTooltip location="top" :text="module.is_active ? 'Module Active' : 'Module Inactive'">
                <template #activator="{ props }">
                  <div v-bind="props">
                    <VSwitch
                      v-if="hasPermission('toggle-module-setting')"
                      :model-value="module.is_active"
                      color="success"
                      density="compact"
                      hide-details
                      inset
                      @change="toggleModuleActive(module)"
                    />
                  </div>
                </template>
              </VTooltip>

              <VTooltip location="top" text="Delete Module">
                <template #activator="{ props }">
                  <VBtn
                    v-if="hasPermission('delete-module-setting')"
                    v-bind="props"
                    icon="mdi-trash-can-outline"
                    variant="tonal"
                    color="error"
                    size="32"
                    rounded="lg"
                    @click="deleteModule(module)"
                  />
                </template>
              </VTooltip>
            </div>
          </div>

          <!-- Permissions Sub-Grid -->
          <div class="pa-5">
            <VRow dense class="gy-3">
              <VCol
                v-for="permission in module.permissions"
                :key="permission.id"
                cols="12"
                sm="6"
                lg="4"
              >
                <div
                  class="d-flex align-center justify-space-between px-3 py-2 border rounded-lg permission-tile transition-all"
                  :class="{
                    'permission-active': permission.is_active && module.is_active,
                    'permission-inactive opacity-60': !permission.is_active || !module.is_active,
                  }"
                >
                  <!-- Key & Label (Click to copy) -->
                  <VTooltip location="top">
                    <template #activator="{ props }">
                      <div
                        v-bind="props"
                        class="d-flex align-center ga-2 overflow-hidden cursor-pointer flex-grow-1 mr-2"
                        @click="copyPermission(permission.name)"
                      >
                        <VIcon
                          icon="mdi-key-outline"
                          size="16"
                          :color="permission.is_active && module.is_active ? 'primary' : 'disabled'"
                          class="flex-shrink-0"
                        />
                        <span class="text-body-2 font-weight-medium text-high-emphasis text-truncate">
                          <span
                            v-html="
                              highlightText(
                                formatPermissionName(permission.name),
                                searchQuery,
                              )
                            "
                          />
                        </span>
                      </div>
                    </template>
                    <span>{{ permission.name }} · {{ t.t('common.click_to_copy', 'Click to copy') }}</span>
                  </VTooltip>

                  <!-- Permission Switch & Delete -->
                  <div class="d-flex align-center ga-1 flex-shrink-0">
                    <VSwitch
                      v-if="hasPermission('toggle-permission-setting')"
                      :model-value="permission.is_active"
                      :disabled="!module.is_active"
                      :loading="pending"
                      color="primary"
                      density="compact"
                      hide-details
                      inset
                      @change="togglePermissionActive(permission)"
                    />
                    <VBtn
                      v-if="hasPermission('delete-permission-setting')"
                      icon="mdi-trash-can-outline"
                      variant="text"
                      color="error"
                      size="28"
                      class="opacity-70 hover-opacity-100"
                      @click="deletePermission(permission)"
                    />
                  </div>
                </div>
              </VCol>

              <!-- Add Permission Button Box -->
              <VCol
                v-if="hasPermission('create-permission-setting')"
                cols="12"
                sm="6"
                lg="4"
              >
                <button
                  type="button"
                  class="add-permission-btn w-100 h-100 d-flex align-center justify-center ga-2 px-3 py-2 rounded-lg"
                  :class="{ 'disabled-btn': !module.is_active }"
                  :disabled="!module.is_active"
                  @click="onCreatePermissionDialog(module)"
                >
                  <VIcon icon="mdi-plus" size="16" />
                  <span class="text-body-2 font-weight-semibold">
                    {{ t.t('pages.settings_permission.add_permission', 'Add Permission') }}
                  </span>
                </button>
              </VCol>
            </VRow>
          </div>
        </VCard>
      </div>

      <!-- No Search Results Found -->
      <div
        v-else-if="searchQuery || selectedModules.length"
        class="d-flex flex-column align-center justify-center text-center py-16 px-4"
      >
        <VAvatar size="56" color="surface-variant" variant="tonal" class="mb-3">
          <VIcon icon="mdi-magnify-close" size="28" class="text-medium-emphasis" />
        </VAvatar>
        <div class="text-subtitle-1 font-weight-bold text-high-emphasis mb-1">
          {{ t.t('pages.settings_permission.no_results_found', 'No results found') }}
        </div>
        <p class="text-body-2 text-medium-emphasis mb-4" style="max-width: 360px">
          {{ t.t('pages.settings_permission.no_match_desc', 'No modules or permissions matched your filter criteria.') }}
        </p>
        <VBtn variant="tonal" color="primary" size="small" @click="clearFilters">
          {{ t.t('pages.settings_permission.clear_filters', 'Clear filters') }}
        </VBtn>
      </div>

      <!-- No Permissions Available -->
      <div
        v-else
        class="d-flex flex-column align-center justify-center text-center py-16 px-4"
      >
        <VAvatar size="56" color="surface-variant" variant="tonal" class="mb-3">
          <VIcon icon="mdi-shield-alert-outline" size="28" class="text-medium-emphasis" />
        </VAvatar>
        <div class="text-subtitle-1 font-weight-bold text-high-emphasis mb-1">
          {{ t.t('pages.settings_permission.no_permissions_available', 'No permissions available') }}
        </div>
        <p class="text-body-2 text-medium-emphasis mb-0" style="max-width: 360px">
          {{ t.t('pages.settings_permission.get_started', 'Get started by creating your first system module.') }}
        </p>
      </div>
    </VCardText>
  </VCard>

  <!-- Modals -->
  <CreateModuleDialog v-model="dialogCreate" :refetch-list="getPermission" />
  <CreatePermissionDialog
    v-model="dialogPermission"
    :refetch-list="getPermission"
    :module-id="moduleID"
  />

  <!-- Copy Notification Snackbar -->
  <VSnackbar
    v-model="copiedSnackbar"
    timeout="2000"
    location="bottom right"
    color="inverse-surface"
    rounded="lg"
  >
    <div class="d-flex align-center ga-2 text-body-2">
      <VIcon icon="mdi-clipboard-check-outline" size="18" color="success" />
      <span>{{ t.t('common.copied_to_clipboard', 'Permission key copied!') }}</span>
    </div>
  </VSnackbar>
</template>

<script setup>
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import CreateModuleDialog from "@/components/customs/settings/permission/CreateModuleDialog.vue";
import CreatePermissionDialog from "@/components/customs/settings/permission/CreatePermissionDialog.vue";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { ref, computed, onMounted } from "vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const permissions = ref([]);
const originalPermissions = ref([]);
const dialogCreate = ref(false);
const dialogPermission = ref(false);
const loading = ref(false);
const pending = ref(false);
const moduleID = ref(null);
const dialogRef = ref();
const searchQuery = ref("");
const selectedModules = ref([]);
const exporting = ref(false);
const importing = ref(false);
const fileInputRef = ref();
const copiedSnackbar = ref(false);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: COMPUTED
const moduleOptions = computed(() =>
  permissions.value.map((m) => ({ id: m.id, name: m.name })),
);

const filteredPermissions = computed(() => {
  let result = permissions.value;

  if (selectedModules.value.length) {
    result = result.filter((module) =>
      selectedModules.value.includes(module.id),
    );
  }

  if (searchQuery.value?.trim()) {
    const query = searchQuery.value.toLowerCase().trim();
    result = result
      .map((module) => {
        const moduleNameMatch = module.name.toLowerCase().includes(query);
        const matchedPermissions = module.permissions.filter(
          (permission) =>
            permission.name.toLowerCase().includes(query) ||
            formatPermissionName(permission.name).toLowerCase().includes(query),
        );
        if (moduleNameMatch) return { ...module };
        if (matchedPermissions.length > 0)
          return { ...module, permissions: matchedPermissions };
        return null;
      })
      .filter(Boolean);
  }

  return result;
});

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ACTIONS
const triggerImport = () => {
  fileInputRef.value?.click();
};

const importPermission = async (event) => {
  const file = event.target.files[0];
  if (!file) return;

  const confirm = await dialogRef.value.show({
    title: t.t('pages.settings_permission.import_confirm_title', 'Import Permissions'),
    message: t.t(
      'pages.settings_permission.import_confirm_message',
      'This will create or update modules and permissions from the CSV file. Continue?'
    ),
    type: "warning",
  });

  if (!confirm) {
    fileInputRef.value.value = "";
    return;
  }

  importing.value = true;
  try {
    const formData = new FormData();
    formData.append("file", file);

    const res = await axiosInstance.post(
      "/setting/permission/import",
      formData,
      {
        headers: { "Content-Type": "multipart/form-data" },
      },
    );

    const summary = res.data.summary;
    const summaryTemplate = t.t(
      'pages.settings_permission.import_summary_message',
      'Created: {createdModules} modules, {createdPermissions} permissions\nUpdated: {updatedModules} modules, {updatedPermissions} permissions\nSkipped: {skipped}'
    );
    const summaryMessage = summaryTemplate
      .replace("{createdModules}", summary.created.modules)
      .replace("{createdPermissions}", summary.created.permissions)
      .replace("{updatedModules}", summary.updated.modules)
      .replace("{updatedPermissions}", summary.updated.permissions)
      .replace("{skipped}", summary.skipped);

    await dialogRef.value.show({
      title: t.t('pages.settings_permission.import_complete_title', 'Import Complete'),
      message: summaryMessage,
      type: "success",
    });

    getPermission();
  } catch (error) {
    console.error("Error importing:", error);
  } finally {
    importing.value = false;
    fileInputRef.value.value = "";
  }
};

const exportPermission = async () => {
  exporting.value = true;
  try {
    const res = await axiosInstance.get("/setting/permission/export", {
      responseType: "blob",
    });

    const url = window.URL.createObjectURL(new Blob([res.data]));
    const link = document.createElement("a");
    link.href = url;
    link.setAttribute("download", "modules_permissions.csv");
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);
  } catch (error) {
    console.error("Error exporting:", error);
  } finally {
    exporting.value = false;
  }
};

const getPermission = async () => {
  loading.value = true;
  try {
    const res = await axiosInstance.get("/setting/module");
    permissions.value = res.data.data;
    originalPermissions.value = JSON.parse(JSON.stringify(res.data.data));
  } catch (error) {
    console.error("Error fetching permissions:", error);
  } finally {
    loading.value = false;
  }
};

function clearFilters() {
  searchQuery.value = "";
  selectedModules.value = [];
}

function copyPermission(text) {
  navigator.clipboard.writeText(text);
  copiedSnackbar.value = true;
}

const highlightText = (text, query) => {
  if (!query?.trim()) return text;
  const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
  const regex = new RegExp(`(${escaped})`, "gi");
  return text.replace(
    regex,
    '<mark class="search-highlight">$1</mark>',
  );
};

const togglePermissionActive = async (permission) => {
  pending.value = true;
  try {
    await axiosInstance.put(`/setting/permission/${permission.id}`);
  } catch (error) {
    console.error("Error toggling permission:", error);
  } finally {
    pending.value = false;
  }
};

const toggleModuleActive = async (module) => {
  pending.value = true;
  try {
    await axiosInstance.put(`/setting/module/${module.id}`);
    module.is_active = !module.is_active;
  } catch (error) {
    console.error("Error toggling module:", error);
  } finally {
    pending.value = false;
  }
};

const deleteModule = async (module) => {
  const confirm = await dialogRef.value.show({
    title: t.t('common.confirm', 'Confirm'),
    message: t.t('pages.settings_permission.confirm_delete_message', 'Are you sure?'),
    type: "danger",
  });
  if (confirm) {
    pending.value = true;
    try {
      await axiosInstance.delete(`/setting/module/${module.id}`);
      getPermission();
    } catch (error) {
      console.error("Error deleting module:", error);
    } finally {
      pending.value = false;
    }
  }
};

const deletePermission = async (permission) => {
  const confirm = await dialogRef.value.show({
    title: t.t('common.confirm', 'Confirm'),
    message: t.t('pages.settings_permission.confirm_delete_message', 'Are you sure?'),
    type: "danger",
  });
  if (confirm) {
    pending.value = true;
    try {
      await axiosInstance.delete(`/setting/permission/${permission.id}`);
      getPermission();
    } catch (error) {
      console.error("Error deleting permission:", error);
    } finally {
      pending.value = false;
    }
  }
};

const formatPermissionName = (name) => {
  return name.replace(/-/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
};

const onCreatePermissionDialog = (value) => {
  moduleID.value = value.id;
  dialogPermission.value = true;
};

onMounted(async () => {
  await getPermission();
});
</script>

<style scoped>
.tracking-tight {
  letter-spacing: -0.015em;
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

.border-surface-variant {
  border-color: rgba(var(--v-border-color), var(--v-border-opacity)) !important;
}

.bg-surface-variant-light {
  background-color: rgba(var(--v-theme-on-surface), 0.025);
}

.transition-all {
  transition: all 0.2s ease-in-out;
}

.module-card-disabled {
  opacity: 0.75;
  background-color: rgba(var(--v-theme-on-surface), 0.015) !important;
}

/* Permission Tiles */
.permission-tile {
  background-color: rgb(var(--v-theme-surface));
  border-color: rgba(var(--v-border-color), var(--v-border-opacity)) !important;
  min-height: 48px;
}

.permission-tile:hover {
  border-color: rgb(var(--v-theme-primary)) !important;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.permission-active {
  border-left: 3px solid rgb(var(--v-theme-primary)) !important;
}

/* Dashed Add Action Button */
.add-permission-btn {
  border: 1.5px dashed rgba(var(--v-border-color), 0.35);
  background-color: transparent;
  color: rgb(var(--v-theme-primary));
  cursor: pointer;
  min-height: 48px;
  transition: all 0.2s ease;
}

.add-permission-btn:hover:not(.disabled-btn) {
  border-color: rgb(var(--v-theme-primary));
  background-color: rgba(var(--v-theme-primary), 0.05);
}

.add-permission-btn.disabled-btn {
  opacity: 0.45;
  cursor: not-allowed;
}

:deep(.search-highlight) {
  background-color: rgba(var(--v-theme-primary), 0.15);
  color: rgb(var(--v-theme-primary));
  font-weight: 700;
  border-radius: 3px;
  padding: 0 3px;
}
</style>