<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VRow style="min-height: calc(100vh - 220px)">
      <!-- ═══════════════════════════ LANGUAGES ═══════════════════════════ -->
      <VCol cols="12" md="4" lg="3" class="d-flex flex-column">
        <VCard
          elevation="2"
          class="flex-grow-1 rounded-lg overflow-hidden d-flex flex-column"
        >
          <div class="d-flex align-center gap-3 px-5 py-4 border-b">
            <VAvatar size="36" rounded="sm" variant="tonal" color="primary">
              <VIcon icon="mdi-translate" size="18" />
            </VAvatar>
            <div class="flex-grow-1" style="min-width: 0">
              <div class="text-sm font-weight-semibold">
                {{
                  t.t("pages.settings_translate.languages_heading", "Languages")
                }}
              </div>
              <div class="text-xs text-medium-emphasis">
                {{
                  t.t(
                    "pages.settings_translate.languages_subheading",
                    "Default language list",
                  )
                }}
              </div>
            </div>
            <VBtn v-tooltip="t.t('pages.settings_translate.add_language', 'Add language')"
              icon
              variant="text"
              color="primary"
              size="small"
              @click="dialogCreateLanguage = true"
            >
              <VIcon icon="mdi-plus" size="18" />
            </VBtn>
          </div>

          <div class="flex-grow-1 overflow-y-auto min-h-0">
            <div v-if="loadingLanguages" class="pa-4 d-flex flex-column gap-2">
              <VSkeletonLoader
                v-for="i in 4"
                :key="i"
                type="list-item-avatar"
              />
            </div>

            <VList v-else nav density="compact" class="py-2 px-2">
              <VListItem
                v-for="lang in languages"
                :key="lang.id"
                :active="selectedLanguageId === lang.id"
                active-color="primary"
                rounded="lg"
                class="mb-1"
                @click="selectLanguage(lang)"
              >
                <template #prepend>
                  <VAvatar size="28" rounded="0" class="mr-2">
                    <VImg :src="`${fileUrl}${lang.flag}`" v-if="lang.flag" />
                    <VIcon icon="mdi-translate" v-else />
                  </VAvatar>
                </template>
                <VListItemTitle class="text-sm font-weight-medium">{{
                  lang.title
                }}</VListItemTitle>
                <VListItemSubtitle class="text-xs">
                  {{ lang.code }} · {{ lang.translations_count ?? 0 }}
                  {{
                    t.t("pages.settings_translate.keys_count_suffix", "keys")
                  }}
                </VListItemSubtitle>
                <template #append>
                  <div class="d-flex align-center gap-1">
                    <VChip
                      size="x-small"
                      :color="lang.is_active ? 'success' : 'error'"
                      variant="tonal"
                    >
                      {{
                        lang.is_active
                          ? t.t("common.active", "Active")
                          : t.t("common.inactive", "Inactive")
                      }}
                    </VChip>
                    <VBtn v-tooltip="t.t('common.more_actions', 'More actions')"
                      icon
                      variant="text"
                      size="x-small"
                      color="medium-emphasis"
                      @click.stop
                    >
                      <VIcon icon="mdi-dots-vertical" size="16" />
                      <VMenu activator="parent">
                        <VList density="compact">
                          <VListItem link @click="editLanguage(lang)">
                            <template #prepend
                              ><VIcon icon="mdi-pencil-outline" size="16"
                            /></template>
                            <VListItemTitle>{{
                              t.t("common.edit", "Edit")
                            }}</VListItemTitle>
                          </VListItem>
                          <VListItem
                            link
                            :disabled="togglingLanguageId === lang.id"
                            @click="toggleLanguage(lang)"
                          >
                            <template #prepend>
                              <VIcon
                                :icon="
                                  lang.is_active
                                    ? 'mdi-toggle-switch-outline'
                                    : 'mdi-toggle-switch-off-outline'
                                "
                                size="16"
                              />
                            </template>
                            <VListItemTitle>{{
                              lang.is_active
                                ? t.t(
                                    "pages.settings_translate.deactivate",
                                    "Deactivate",
                                  )
                                : t.t(
                                    "pages.settings_translate.activate",
                                    "Activate",
                                  )
                            }}</VListItemTitle>
                          </VListItem>
                          <VListItem
                            link
                            class="text-error"
                            @click="deleteLanguage(lang)"
                          >
                            <template #prepend
                              ><VIcon icon="mdi-trash-can-outline" size="16"
                            /></template>
                            <VListItemTitle>{{
                              t.t("common.delete", "Delete")
                            }}</VListItemTitle>
                          </VListItem>
                        </VList>
                      </VMenu>
                    </VBtn>
                  </div>
                </template>
              </VListItem>

              <div
                v-if="!languages.length"
                class="text-center py-10 text-medium-emphasis text-sm"
              >
                {{
                  t.t(
                    "pages.settings_translate.no_languages_found",
                    "No languages found.",
                  )
                }}
              </div>
            </VList>
          </div>
        </VCard>
      </VCol>

      <!-- ═══════════════════════════ TRANSLATIONS ═══════════════════════════ -->
      <VCol cols="12" md="8" lg="9" class="d-flex flex-column">
        <VCard
          elevation="2"
          class="flex-grow-1 rounded-lg overflow-hidden d-flex flex-column"
        >
          <template v-if="!selectedLanguageId">
            <div
              class="flex-grow-1 d-flex flex-column align-center justify-center text-medium-emphasis py-16"
            >
              <VIcon icon="mdi-translate" size="40" class="mb-3" />
              <p class="text-sm">
                {{
                  t.t(
                    "pages.settings_translate.select_language_prompt",
                    "Select a language to manage its translation keys",
                  )
                }}
              </p>
            </div>
          </template>

          <template v-else>
            <div class="d-flex align-center gap-3 px-6 py-5 border-b">
              <VAvatar size="40" rounded="sm" variant="tonal" color="primary">
                <VImg
                  :src="`${fileUrl}${selectedLanguage?.flag}`"
                  v-if="selectedLanguage?.flag"
                />
                <VIcon icon="mdi-translate" v-else />
              </VAvatar>
              <div style="min-width: 0">
                <div class="text-base font-weight-semibold text-truncate">
                  {{ selectedLanguage?.title }}
                  {{
                    t.t(
                      "pages.settings_translate.translations_label",
                      "translations",
                    )
                  }}
                </div>
                <div class="text-xs text-medium-emphasis mt-1">
                  {{
                    t.t(
                      "pages.settings_translate.key_value_pairs_for",
                      "Key / value pairs for",
                    )
                  }}
                  "{{ selectedLanguage?.code }}"
                </div>
              </div>
              <div class="ml-auto d-flex align-center gap-2 toolbar-actions">
                <VBtn v-tooltip="t.t('pages.settings_translate.global_key', 'Global Key')" icon rounded="sm" variant="tonal" color="info" @click="dialogGlobalKey = true">
                  <VIcon icon="mdi-earth" />
                </VBtn>
                <VBtn v-tooltip="t.t('common.import', 'Import')" icon rounded="sm" variant="tonal" color="warning" @click="dialogImportTranslation = true">
                  <VIcon icon="mdi-file-upload-outline" />
                </VBtn>
                <VBtn v-tooltip="t.t('pages.settings_translate.import_json', 'Import JSON')" icon rounded="sm" variant="tonal" color="warning" @click="dialogImportJson = true">
                  <VIcon icon="mdi-code-braces" />
                </VBtn>
                <VBtn v-tooltip="t.t('common.export', 'Export')" icon rounded="sm" variant="tonal" color="success" @click="dialogExportTranslation = true">
                  <VIcon icon="mdi-file-download-outline" />
                </VBtn>
                <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loadingTranslations" @click="fetchTranslations">
                  <VIcon icon="mdi-refresh" />
                </VBtn>
                <ListViewToggle v-model="listView" />
              </div>
            </div>

            <VCardText class="px-6 py-4 border-b">
              <VTextField
                v-model="translationSearch"
                :placeholder="
                  t.t(
                    'pages.settings_translate.search_translations_placeholder',
                    'Search key or value…',
                  )
                "
                prepend-inner-icon="mdi-magnify"
                clearable
                clear-icon="mdi-close"
                hide-details
              />
            </VCardText>

            <ListTable
              :grid="listView === 'grid'"
              v-model:items-per-page="transPerPage"
              v-model:page="transPage"
              :items-length="transTotal"
              :headers="translatedTransHeaders"
              :items="translations"
              :loading="loadingTranslations"
              fixed-header
              show-current-page
              :items-per-page-options="[10, 20, 50, 100]"
              hover
              @update:page="handleTransPageChange"
              @update:items-per-page="handleTransPerPageChange"
              class="text-no-wrap"
            >
              <template #item.key="{ item }">
                <code class="text-sm text-primary text-break">{{
                  item.key
                }}</code>
              </template>
              <template #item.value="{ item }">
                <div class="text-sm text-truncate" style="max-width: 320px">
                  {{ item.value }}
                </div>
              </template>
              <template #item.actions="{ item }">
                <div class="d-flex gap-1">
                  <VBtn v-tooltip="t.t('common.edit', 'Edit')"
                    icon
                    variant="text"
                    color="primary"
                    size="small"
                    @click="editTranslation(item)"
                  >
                    <VIcon icon="mdi-pencil-outline" size="18" />
                  </VBtn>
                  <VBtn v-tooltip="t.t('common.delete', 'Delete')"
                    icon
                    variant="text"
                    color="error"
                    size="small"
                    :loading="deletingTranslationId === item.id"
                    @click="deleteTranslation(item)"
                  >
                    <VIcon icon="mdi-trash-can-outline" size="18" />
                  </VBtn>
                </div>
              </template>
            </ListTable>
          </template>
        </VCard>
      </VCol>
    </VRow>

    <!-- Dialogs -->
    <CreateLanguageDialog
      v-model="dialogCreateLanguage"
      :languages="languages"
      :refetch-list="fetchLanguages"
    />
    <UpdateLanguageDialog
      v-model="dialogUpdateLanguage"
      :language="editingLanguage"
      :refetch-list="fetchLanguages"
    />
    <CreateTranslationDialog
      v-model="dialogCreateTranslation"
      :language-id="selectedLanguageId"
      :refetch-list="fetchTranslations"
    />
    <UpdateTranslationDialog
      v-model="dialogUpdateTranslation"
      :language-id="selectedLanguageId"
      :translation="editingTranslation"
      :refetch-list="fetchTranslations"
    />
    <ImportTranslationDialog
      v-model="dialogImportTranslation"
      :refetch-list="fetchAll"
    />
    <ImportJsonTranslationDialog
      v-model="dialogImportJson"
      :refetch-list="fetchAll"
    />
    <ExportTranslationDialog
      v-model="dialogExportTranslation"
      :languages="languages"
    />
    <GlobalKeyDialog
      v-model="dialogGlobalKey"
      :languages="languages"
      :refetch-list="fetchAll"
    />
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import { computed, onMounted, ref, watch } from "vue";

import axiosInstance from "@/utils/axiosInstance";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import CreateLanguageDialog from "@/components/customs/translate/CreateLanguageDialog.vue";
import UpdateLanguageDialog from "@/components/customs/translate/UpdateLanguageDialog.vue";
import CreateTranslationDialog from "@/components/customs/translate/CreateTranslationDialog.vue";
import UpdateTranslationDialog from "@/components/customs/translate/UpdateTranslationDialog.vue";
import ImportTranslationDialog from "@/components/customs/translate/ImportTranslationDialog.vue";
import ImportJsonTranslationDialog from "@/components/customs/translate/ImportJsonTranslationDialog.vue";
import ExportTranslationDialog from "@/components/customs/translate/ExportTranslationDialog.vue";
import GlobalKeyDialog from "@/components/customs/translate/GlobalKeyDialog.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
const listView = useListView();
const { trigger } = useSnackbar();
const fileUrl = import.meta.env.VITE_FILE_URL;
const dialogRef = ref();

// ═════════════════════════════════════════════════════════════════════
// LANGUAGES
// ═════════════════════════════════════════════════════════════════════
const loadingLanguages = ref(false);
const languages = ref([]);
const languageSearch = ref("");
const languageStatusFilter = ref(null);
const selectedLanguageId = ref(null);
const selectedLanguage = computed(
  () => languages.value.find((l) => l.id === selectedLanguageId.value) ?? null,
);
const togglingLanguageId = ref(null);

const dialogCreateLanguage = ref(false);
const dialogUpdateLanguage = ref(false);
const editingLanguage = ref(null);

const fetchLanguages = async () => {
  loadingLanguages.value = true;
  try {
    const params = new URLSearchParams({ per_page: 100 });
    if (languageSearch.value) params.append("keyword", languageSearch.value);
    if (languageStatusFilter.value !== null)
      params.append("is_active", languageStatusFilter.value);

    const res = await axiosInstance.get(`/setting/language?${params}`);
    languages.value = res.data.data ?? [];

    if (
      selectedLanguageId.value &&
      !languages.value.some((l) => l.id === selectedLanguageId.value)
    ) {
      selectedLanguageId.value = null;
    }
    if (!selectedLanguageId.value && languages.value.length) {
      selectLanguage(languages.value[0]);
    }
  } catch (err) {
    console.error("Error fetching languages:", err);
  } finally {
    loadingLanguages.value = false;
  }
};

const selectLanguage = (lang) => {
  selectedLanguageId.value = lang.id;
  transPage.value = 1;
  fetchTranslations();
};

const editLanguage = (lang) => {
  editingLanguage.value = lang;
  dialogUpdateLanguage.value = true;
};

const toggleLanguage = async (lang) => {
  const confirmed = await dialogRef.value.show({
    title: t.t("common.confirm", "Confirm"),
    message: lang.is_active
      ? t.t(
          "pages.settings_translate.confirm_deactivate_language",
          "Are you sure you want to deactivate this language?",
        )
      : t.t(
          "pages.settings_translate.confirm_activate_language",
          "Are you sure you want to activate this language?",
        ),
    type: "warning",
  });
  if (!confirmed) return;

  togglingLanguageId.value = lang.id;
  try {
    await axiosInstance.patch(`/setting/language/${lang.id}/toggle`);
    lang.is_active = !lang.is_active;
    trigger(t.t("common.updated", "Updated successfully"));
  } catch (err) {
    console.error("Error toggling language:", err);
  } finally {
    togglingLanguageId.value = null;
  }
};

const deleteLanguage = async (lang) => {
  const confirmed = await dialogRef.value.show({
    title: t.t("common.confirm", "Confirm"),
    message: t.t(
      "pages.settings_translate.confirm_delete_message",
      "Are you sure?",
    ),
    type: "danger",
  });
  if (!confirmed) return;

  try {
    await axiosInstance.delete(`/setting/language/${lang.id}`);
    trigger(t.t("common.deleted", "Deleted successfully"));
    if (selectedLanguageId.value === lang.id) selectedLanguageId.value = null;
    fetchLanguages();
  } catch (err) {
    console.error("Error deleting language:", err);
  }
};

// ═════════════════════════════════════════════════════════════════════
// TRANSLATIONS
// ═════════════════════════════════════════════════════════════════════
const translatedTransHeaders = computed(() => [
  {
    title: t.t("pages.settings_translate.key", "Key"),
    key: "key",
    sortable: false,
    minWidth: "220px",
  },
  {
    title: t.t("pages.settings_translate.value", "Value"),
    key: "value",
    sortable: false,
    minWidth: "260px",
  },
  { title: "", key: "actions", sortable: false, width: "100px" },
]);

const loadingTranslations = ref(false);
const translations = ref([]);
const translationSearch = ref("");
const transPerPage = ref(20);
const transPage = ref(1);
const transTotal = ref(0);

const dialogCreateTranslation = ref(false);
const dialogUpdateTranslation = ref(false);
const editingTranslation = ref(null);
const dialogImportTranslation = ref(false);
const dialogImportJson = ref(false);
const dialogExportTranslation = ref(false);
const dialogGlobalKey = ref(false);
const deletingTranslationId = ref(null);

const fetchTranslations = async () => {
  if (!selectedLanguageId.value) return;
  loadingTranslations.value = true;
  try {
    const params = new URLSearchParams({
      per_page: transPerPage.value,
      page: transPage.value,
    });
    if (translationSearch.value)
      params.append("keyword", translationSearch.value);

    const res = await axiosInstance.get(
      `/setting/language/${selectedLanguageId.value}/translation?${params}`,
    );
    translations.value = res.data.data ?? [];
    transTotal.value = res.data.meta.total;
  } catch (err) {
    console.error("Error fetching translations:", err);
  } finally {
    loadingTranslations.value = false;
  }
};

// Refreshes both panels — used after operations (import/global key) that can
// touch languages' key counts as well as the currently open translation list.
const fetchAll = () => {
  fetchLanguages();
  fetchTranslations();
};

const editTranslation = (item) => {
  editingTranslation.value = item;
  dialogUpdateTranslation.value = true;
};

const deleteTranslation = async (item) => {
  const confirmed = await dialogRef.value.show({
    title: t.t("common.confirm", "Confirm"),
    message: t.t(
      "pages.settings_translate.confirm_delete_message",
      "Are you sure?",
    ),
    type: "danger",
  });
  if (!confirmed) return;

  deletingTranslationId.value = item.id;
  try {
    await axiosInstance.delete(`/setting/translation/${item.id}`);
    trigger(t.t("common.deleted", "Deleted successfully"));
    fetchTranslations();
  } catch (err) {
    console.error("Error deleting translation:", err);
  } finally {
    deletingTranslationId.value = null;
  }
};

const handleTransPageChange = (v) => {
  transPage.value = v;
  fetchTranslations();
};
const handleTransPerPageChange = (v) => {
  transPerPage.value = v;
  transPage.value = 1;
  fetchTranslations();
};

// ═════════════════════════════════════════════════════════════════════
// DEBOUNCE & WATCHERS
// ═════════════════════════════════════════════════════════════════════
const debounce = (fn, ms) => {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), ms);
  };
};
const debouncedFetchLanguages = debounce(fetchLanguages, 400);
const debouncedFetchTranslations = debounce(() => {
  transPage.value = 1;
  fetchTranslations();
}, 400);

watch([languageSearch, languageStatusFilter], debouncedFetchLanguages);
watch(translationSearch, debouncedFetchTranslations);

onMounted(() => {
  fetchLanguages();
});
</script>
