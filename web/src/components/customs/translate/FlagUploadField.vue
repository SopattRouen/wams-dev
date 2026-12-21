<template>
  <div>
    <label class="text-body-2 font-weight-medium d-block mb-1">{{ displayLabel }}</label>
    <div
      class="flag-upload-area"
      :class="{ 'has-error': error }"
      @click="triggerInput"
      @dragover.prevent
      @drop.prevent="handleDrop"
    >
      <template v-if="preview">
        <div class="flag-preview">
          <VImg :src="preview" max-height="120" max-width="200" contain />
          <VBtn v-tooltip="t.t('common.remove', 'Remove')"
            icon
            size="x-small"
            color="error"
            variant="tonal"
            class="flag-remove-btn"
            @click.stop="removeFile"
            ><VIcon icon="mdi-close" size="14"
          /></VBtn>
        </div>
      </template>
      <template v-else>
        <div
          class="d-flex flex-column align-center justify-center pa-6"
          style="min-height: 140px"
        >
          <VIcon
            icon="mdi-cloud-upload-outline"
            size="40"
            color="primary"
            class="mb-2"
          />
          <div class="text-body-1 font-weight-medium">
            {{ t.t("pages.settings_translate.flag_upload_text", "Click to upload or drag and drop") }}
          </div>
          <div class="text-caption text-medium-emphasis">
            {{ t.t("pages.settings_translate.flag_upload_hint", "PNG, JPG, SVG or WEBP") }}
          </div>
        </div>
      </template>
      <input
        ref="inputRef"
        type="file"
        accept="image/jpeg,image/png,image/svg+xml,image/webp"
        hidden
        @change="handleSelect"
      />
    </div>
    <div v-if="error" class="text-error text-caption mt-1">
      {{ Array.isArray(error) ? error[0] : error }}
    </div>

    <ImageCropDialog
      v-model="cropDialog"
      :file="cropFile"
      :aspect-ratio="4 / 3"
      :title="t.t('pages.settings_translate.crop_flag', 'Crop Flag')"
      output-type="image/png"
      @cropped="handleCropped"
    />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from "vue";
import ImageCropDialog from "@/components/customs/cropper/ImageCropDialog.vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  // The resulting cropped File to upload; null means "no new file selected".
  modelValue: { type: [File, null], default: null },
  // Existing image URL shown before the user picks a new file (e.g. when editing).
  initialPreview: { type: String, default: null },
  error: { type: [String, Array], default: null },
  label: { type: String, default: null },
});

const emit = defineEmits(["update:modelValue"]);

const displayLabel = computed(
  () => props.label ?? t.t("pages.settings_translate.flag_image", "Flag Image"),
);

const inputRef = ref(null);
const preview = ref(props.initialPreview);
let ownsPreviewUrl = false;

const cropDialog = ref(false);
const cropFile = ref(null);

const triggerInput = () => inputRef.value?.click();

const openCrop = (file) => {
  cropFile.value = file;
  cropDialog.value = true;
};

const handleSelect = (e) => {
  const file = e.target.files?.[0];
  if (file) openCrop(file);
  if (inputRef.value) inputRef.value.value = "";
};

const handleDrop = (e) => {
  const file = e.dataTransfer.files?.[0];
  if (file && file.type.startsWith("image/")) openCrop(file);
};

const handleCropped = (croppedFile) => {
  if (ownsPreviewUrl && preview.value) URL.revokeObjectURL(preview.value);
  preview.value = URL.createObjectURL(croppedFile);
  ownsPreviewUrl = true;
  emit("update:modelValue", croppedFile);
};

const removeFile = () => {
  if (ownsPreviewUrl && preview.value) URL.revokeObjectURL(preview.value);
  ownsPreviewUrl = false;
  preview.value = null;
  emit("update:modelValue", null);
  if (inputRef.value) inputRef.value.value = "";
};

// Called by the parent dialog whenever it (re)opens, since this component
// stays mounted across VDialog open/close cycles and has no other way to
// know the parent's form was reset.
const reset = (newPreview = null) => {
  if (ownsPreviewUrl && preview.value) URL.revokeObjectURL(preview.value);
  ownsPreviewUrl = false;
  preview.value = newPreview;
};

onBeforeUnmount(() => {
  if (ownsPreviewUrl && preview.value) URL.revokeObjectURL(preview.value);
});

defineExpose({ reset });
</script>

<style scoped>
.flag-upload-area {
  border: 2px dashed rgba(var(--v-border-color), 0.4);
  border-radius: 8px;
  cursor: pointer;
  transition: border-color 0.2s;
  overflow: hidden;
}
.flag-upload-area:hover {
  border-color: rgb(var(--v-theme-primary));
}
.flag-upload-area.has-error {
  border-color: rgb(var(--v-theme-error));
}
.flag-preview {
  position: relative;
  display: flex;
  justify-content: center;
  padding: 16px;
}
.flag-remove-btn {
  position: absolute;
  top: 8px;
  right: 8px;
}
</style>
