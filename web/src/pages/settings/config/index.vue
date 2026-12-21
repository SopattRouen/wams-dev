<template>
  <div class="h-full">
    <ConfirmDialog ref="dialogRef" />

    <VForm ref="form" lazy-validation>
      <VRow class="h-full" style="min-height: calc(100vh - 120px)">
        <!-- ───────────────────────────── SIDEBAR -->
        <VCol cols="12" md="3" class="flex flex-col">
          <VCard elevation="2" class="flex-1 rounded-2xl overflow-hidden">
            <div
              class="flex items-center gap-2 px-4 py-4 border-b border-gray-100"
            >
              <VIcon
                icon="mdi-tune-variant"
                size="16"
                color="primary"
              />
              <span
                class="text-xs font-bold uppercase tracking-widest text-gray-400"
                >{{ t.t('pages.settings_config.settings', 'Settings') }}</span
              >
            </div>
            <VList nav density="compact" class="py-2 px-2">
              <VListItem
                v-for="tab in tabs"
                :key="tab.key"
                :prepend-icon="tab.icon"
                :title="tab.label"
                :value="tab.key"
                :active="activeTab === tab.key"
                active-color="primary"
                rounded="lg"
                class="mb-1"
                @click="activeTab = tab.key"
              />
            </VList>
          </VCard>
        </VCol>

        <!-- ───────────────────────────── CONTENT -->
        <VCol cols="12" md="9" class="flex flex-col">
          <!-- ── General ────────────────────────────────────────────── -->
          <VCard
            v-if="activeTab === 'general'"
            elevation="2"
            class="flex-1 rounded-2xl overflow-hidden flex flex-col"
            :loading="loading"
            style="min-height: calc(100vh - 120px)"
          >
            <div
              class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 flex-shrink-0"
            >
              <div
                class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10"
              >
                <VIcon icon="mdi-cog-outline" size="20" color="primary" />
              </div>
              <div>
                <div class="text-base font-semibold">{{ t.t('pages.settings_config.general_settings', 'General Settings') }}</div>
                <div class="text-xs text-gray-400 mt-0.5">
                  {{ t.t('pages.settings_config.general_settings_desc', 'Configure general application preferences') }}
                </div>
              </div>
            </div>

            <VCardText class="flex-1 overflow-y-auto px-6 pt-6 pb-4">
              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.application', 'Application') }}
              </p>
              <VRow>
                <VCol cols="12">
                  <VTextField
                    v-model="appForm.appName"
                    :label="t.t('pages.settings_config.application_name', 'Application Name')"
                    :placeholder="t.t('pages.settings_config.enter_application_name', 'Enter application name')"
                    prepend-inner-icon="mdi-apps"
                    variant="outlined"
                    :rules="[requiredValidator]"
                    :hint="t.t('pages.settings_config.application_name_hint', 'This name will be displayed throughout the application')"
                    persistent-hint
                  />
                </VCol>
              </VRow>

              <VDivider class="my-5" />

              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.appearance', 'Appearance') }}
              </p>
              <VRow>
                <VCol cols="12" md="6">
                  <VAutocomplete
                    v-model="appForm.layout"
                    :label="t.t('pages.settings_config.layout', 'Layout')"
                    :placeholder="t.t('pages.settings_config.select_layout', 'Select layout')"
                    prepend-inner-icon="mdi-view-dashboard-outline"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    clear-icon="mdi-close"
                    :items="layoutOptions"
                    :rules="[requiredValidator]"
                    :hint="t.t('pages.settings_config.layout_hint', 'Choose the navigation layout style')"
                    persistent-hint
                  >
                    <template #item="{ props, item }">
                      <VListItem v-bind="props">
                        <template #prepend
                          ><VIcon :icon="item.raw.icon"
                        /></template>
                        <VListItemSubtitle>{{
                          item.raw.description
                        }}</VListItemSubtitle>
                      </VListItem>
                    </template>
                  </VAutocomplete>
                </VCol>
                <VCol cols="12" md="6">
                  <VAutocomplete
                    v-model="appForm.skin"
                    :label="t.t('pages.settings_config.skin', 'Skin')"
                    :placeholder="t.t('pages.settings_config.select_skin', 'Select skin')"
                    prepend-inner-icon="mdi-palette-outline"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    clear-icon="mdi-close"
                    :items="skinOptions"
                    :rules="[requiredValidator]"
                    :hint="t.t('pages.settings_config.skin_hint', 'Choose the visual appearance theme')"
                    persistent-hint
                  >
                    <template #item="{ props, item }">
                      <VListItem v-bind="props">
                        <template #prepend
                          ><VIcon :icon="item.raw.icon"
                        /></template>
                        <VListItemSubtitle>{{
                          item.raw.description
                        }}</VListItemSubtitle>
                      </VListItem>
                    </template>
                  </VAutocomplete>
                </VCol>
              </VRow>

            </VCardText>

            <div
              class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0"
            >
              <VBtn
                variant="tonal"
                color="secondary"
                :disabled="pending"
                @click="resetForm"
              >
                {{ t.t('common.reset', 'Reset') }}
              </VBtn>
              <VBtn
                color="primary"
                min-width="100"
                :loading="pending"
                @click="handleSubmitApp"
              >
                <VIcon icon="mdi-content-save-outline" size="16" class="mr-2" />{{ t.t('common.save', 'Save') }}
              </VBtn>
            </div>
          </VCard>

          <!-- ── Font ───────────────────────────────────────────────── -->
          <VCard
            v-if="activeTab === 'font'"
            elevation="2"
            class="flex-1 rounded-2xl overflow-hidden flex flex-col"
            style="min-height: calc(100vh - 120px)"
          >
            <div
              class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 flex-shrink-0"
            >
              <div
                class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10"
              >
                <VIcon icon="mdi-alpha-t" size="20" color="primary" />
              </div>
              <div>
                <div class="text-base font-semibold">{{ t.t('pages.settings_config.font_settings', 'Font Settings') }}</div>
                <div class="text-xs text-gray-400 mt-0.5">
                  {{ t.t('pages.settings_config.font_settings_desc', 'Select the application display font') }}
                </div>
              </div>
            </div>

            <VCardText class="flex-1 overflow-y-auto px-6 pt-6 pb-4">
              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.typography', 'Typography') }}
              </p>
              <VRow>
                <VCol cols="12">
                  <VAutocomplete
                    v-model="selectedFontId"
                    :label="t.t('pages.settings_config.font', 'Font')"
                    prepend-inner-icon="mdi-alpha-t"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    clear-icon="mdi-close"
                    :items="fontData"
                    :rules="[requiredValidator]"
                    :hint="t.t('pages.settings_config.font_hint', 'This font will be applied across the application')"
                    persistent-hint
                  />
                </VCol>
              </VRow>
            </VCardText>

            <div
              class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0"
            >
              <VBtn
                color="primary"
                min-width="100"
                :loading="pending"
                @click="handleSubmitFont"
              >
                <VIcon icon="mdi-content-save-outline" size="16" class="mr-2" />{{ t.t('common.save', 'Save') }}
              </VBtn>
            </div>
          </VCard>

          <!-- ── Datetime ────────────────────────────────────────────── -->
          <VCard
            v-if="activeTab === 'datetime'"
            elevation="2"
            class="flex-1 rounded-2xl overflow-hidden flex flex-col"
            style="min-height: calc(100vh - 120px)"
          >
            <div
              class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 flex-shrink-0"
            >
              <div
                class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10"
              >
                <VIcon icon="mdi-calendar-edit-outline" size="20" color="primary" />
              </div>
              <div>
                <div class="text-base font-semibold">{{ t.t('pages.settings_config.datetime_format', 'Datetime Format') }}</div>
                <div class="text-xs text-gray-400 mt-0.5">
                  {{ t.t('pages.settings_config.datetime_format_desc', 'Select the date and time display format') }}
                </div>
              </div>
            </div>

            <VCardText class="flex-1 overflow-y-auto px-6 pt-6 pb-4">
              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.format', 'Format') }}
              </p>
              <VRow>
                <VCol cols="12">
                  <VAutocomplete
                    v-model="selectedDatetimeId"
                    :label="t.t('pages.settings_config.datetime_format', 'Datetime Format')"
                    prepend-inner-icon="mdi-calendar-edit-outline"
                    item-title="format"
                    item-value="id"
                    variant="outlined"
                    clear-icon="mdi-close"
                    :items="dateTimeData"
                    :rules="[requiredValidator]"
                    :hint="t.t('pages.settings_config.datetime_format_hint', 'This format will be used across the application')"
                    persistent-hint
                  />
                </VCol>
              </VRow>
            </VCardText>

            <div
              class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0"
            >
              <VBtn
                color="primary"
                min-width="100"
                :loading="pending"
                @click="handleSubmitDatetime"
              >
                <VIcon icon="mdi-content-save-outline" size="16" class="mr-2" />{{ t.t('common.save', 'Save') }}
              </VBtn>
            </div>
          </VCard>

          <!-- ── Root User ───────────────────────────────────────────── -->
          <VCard
            v-if="activeTab === 'root-user'"
            elevation="2"
            class="flex-1 rounded-2xl overflow-hidden flex flex-col"
            style="min-height: calc(100vh - 120px)"
          >
            <div
              class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 flex-shrink-0"
            >
              <div
                class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10"
              >
                <VIcon icon="mdi-shield-account-outline" size="20" color="primary" />
              </div>
              <div>
                <div class="text-base font-semibold">{{ t.t('pages.settings_config.root_user', 'Root User') }}</div>
                <div class="text-xs text-gray-400 mt-0.5">
                  {{ t.t('pages.settings_config.root_user_desc', 'Configure the root user for system access') }}
                </div>
              </div>
            </div>

            <VCardText class="flex-1 overflow-y-auto px-6 pt-6 pb-4">
              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.credentials', 'Credentials') }}
              </p>
              <VRow>
                <VCol cols="12">
                  <VTextField
                    v-model="rootUserForm.username"
                    :label="t.t('pages.settings_config.username', 'Username')"
                    :placeholder="t.t('pages.settings_config.enter_root_username', 'Enter root username')"
                    prepend-inner-icon="mdi-shield-account-outline"
                    variant="outlined"
                    :hint="t.t('pages.settings_config.root_user_hint', 'This user will have root-level system access')"
                    persistent-hint
                  />
                </VCol>
              </VRow>
            </VCardText>

            <div
              class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0"
            >
              <VBtn
                variant="tonal"
                color="secondary"
                :disabled="pending"
                @click="resetRootUserForm"
              >
                {{ t.t('common.reset', 'Reset') }}
              </VBtn>
              <VBtn
                color="primary"
                min-width="100"
                :loading="pending"
                @click="handleSubmitRootUser"
              >
                <VIcon icon="mdi-content-save-outline" size="16" class="mr-2" />{{ t.t('common.save', 'Save') }}
              </VBtn>
            </div>
          </VCard>

          <!-- ── Import Excluded Tables ─────────────────────────────── -->
          <VCard
            v-if="activeTab === 'import-excluded'"
            elevation="2"
            class="flex-1 rounded-2xl overflow-hidden flex flex-col"
            style="min-height: calc(100vh - 120px)"
          >
            <div
              class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 flex-shrink-0"
            >
              <div
                class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10"
              >
                <VIcon icon="mdi-table-off" size="20" color="primary" />
              </div>
              <div>
                <div class="text-base font-semibold">
                  {{ t.t('pages.settings_config.import_excluded_tables', 'Import Excluded Tables') }}
                </div>
                <div class="text-xs text-gray-400 mt-0.5">
                  {{ t.t('pages.settings_config.import_excluded_tables_desc', 'Transactional tables that will be skipped during import') }}
                </div>
              </div>
            </div>

            <VCardText class="flex-1 overflow-y-auto px-6 pt-6 pb-4">
              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.tables', 'Tables') }}
              </p>
              <VCombobox
                v-model="importExcludedTables"
                :label="t.t('pages.settings_config.excluded_tables', 'Excluded Tables')"
                :placeholder="t.t('pages.settings_config.type_table_name_hint', 'Type a table name and press Enter')"
                prepend-inner-icon="mdi-cancel"
                variant="outlined"
                multiple
                chips
                closable-chips
                clearable
                clear-icon="mdi-close"
                :hint="t.t('pages.settings_config.excluded_tables_hint', 'These tables will be skipped and not imported')"
                persistent-hint
              />
            </VCardText>

            <div
              class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0"
            >
              <VBtn
                variant="tonal"
                color="secondary"
                :disabled="pending"
                @click="resetImportExcludedTables"
              >
                {{ t.t('common.reset', 'Reset') }}
              </VBtn>
              <VBtn
                color="primary"
                min-width="100"
                :loading="pending"
                @click="handleSubmitImportExcludedTables"
              >
                <VIcon icon="mdi-content-save-outline" size="16" class="mr-2" />{{ t.t('common.save', 'Save') }}
              </VBtn>
            </div>
          </VCard>

          <!-- ── Import Order ────────────────────────────────────────── -->
          <VCard
            v-if="activeTab === 'import-order'"
            elevation="2"
            class="flex-1 rounded-2xl overflow-hidden flex flex-col"
            style="min-height: calc(100vh - 120px)"
          >
            <div
              class="flex items-center gap-3 px-6 py-5 border-b border-gray-100 flex-shrink-0"
            >
              <div
                class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10"
              >
                <VIcon icon="mdi-sort-ascending" size="20" color="primary" />
              </div>
              <div>
                <div class="text-base font-semibold">{{ t.t('pages.settings_config.import_order', 'Import Order') }}</div>
                <div class="text-xs text-gray-400 mt-0.5">
                  {{ t.t('pages.settings_config.import_order_desc', 'Table import order — parent tables must come before child tables') }}
                </div>
              </div>
            </div>

            <VCardText class="flex-1 overflow-y-auto px-6 pt-6 pb-4">
              <p
                class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-3"
              >
                {{ t.t('pages.settings_config.order', 'Order') }}
              </p>
              <VCombobox
                v-model="importOrder"
                :label="t.t('pages.settings_config.import_order', 'Import Order')"
                :placeholder="t.t('pages.settings_config.type_table_name_hint', 'Type a table name and press Enter')"
                prepend-inner-icon="mdi-format-list-numbered"
                variant="outlined"
                multiple
                chips
                closable-chips
                clearable
                clear-icon="mdi-close"
                :hint="t.t('pages.settings_config.import_order_hint', 'Tables are imported in this exact order (top to bottom)')"
                persistent-hint
              />
            </VCardText>

            <div
              class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0"
            >
              <VBtn
                variant="tonal"
                color="secondary"
                :disabled="pending"
                @click="resetImportOrder"
              >
                {{ t.t('common.reset', 'Reset') }}
              </VBtn>
              <VBtn
                color="primary"
                min-width="100"
                :loading="pending"
                @click="handleSubmitImportOrder"
              >
                <VIcon icon="mdi-content-save-outline" size="16" class="mr-2" />{{ t.t('common.save', 'Save') }}
              </VBtn>
            </div>
          </VCard>
        </VCol>
      </VRow>
    </VForm>
  </div>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import useSnackbar from "@/composables/useSnackbar";
import axiosInstance from "@/utils/axiosInstance";
import { onMounted, ref, computed } from "vue";
import { useTranslateStore } from "@/stores/translate";
import { useSystemConfigStore } from "@/stores/config";

const t = useTranslateStore();
const systemConfig = useSystemConfigStore();
const { trigger } = useSnackbar();
const dialogRef = ref();
const form = ref(null);
const loading = ref(false);
const pending = ref(false);

// ── Sidebar tabs ──────────────────────────────────────────────────────────────
const activeTab = ref("general");
const tabs = computed(() => [
  { key: "general", label: t.t('pages.settings_config.tab_general', 'General'), icon: "mdi-cog-outline" },
  { key: "font", label: t.t('pages.settings_config.tab_font', 'Font'), icon: "mdi-alpha-t" },
  { key: "datetime", label: t.t('pages.settings_config.tab_datetime', 'Datetime'), icon: "mdi-calendar-edit-outline" },
  { key: "root-user", label: t.t('pages.settings_config.tab_root_user', 'Root User'), icon: "mdi-shield-account-outline" },
  {
    key: "import-excluded",
    label: t.t('pages.settings_config.tab_import_excluded', 'Import Excluded'),
    icon: "mdi-table-off",
  },
  { key: "import-order", label: t.t('pages.settings_config.tab_import_order', 'Import Order'), icon: "mdi-sort-ascending" },
]);

// ── App config ────────────────────────────────────────────────────────────────
const appForm = ref({ appName: null, layout: null, skin: null });
const originalForm = ref({ appName: null, layout: null, skin: null });

// ── Datetime ──────────────────────────────────────────────────────────────────
const selectedDatetimeId = ref(null);
const dateTimeData = ref([]);

// ── Font ──────────────────────────────────────────────────────────────────────
const selectedFontId = ref(null);
const fontData = ref([]);

// ── Root user ─────────────────────────────────────────────────────────────────
const rootUserForm = ref({ username: "" });
const originalRootUserForm = ref({ username: "" });

// ── Import Config ─────────────────────────────────────────────────────────────
const importExcludedTables = ref([]);
const originalImportExcludedTables = ref([]);
const importOrder = ref([]);
const originalImportOrder = ref([]);

// ── Static options ────────────────────────────────────────────────────────────
const layoutOptions = computed(() => [
  {
    id: "vertical",
    name: t.t('pages.settings_config.layout_vertical', 'Vertical Layout'),
    description: t.t('pages.settings_config.layout_vertical_desc', 'Side navigation menu'),
    icon: "mdi-page-layout-sidebar-left",
  },
  {
    id: "horizontal",
    name: t.t('pages.settings_config.layout_horizontal', 'Horizontal Layout'),
    description: t.t('pages.settings_config.layout_horizontal_desc', 'Top navigation menu'),
    icon: "mdi-page-layout-header",
  },
]);

const skinOptions = computed(() => [
  {
    id: "default",
    name: t.t('pages.settings_config.skin_default', 'Default Theme'),
    description: t.t('pages.settings_config.skin_default_desc', 'Clean and modern appearance'),
    icon: "mdi-palette-outline",
  },
  {
    id: "bordered",
    name: t.t('pages.settings_config.skin_bordered', 'Bordered Theme'),
    description: t.t('pages.settings_config.skin_bordered_desc', 'Defined borders and sections'),
    icon: "mdi-border-all",
  },
]);

// ── Confirm helper ────────────────────────────────────────────────────────────
const confirm = async () => {
  return dialogRef.value.show({
    title: t.t('common.confirm', 'Confirm'),
    message: t.t('pages.settings_config.confirm_save_changes', 'Are you sure you want to save these changes?'),
    type: "primary",
  });
};

// ── Fetch ─────────────────────────────────────────────────────────────────────
const getData = async () => {
  loading.value = true;
  try {
    const res = await axiosInstance.get("/config");
    const d = res.data?.data ?? {};

    // ── app
    appForm.value.appName = d.app_config?.app_name ?? null;
    appForm.value.layout = d.app_config?.layout ?? null;
    appForm.value.skin = d.app_config?.skin ?? null;
    originalForm.value = { ...appForm.value };

    // ── datetime
    selectedDatetimeId.value = d.datetime_format?.active ?? null;
    dateTimeData.value = d.datetime_format?.formats ?? [];

    // ── font
    selectedFontId.value = d.font?.active ?? null;
    fontData.value = d.font?.fonts ?? [];

    // ── root user
    const rootUser = d.root_user ?? {};
    rootUserForm.value = { username: rootUser.username ?? "" };
    originalRootUserForm.value = { ...rootUserForm.value };

    // ── import excluded tables
    importExcludedTables.value = d.import_excluded_tables ?? [];
    originalImportExcludedTables.value = [...importExcludedTables.value];

    // ── import order
    importOrder.value = d.import_order ?? [];
    originalImportOrder.value = [...importOrder.value];
  } finally {
    loading.value = false;
  }
};

// ── Submit handlers ───────────────────────────────────────────────────────────
const handleSubmitApp = async () => {
  if (!(await confirm())) return;
  const isValid = await form.value?.validate();
  if (!isValid.valid) return;
  pending.value = true;
  try {
    await axiosInstance.put("/config/app-config", {
      app_name: appForm.value.appName,
      layout: appForm.value.layout,
      skin: appForm.value.skin,
    });
    trigger(t.t('pages.settings_config.msg_settings_updated', 'Settings updated successfully'), "success");
    getData();
    await systemConfig.getConfig();
  } finally {
    pending.value = false;
  }
};

const handleSubmitDatetime = async () => {
  if (!(await confirm())) return;
  pending.value = true;
  try {
    await axiosInstance.put("/config/app-datetime", {
      active: +selectedDatetimeId.value,
    });
    trigger(t.t('pages.settings_config.msg_datetime_updated', 'Datetime format updated successfully'), "success");
    getData();
  } finally {
    pending.value = false;
  }
};

const handleSubmitFont = async () => {
  if (!(await confirm())) return;
  pending.value = true;
  try {
    await axiosInstance.put("/config/app-font", {
      active: +selectedFontId.value,
    });
    trigger(t.t('pages.settings_config.msg_font_updated', 'Font updated successfully'), "success");
    getData();
  } finally {
    pending.value = false;
  }
};

const handleSubmitRootUser = async () => {
  if (!(await confirm())) return;
  const isValid = await form.value?.validate();
  if (!isValid.valid) return;

  if (rootUserForm.value.username === originalRootUserForm.value.username) {
    trigger(t.t('pages.settings_config.msg_no_changes', 'No changes to save'), "info");
    return;
  }

  pending.value = true;
  try {
    await axiosInstance.put("/config/root-user", {
      username: rootUserForm.value.username,
    });
    trigger(t.t('pages.settings_config.msg_root_user_updated', 'Root user updated successfully'), "success");
    getData();
  } finally {
    pending.value = false;
  }
};

const handleSubmitImportExcludedTables = async () => {
  if (!(await confirm())) return;
  pending.value = true;
  try {
    await axiosInstance.put("/config/import-excluded-tables", {
      tables: importExcludedTables.value,
    });
    trigger(t.t('pages.settings_config.msg_import_excluded_updated', 'Import excluded tables updated successfully'), "success");
    getData();
  } finally {
    pending.value = false;
  }
};

const handleSubmitImportOrder = async () => {
  if (!(await confirm())) return;
  pending.value = true;
  try {
    await axiosInstance.put("/config/import-order", {
      tables: importOrder.value,
    });
    trigger(t.t('pages.settings_config.msg_import_order_updated', 'Import order updated successfully'), "success");
    getData();
  } finally {
    pending.value = false;
  }
};

// ── Resets ────────────────────────────────────────────────────────────────────
const resetForm = () => {
  appForm.value = { ...originalForm.value };
  form.value?.resetValidation();
};

const resetRootUserForm = () => {
  rootUserForm.value = { ...originalRootUserForm.value };
  form.value?.resetValidation();
};

const resetImportExcludedTables = () => {
  importExcludedTables.value = [...originalImportExcludedTables.value];
};

const resetImportOrder = () => {
  importOrder.value = [...originalImportOrder.value];
};

onMounted(() => {
  getData();
});
</script>
