<template>
  <VDialog v-model="isOpen" max-width="550" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.import_translations", "Import Translations") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <NoticeAlert color="info" class="mb-4" compact>
          <div
            class="text-body-2"
            v-html="t.t('pages.settings_translate.import_hint', 'Upload an Excel file (.xlsx) with columns for key and translation values to bulk import translations.')"
          ></div>
        </NoticeAlert>
        <div
          class="import-upload-area"
          :class="{ 'has-error': errors.file }"
          @click="triggerInput"
          @dragover.prevent
          @drop.prevent="handleDrop"
        >
          <template v-if="file">
            <div class="d-flex align-center gap-3 pa-4">
              <VIcon icon="mdi-file-excel-outline" size="36" color="success" />
              <div class="flex-grow-1">
                <div class="text-body-1 font-weight-medium text-truncate">
                  {{ file.name }}
                </div>
                <div class="text-caption text-medium-emphasis">
                  {{ formatFileSize(file.size) }}
                </div>
              </div>
              <VBtn v-tooltip="t.t('common.remove', 'Remove')"
                icon
                size="small"
                color="error"
                variant="tonal"
                @click.stop="removeFile"
                ><VIcon icon="mdi-close" size="16"
              /></VBtn>
            </div>
          </template>
          <template v-else>
            <div
              class="d-flex flex-column align-center justify-center pa-6"
              style="min-height: 120px"
            >
              <VIcon
                icon="mdi-file-upload-outline"
                size="40"
                color="warning"
                class="mb-2"
              />
              <div class="text-body-1 font-weight-medium">
                {{ t.t("pages.settings_translate.import_upload_text", "Click to upload or drag and drop") }}
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ t.t("pages.settings_translate.import_upload_hint", "XLSX or XLS files only") }}
              </div>
            </div>
          </template>
          <input
            ref="inputRef"
            type="file"
            accept=".xlsx,.xls"
            hidden
            @change="handleSelect"
          />
        </div>
        <div v-if="errors.file" class="text-error text-caption mt-1">
          {{ Array.isArray(errors.file) ? errors.file[0] : errors.file }}
        </div>
        <NoticeAlert
          v-if="importResult"
          color="success"
          class="mt-4"
          compact
          ><div class="text-body-2">{{ importResult }}</div></NoticeAlert
        >
      </VCardText>
      <VDivider />
      <VCardActions class="pa-4">
        <VBtn
          variant="text"
          color="success"
          prepend-icon="mdi-file-download-outline"
          @click="downloadTemplate"
          :loading="downloading"
          >{{ t.t("pages.settings_translate.download_template", "Download Template") }}</VBtn
        >
        <VSpacer />
        <VBtn variant="outlined" color="secondary" @click="close">{{
          t.t("common.cancel", "Cancel")
        }}</VBtn>
        <VBtn
          color="primary"
          :loading="submitting"
          :disabled="!file"
          @click="submit"
          >{{ t.t("common.import", "Import") }}</VBtn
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

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  refetchList: { type: Function, required: true },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const inputRef = ref(null);
const file = ref(null);
const errors = ref({});
const importResult = ref(null);
const submitting = ref(false);
const downloading = ref(false);

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    file.value = null;
    errors.value = {};
    importResult.value = null;
  },
);

const close = () => {
  isOpen.value = false;
};

const formatFileSize = (bytes) => {
  if (bytes < 1024) return bytes + " B";
  if (bytes < 1048576) return (bytes / 1024).toFixed(1) + " KB";
  return (bytes / 1048576).toFixed(1) + " MB";
};

const triggerInput = () => inputRef.value?.click();

const handleSelect = (e) => {
  const selected = e.target.files?.[0];
  if (selected) {
    file.value = selected;
    importResult.value = null;
  }
  if (inputRef.value) inputRef.value.value = "";
};

const handleDrop = (e) => {
  const dropped = e.dataTransfer.files?.[0];
  if (dropped) {
    file.value = dropped;
    importResult.value = null;
  }
};

const removeFile = () => {
  file.value = null;
  importResult.value = null;
  if (inputRef.value) inputRef.value.value = "";
};

const downloadTemplate = async () => {
  downloading.value = true;
  try {
    const res = await axiosInstance.get("/setting/translation/export", {
      responseType: "blob",
    });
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
  } catch (error) {
    console.error("Error downloading template:", error);
  } finally {
    downloading.value = false;
  }
};

const submit = async () => {
  if (!file.value) return;
  errors.value = {};
  importResult.value = null;
  submitting.value = true;

  try {
    const formData = new FormData();
    formData.append("file", file.value);

    const res = await axiosInstance.post("/setting/translation/import", formData, {
      headers: { "Content-Type": "multipart/form-data" },
    });

    importResult.value = res.data.message;
    trigger(res.data.message);
    props.refetchList();
    isOpen.value = false;
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {};
      if (error.response.data.error) errors.value.file = [error.response.data.error];
    } else {
      errors.value.file = [
        error.response?.data?.error ||
          t.t("pages.settings_translate.import_failed", "Import failed"),
      ];
    }
    console.error("Error importing translations:", error);
  } finally {
    submitting.value = false;
    if (inputRef.value) inputRef.value.value = "";
  }
};
</script>

<style scoped>
.import-upload-area {
  border: 2px dashed rgba(var(--v-border-color), 0.4);
  border-radius: 8px;
  cursor: pointer;
  transition: border-color 0.2s;
  overflow: hidden;
}
.import-upload-area:hover {
  border-color: rgb(var(--v-theme-primary));
}
.import-upload-area.has-error {
  border-color: rgb(var(--v-theme-error));
}
</style>
