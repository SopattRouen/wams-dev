<template>
  <VDialog
    v-model="isDialogVisible"
    persistent
    max-width="1200"
    scrollable
  >
    <VCard class="rounded-lg">
      <!-- ── Dialog Header ── -->
      <VCardTitle class="d-flex align-center justify-space-between pa-4 border-b">
        <div class="d-flex align-center gap-2">
          <VAvatar color="primary" variant="tonal" size="36">
            <VIcon icon="mdi-account-check-outline" size="20" />
          </VAvatar>
          <div>
            <h6 class="text-subtitle-1 font-weight-bold mb-0">
              {{ t.t('dialogs.update_permission.title', 'Update User Permissions') }}
            </h6>
            <span class="text-caption text-medium-emphasis">
              {{ t.t('dialogs.update_permission.subtitle', 'Customize individual access overrides and clone preset role permissions') }}
            </span>
          </div>
        </div>
        <VBtn
          icon="mdi-close"
          variant="text"
          
          :disabled="pending"
          @click="isDialogVisible = false"
        />
      </VCardTitle>

      <!-- ── Dialog Body ── -->
      <VCardText class="pa-5">
        <div v-if="loading" class="d-flex flex-column justify-center align-center py-16">
          <VProgressCircular indeterminate color="primary" size="40" class="mb-3" />
          <span class="text-caption text-medium-emphasis">Loading user permissions...</span>
        </div>

        <div v-else class="d-flex flex-column gap-4">
          <!-- ── Clone Role / Preset Bar ── -->
          <VCard variant="flat" class="border pa-3 rounded-lg bg-light-surface">
            <div class="d-flex flex-column gap-2">
              <div class="d-flex align-center justify-space-between">
                <span class="text-caption font-weight-bold text-uppercase text-medium-emphasis">
                  {{ t.t('dialogs.update_permission.clone_role', 'Clone Preset From Role') }}
                </span>
                <span class="text-caption text-medium-emphasis">
                  Appends all permissions granted to that role
                </span>
              </div>
              <VAutocomplete
                :disabled="loading || pending"
                :placeholder="t.t('dialogs.update_permission.select_role_placeholder', 'Select a role template to copy permissions...')"
                :items="role"
                item-title="name"
                item-value="id"
                variant="outlined"
                
                hide-details
                clearable
                return-object
                clear-icon="mdi-close"
                prepend-inner-icon="mdi-content-copy"
                @update:model-value="onRoleSelected"
              />
            </div>
          </VCard>

          <!-- ── Search & Filter Controls ── -->
          <div class="d-flex align-center justify-space-between flex-wrap gap-2">
            <div class="d-flex align-center gap-2">
              <span class="text-subtitle-2 font-weight-bold">
                {{ t.t('dialogs.update_permission.permissions', 'Permissions List') }}
              </span>
              <VChip size="small" variant="tonal" color="primary" class="font-weight-medium">
                {{ totalActivePermissionsCount }} active
              </VChip>
            </div>

            <!-- Permission Legend -->
            <div class="d-flex align-center gap-3 text-caption text-medium-emphasis">
              <div class="d-flex align-center gap-1">
                <VIcon icon="mdi-lock-outline" size="13" color="secondary" />
                <span>Inherited from Role</span>
              </div>
              <div class="d-flex align-center gap-1">
                <VIcon icon="mdi-account-plus-outline" size="13" color="primary" />
                <span>Direct Custom Grant</span>
              </div>
            </div>
          </div>

          <VTextField
            v-model="searchQuery"
            :placeholder="t.t('dialogs.update_permission.search_placeholder', 'Search permissions across all modules...')"
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            
            hide-details
            clearable
            clear-icon="mdi-close"
          />

          <!-- ── No Match State ── -->
          <div
            v-if="filteredModules.length === 0"
            class="text-center py-10 border border-dashed rounded-lg"
          >
            <VIcon size="36" color="medium-emphasis" class="mb-2">mdi-folder-off-outline</VIcon>
            <div class="text-body-2 font-weight-medium">No matching permissions found</div>
            <div class="text-caption text-medium-emphasis">Try modifying your search term.</div>
          </div>

          <!-- ── Module Cards ── -->
          <div v-else class="d-flex flex-column gap-3">
            <VCard
              v-for="mod in filteredModules"
              :key="mod.id"
              variant="outlined"
              class="border rounded-lg"
            >
              <!-- Module Header -->
              <div class="module-header d-flex align-center justify-space-between px-3 py-2 border-b">
                <div class="d-flex align-center gap-2">
                  <VCheckbox
                    :model-value="isModuleFullySelected(mod)"
                    :indeterminate="isModuleIndeterminate(mod)"
                    
                    hide-details
                    color="primary"
                    :disabled="getEditablePermissions(mod).length === 0"
                    @change="toggleModulePermissions(mod)"
                  />
                  <span class="font-weight-bold text-body-2">{{ mod.module }}</span>
                </div>

                <div class="d-flex align-center gap-2 text-caption text-medium-emphasis">
                  <span>{{ getModuleSelectedCount(mod) }}/{{ mod.permissions.length }} active</span>
                </div>
              </div>

              <!-- Module Permissions Grid -->
              <VCardText class="pa-3">
                <VRow dense>
                  <VCol
                    v-for="permission in mod.filteredPermissions"
                    :key="permission.id"
                    cols="12"
                    sm="6"
                    md="4"
                  >
                    <!-- Inherited / Disabled Permission -->
                    <div
                      v-if="permission.disabled"
                      class="permission-item permission-item-inherited px-2 py-1 rounded d-flex align-center justify-space-between"
                    >
                      <VCheckbox
                        :model-value="true"
                        :label="permission.name"
                        
                        hide-details
                        disabled
                        color="secondary"
                        class="text-caption text-medium-emphasis"
                      />
                      <VTooltip text="Inherited from user's assigned role" location="top">
                        <template #activator="{ props: tooltipProps }">
                          <VIcon v-bind="tooltipProps" icon="mdi-lock-outline" size="14" color="secondary" class="ms-1" />
                        </template>
                      </VTooltip>
                    </div>

                    <!-- Custom / Editable Permission -->
                    <div
                      v-else
                      class="permission-item px-2 py-1 rounded d-flex align-center"
                      :class="{ 'permission-item-selected': selectedNewPermissions.includes(permission.id) }"
                    >
                      <VCheckbox
                        v-model="selectedNewPermissions"
                        :value="permission.id"
                        :label="permission.name"
                        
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
        </div>
      </VCardText>

      <VDivider />

      <!-- ── Dialog Footer ── -->
      <VCardActions class="pa-4 d-flex justify-space-between align-center">
        <span class="text-caption text-medium-emphasis">
          Custom Direct Overrides: <strong>{{ selectedNewPermissions.length }}</strong>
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
            {{ t.t('common.update', 'Save Permissions') }}
          </VBtn>
        </div>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<script setup>
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  refetchUserList: {
    type: Function,
    default: () => {},
  },
  userId: {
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
  searchQuery.value = "";
  setup();
  getRole();
};

watch(isDialogVisible, (newValue, oldValue) => {
  if (newValue && !oldValue) {
    onDialogOpen();
  }
});

// STATES
const permissions = ref([]);
const selectedPermissions = ref([]);
const selectedNewPermissions = ref([]);
const role = ref([]);
const loading = ref(false);
const pending = ref(false);
const searchQuery = ref("");

// FILTER COMPUTED
const filteredModules = computed(() => {
  const q = searchQuery.value?.toLowerCase().trim() || "";
  return permissions.value
    .map((mod) => {
      const filteredPerms = q
        ? (mod.permissions || []).filter((p) => p.name?.toLowerCase().includes(q))
        : mod.permissions || [];
      return { ...mod, filteredPermissions: filteredPerms };
    })
    .filter((mod) => mod.filteredPermissions.length > 0);
});

const totalActivePermissionsCount = computed(() => {
  const inheritedCount = selectedPermissions.value.length;
  const customCount = selectedNewPermissions.value.length;
  return inheritedCount + customCount;
});

// FUNCTIONS
const setup = async () => {
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/user/${props.userId}/get-user-permission`);
    permissions.value = res?.data?.data?.permissions || [];
    const userNewPermissions = res?.data?.data?.user_permissions || [];

    const selectedItemPermissions = [];
    permissions.value.forEach((permissionGroup) => {
      (permissionGroup.permissions || []).forEach((item) => {
        if (item?.disabled === true) {
          selectedItemPermissions.push(item.id);
        }
      });
    });

    selectedPermissions.value = selectedItemPermissions;
    selectedNewPermissions.value = [...userNewPermissions];
  } catch (error) {
    console.error("Error Get User Permission", error);
  } finally {
    loading.value = false;
  }
};

const getRole = async () => {
  try {
    const res = await axiosInstance.get("/setting/role/permission");
    role.value = res?.data?.data || [];
  } catch (error) {
    console.error("Error Get Role Permission", error);
  }
};

const onRoleSelected = async (value) => {
  if (!value) {
    try {
      const res = await axiosInstance.get(`/user/${props.userId}/get-user-permission`);
      selectedNewPermissions.value = res?.data?.data?.user_permissions || [];
    } catch (error) {
      console.error("Error resetting permissions:", error);
    }
  } else if (value.permission_ids) {
    selectedNewPermissions.value = [
      ...new Set([...selectedNewPermissions.value, ...value.permission_ids]),
    ];
  }
};

const getEditablePermissions = (mod) => {
  return (mod.permissions || []).filter((p) => !p.disabled);
};

const getModuleSelectedCount = (mod) => {
  return (mod.permissions || []).filter(
    (p) => p.disabled || selectedNewPermissions.value.includes(p.id)
  ).length;
};

const isModuleFullySelected = (mod) => {
  const editable = getEditablePermissions(mod);
  return editable.length > 0 && editable.every((p) => selectedNewPermissions.value.includes(p.id));
};

const isModuleIndeterminate = (mod) => {
  const editable = getEditablePermissions(mod);
  const selectedCount = editable.filter((p) => selectedNewPermissions.value.includes(p.id)).length;
  return selectedCount > 0 && selectedCount < editable.length;
};

const toggleModulePermissions = (mod) => {
  const editableIds = getEditablePermissions(mod).map((p) => p.id);
  const isFully = isModuleFullySelected(mod);

  if (isFully) {
    selectedNewPermissions.value = selectedNewPermissions.value.filter((id) => !editableIds.includes(id));
  } else {
    selectedNewPermissions.value = Array.from(new Set([...selectedNewPermissions.value, ...editableIds]));
  }
};

const handleUpdate = async () => {
  pending.value = true;
  try {
    await axiosInstance.put(`/user/${props.userId}/update-permission`, {
      permission_id: selectedNewPermissions.value,
    });

    isDialogVisible.value = false;
    if (props.refetchUserList) {
      await props.refetchUserList();
    }
  } catch (error) {
    console.error("Error updating permissions:", error);
  } finally {
    pending.value = false;
  }
};
</script>

<style scoped>
.bg-light-surface {
  background-color: rgba(var(--v-theme-on-surface), 0.02);
}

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

.permission-item-inherited {
  background-color: rgba(var(--v-theme-on-surface), 0.03);
  opacity: 0.85;
}
</style>