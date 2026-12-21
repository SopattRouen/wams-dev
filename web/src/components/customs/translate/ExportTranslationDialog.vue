<template>
  <VDialog v-model="isOpen" max-width="500" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.export_translations", "Export Translations") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <div class="d-flex align-center mb-3">
          <VCheckbox
            v-model="exportAll"
            :label="t.t('pages.settings_translate.export_all', 'Export all languages')"
            hide-details
          />
        </div>
        <VExpandTransition>
          <div v-if="!exportAll">
            <div class="text-subtitle-2 mb-2">
              {{ t.t("pages.settings_translate.select_languages", "Select Languages") }}
            </div>
            <VRow dense>
              <VCol v-for="lang in languages" :key="lang.id" cols="12" sm="6">
                <VCheckbox
                  v-model="selectedIds"
                  :value="lang.id"
                  density="compact"
                  hide-details
                >
                  <template #label>
                    <div class="d-flex align-center gap-2">
                      <VAvatar size="18" rounded="0">
                        <VImg :src="`${fileUrl}${lang?.flag}`" v-if="lang.flag" />
                        <VIcon icon="mdi-translate" size="12" v-else />
                      </VAvatar>
                      <span>{{ lang.title }} ({{ lang.code }})</span>
                      <VChip size="x-small" color="info" variant="tonal" label class="ml-1">{{
                        lang.translations_count
                      }}</VChip>
                    </div>
                  </template>
                </VCheckbox>
              </VCol>
            </VRow>
          </div>
        </VExpandTransition>
      </VCardText>
      <VDivider />
      <VCardActions class="pa-4">
        <VSpacer />
        <VBtn variant="outlined" color="secondary" @click="close">{{
          t.t("common.cancel", "Cancel")
        }}</VBtn>
        <VBtn
          color="success"
          prepend-icon="mdi-file-download-outline"
          :loading="exporting"
          :disabled="!exportAll && selectedIds.length === 0"
          @click="submit"
          >{{ t.t("common.export", "Export") }}</VBtn
        >
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import axiosInstance from "@/utils/axiosInstance";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const fileUrl = import.meta.env.VITE_FILE_URL;

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  languages: { type: Array, default: () => [] },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const exportAll = ref(true);
const selectedIds = ref([]);
const exporting = ref(false);

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    exportAll.value = true;
    selectedIds.value = [];
  },
);

const close = () => {
  isOpen.value = false;
};

const submit = async () => {
  exporting.value = true;
  try {
    const params = new URLSearchParams();
    if (!exportAll.value && selectedIds.value.length > 0) {
      selectedIds.value.forEach((id) => params.append("languages[]", id));
    }

    const res = await axiosInstance.get(
      `/setting/translation/export?${params.toString()}`,
      { responseType: "blob" },
    );

    const contentDisposition = res.headers["content-disposition"];
    let fileName = "translations.xlsx";
    if (contentDisposition) {
      const match = contentDisposition.match(/filename="?([^";\n]+)"?/);
      if (match) fileName = match[1];
    }

    const url = window.URL.createObjectURL(new Blob([res.data]));
    const link = document.createElement("a");
    link.href = url;
    link.setAttribute("download", fileName);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);

    trigger(t.t("pages.settings_translate.export_success", "Translations exported successfully"));
    isOpen.value = false;
  } catch (error) {
    console.error("Error exporting translations:", error);
    trigger(
      error.response?.data?.error ||
        t.t("pages.settings_translate.export_failed", "Failed to export translations"),
      "error",
    );
  } finally {
    exporting.value = false;
  }
};
</script>
