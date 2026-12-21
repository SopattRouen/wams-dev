<template>
  <FormDrawer width="760"
    v-model="isDialogVisible"
    persistent
    max-width="1200"
    scrollable
  >
    <VCard class="rounded-lg">
      <!-- ── Dialog Header ── -->
      <VCardTitle class="d-flex align-center justify-space-between pa-4 border-b">
        <div class="d-flex align-center gap-2">
          <VAvatar color="warning" variant="tonal" size="36">
            <VIcon icon="mdi-shield-key-outline" size="20" />
          </VAvatar>
          <div>
            <h6 class="text-subtitle-1 font-weight-bold mb-0">
              {{ t.t('dialogs.update_role.title', 'Update Role') }}
            </h6>
            <span class="text-caption text-medium-emphasis">
              {{ t.t('dialogs.update_role.subtitle', 'Modify role name and adjust access permissions') }}
            </span>
          </div>
        </div>
        <VBtn
          icon="mdi-close"
          variant="text"
          density="compact"
          :disabled="pending"
          @click="isDialogVisible = false"
        />
      </VCardTitle>

      <!-- ── Dialog Body ── -->
      <VCardText class="pa-5">
        <div v-if="loading" class="d-flex flex-column justify-center align-center py-16">
          <VProgressCircular indeterminate color="primary" size="40" class="mb-3" />
          <span class="text-caption text-medium-emphasis">Loading role configuration...</span>
        </div>

        <VForm v-else ref="form" lazy-validation @submit.prevent="handleUpdate">
          <!-- Role Name Field -->
          <div class="mb-5">
            <VTextField
              v-model="name"
              :rules="[requiredValidator]"
              :label="t.t('common.name', 'Role Name *')"
              placeholder="e.g. Pharmacy Admin, Lab Technician"
              variant="outlined"
              prepend-inner-icon="mdi-shield-account-outline"
              clearable
              clear-icon="mdi-close"
            />
          </div>

          <VDivider class="my-4" />

          <!-- Permissions Header & Global Action Controls -->
          <div class="d-flex align-center justify-space-between flex-wrap gap-2 mb-3">
            <div class="d-flex align-center gap-2">
              <span class="text-subtitle-2 font-weight-bold">
                {{ t.t('dialogs.update_role.permissions_label', 'Assigned Permissions') }}
              </span>
              <VChip size="small" variant="tonal" color="primary" class="font-weight-medium">
                {{ selectedPermissions.length }} selected
              </VChip>
            </div>

            <div class="d-flex align-center gap-2">
              <VBtn
                size="x-small"
                variant="tonal"
                color="secondary"
                :disabled="selectedPermissions.length === totalPermissionsCount"
                @click="selectAllPermissions"
              >
                Select All
              </VBtn>
              <VBtn
                size="x-small"
                variant="tonal"
                color="secondary"
                :disabled="selectedPermissions.length === 0"
                @click="clearAllPermissions"
              >
                Clear All
              </VBtn>
            </div>
          </div>

          <!-- Search & Filter Controls -->
          <VRow dense class="mb-4">
            <VCol cols="12" sm="7">
              <VTextField
                v-model="searchPermission"
                :placeholder="t.t('dialogs.update_role.search_permission_placeholder', 'Search permission by name...')"
                prepend-inner-icon="mdi-magnify"
                variant="outlined"
                hide-details
                clearable
                clear-icon="mdi-close"
              />
            </VCol>
            <VCol cols="12" sm="5">
              <VAutocomplete
                v-model="selectedModuleFilter"
                :items="moduleFilterOptions"
                item-title="name"
                item-value="id"
                :placeholder="t.t('dialogs.update_role.filter_by_module_placeholder', 'Filter modules...')"
                prepend-inner-icon="mdi-filter-outline"
                variant="outlined"
                hide-details
                clearable
                clear-icon="mdi-close"
                multiple
                chips
                closable-chips
              />
            </VCol>
          </VRow>

          <!-- Permissions Modules List -->
          <div
            v-if="filteredPermissions.length === 0"
            class="text-center py-10 border border-dashed rounded-lg"
          >
            <VIcon size="36" color="medium-emphasis" class="mb-2">mdi-folder-off-outline</VIcon>
            <div class="text-body-2 font-weight-medium">
              {{ t.t('dialogs.update_role.no_match_text', 'No permissions match your search query.') }}
            </div>
            <div class="text-caption text-medium-emphasis">
              Try adjusting your search terms or clearing module filters.
            </div>
          </div>

          <div v-else class="d-flex flex-column gap-4">
            <VCard
              v-for="module in filteredPermissions"
              :key="module.id"
              variant="outlined"
              class="module-card border"
            >
              <!-- Module Header Bar -->
              <div class="module-header d-flex align-center justify-space-between px-3 py-2 border-b">
                <div class="d-flex align-center gap-2">
                  <VCheckbox
                    :model-value="isModuleFullySelected(module)"
                    :indeterminate="isModuleIndeterminate(module)"
                    density="compact"
                    hide-details
                    color="primary"
                    @change="toggleModulePermissions(module)"
                  />
                  <span class="font-weight-bold text-body-2">{{ module.name }}</span>
                </div>

                <div class="d-flex align-center gap-2">
                  <span class="text-caption text-medium-emphasis">
                    {{ getModuleSelectedCount(module) }}/{{ module.permissions.length }} selected
                  </span>
                </div>
              </div>

              <!-- Permission Checkbox Grid -->
              <VCardText class="pa-3">
                <VRow dense>
                  <VCol
                    v-for="permission in module.filteredPermissions"
                    :key="permission.id"
                    cols="12"
                    sm="6"
                    md="4"
                  >
                    <div
                      class="permission-item px-2 py-1 rounded d-flex align-center"
                      :class="{ 'permission-item-selected': selectedPermissions.includes(permission.id) }"
                    >
                      <VCheckbox
                        v-model="selectedPermissions"
                        :value="permission.id"
                        :label="permission.name"
                        density="compact"
                        hide-details
                        color="primary"
                        class="text-caption"
                      />
                    </div>
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>
          </div>
        </VForm>
      </VCardText>

      <VDivider />

      <!-- ── Dialog Footer ── -->
      <VCardActions class="pa-4 d-flex justify-space-between align-center">
        <span class="text-caption text-medium-emphasis">
          Total permissions: <strong>{{ selectedPermissions.length }}</strong> of {{ totalPermissionsCount }}
        </span>

        <div class="d-flex align-center gap-2">
          <VBtn
            color="secondary"
            variant="tonal"
            :disabled="pending || loading"
            @click="isDialogVisible = false"
          >
            {{ t.t('common.cancel', 'Cancel') }}
          </VBtn>
          <VBtn
            color="primary"
            variant="elevated"
            :loading="pending"
            :disabled="loading"
            prepend-icon="mdi-content-save-outline"
            @click="handleUpdate"
          >
            {{ t.t('common.update', 'Save Changes') }}
          </VBtn>
        </div>
      </VCardActions>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  refetchList: {
    type: Function,
    default: () => {},
  },
  initId: {
    type: Number,
    default: 0,
  },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const onDialogOpen = () => {
  resetForm();
  setup();
};

watch(isDialogVisible, (newValue, oldValue) => {
  if (newValue && !oldValue) {
    onDialogOpen();
  }
});

// STATES
const form = ref();
const name = ref("");
const selectedPermissions = ref([]);
const permissions = ref([]);
const loading = ref(false);
const pending = ref(false);

// Filter / search state
const searchPermission = ref("");
const selectedModuleFilter = ref([]);

// Module options for the filter dropdown
const moduleFilterOptions = computed(() => {
  return permissions.value.map((m) => ({ id: m.id, name: m.name }));
});

const totalPermissionsCount = computed(() => {
  return permissions.value.reduce((acc, mod) => acc + (mod.permissions?.length || 0), 0);
});

// Filtered list: respects both module filter and permission search
const filteredPermissions = computed(() => {
  return permissions.value
    .filter((module) => {
      if (!selectedModuleFilter.value.length) return true;
      return selectedModuleFilter.value.includes(module.id);
    })
    .map((module) => {
      const keyword = searchPermission.value?.toLowerCase().trim() ?? "";
      const filteredPerms = keyword
        ? module.permissions.filter((p) =>
            p.name.toLowerCase().includes(keyword)
          )
        : module.permissions;
      return { ...module, filteredPermissions: filteredPerms };
    })
    .filter((module) => module.filteredPermissions.length > 0);
});

// FUNCTIONS
const setup = async () => {
  loading.value = true;
  try {
    const [resUser, resPermissions] = await Promise.all([
      axiosInstance.get(`/setting/role/${props.initId}`),
      axiosInstance.get("/setting/module"),
    ]);

    name.value = resUser.data.data.name;
    selectedPermissions.value = resUser.data.data.permission_ids ?? [];
    permissions.value = resPermissions.data.data ?? [];
  } catch (error) {
    console.error("Error fetching role or permissions:", error);
  } finally {
    loading.value = false;
  }
};

const resetForm = () => {
  name.value = "";
  selectedPermissions.value = [];
  searchPermission.value = "";
  selectedModuleFilter.value = [];

  if (form.value) {
    form.value.resetValidation();
  }
};

const handleUpdate = async () => {
  const isValid = await form.value?.validate();

  if (isValid?.valid) {
    pending.value = true;
    try {
      const roleData = {
        name: name.value,
        permission_id: selectedPermissions.value,
      };

      await axiosInstance.put(`/setting/role/${props.initId}`, roleData);
      isDialogVisible.value = false;
      if (props.refetchList) {
        await props.refetchList();
      }
    } catch (error) {
      console.error("Error updating role:", error);
    } finally {
      pending.value = false;
    }
  }
};

const isModuleFullySelected = (module) => {
  return (
    module.permissions.length > 0 &&
    module.permissions.every((p) => selectedPermissions.value.includes(p.id))
  );
};

const isModuleIndeterminate = (module) => {
  const selectedCount = module.permissions.filter((p) =>
    selectedPermissions.value.includes(p.id)
  ).length;
  return selectedCount > 0 && selectedCount < module.permissions.length;
};

const getModuleSelectedCount = (module) => {
  return module.permissions.filter((p) => selectedPermissions.value.includes(p.id)).length;
};

const toggleModulePermissions = (module) => {
  const allPermissionIds = module.permissions.map((p) => p.id);
  const isFullySelected = isModuleFullySelected(module);

  if (isFullySelected) {
    selectedPermissions.value = selectedPermissions.value.filter(
      (id) => !allPermissionIds.includes(id)
    );
  } else {
    selectedPermissions.value = Array.from(
      new Set([...selectedPermissions.value, ...allPermissionIds])
    );
  }
};

const selectAllPermissions = () => {
  const allIds = permissions.value.flatMap((m) => m.permissions.map((p) => p.id));
  selectedPermissions.value = Array.from(new Set(allIds));
};

const clearAllPermissions = () => {
  selectedPermissions.value = [];
};
</script>

<style scoped>
.module-header {
  background-color: rgba(var(--v-theme-on-surface), 0.02);
}

.permission-item {
  transition: background-color 0.15s ease;
}

.permission-item:hover {
  background-color: rgba(var(--v-theme-primary), 0.04);
}

.permission-item-selected {
  background-color: rgba(var(--v-theme-primary), 0.06);
}
</style>