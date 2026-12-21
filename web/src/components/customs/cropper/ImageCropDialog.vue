<template>
  <VDialog v-model="isDialogVisible" persistent max-width="560">
    <VCard elevation="0" class="rounded-2xl overflow-hidden">

      <!-- Header -->
      <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-100">
        <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10">
          <VIcon icon="mdi-crop" size="20" color="primary" />
        </div>
        <div>
          <div class="text-base font-semibold text-gray-800">{{ displayTitle }}</div>
          <div class="text-xs text-gray-400 mt-0.5">{{ t.t('component.image_crop_dialog.drag_to_reposition_hint', 'Drag to reposition, resize the frame to crop') }}</div>
        </div>
        <div class="ml-auto">
          <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" size="small" @click="cancel">
            <VIcon icon="mdi-close" size="18" />
          </VBtn>
        </div>
      </div>

      <!-- Cropper -->
      <VCardText class="px-6 pt-5 pb-2">
        <div class="cropper-wrap">
          <Cropper
            v-if="imageSrc"
            ref="cropperRef"
            class="cropper"
            :src="imageSrc"
            :stencil-props="{ aspectRatio }"
            :default-size="defaultSize"
            background-class="cropper-bg"
          />
        </div>
      </VCardText>

      <!-- Footer -->
      <VCardText class="flex justify-end gap-3 px-6 pt-4 pb-6">
        <VBtn variant="tonal" color="secondary" :disabled="pending" @click="cancel">
          {{ t.t('common.cancel') }}
        </VBtn>
        <VBtn color="primary" min-width="140" :disabled="pending" @click="handleCrop">
          <template v-if="pending">
            <VProgressCircular indeterminate size="18" width="2" color="white" class="mr-2" />
            {{ t.t('component.image_crop_dialog.cropping', 'Cropping...') }}
          </template>
          <template v-else>
            <VIcon icon="mdi-crop" size="16" class="mr-2" />
            {{ t.t('component.image_crop_dialog.crop_and_use', 'Crop & Use') }}
          </template>
        </VBtn>
      </VCardText>

    </VCard>
  </VDialog>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { Cropper } from "vue-advanced-cropper";
import "vue-advanced-cropper/dist/style.css";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  modelValue:  { type: Boolean, default: false },
  // Raw File selected by the user (e.g. from an <input type="file">)
  file:        { type: [File, null], default: null },
  // Fixed aspect ratio for the crop frame (e.g. 3/2). Omit for free-form cropping.
  aspectRatio: { type: Number, default: null },
  title:       { type: String, default: null },
  // MIME type of the cropped output
  outputType:  { type: String, default: "image/png" },
});

const emit = defineEmits(["update:modelValue", "cropped"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const displayTitle = computed(() => props.title ?? t.t("component.image_crop_dialog.default_title", "Crop Image"));

const cropperRef = ref();
const imageSrc = ref(null);
const pending = ref(false);

watch(
  () => props.file,
  (file) => {
    if (imageSrc.value) URL.revokeObjectURL(imageSrc.value);
    imageSrc.value = file ? URL.createObjectURL(file) : null;
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  if (imageSrc.value) URL.revokeObjectURL(imageSrc.value);
});

// Start with the largest frame that fits the image at the given aspect ratio,
// so an image that already has the right ratio is fully selected by default.
const defaultSize = ({ imageSize }) => {
  const { width, height } = imageSize;
  const ratio = props.aspectRatio;
  if (!ratio) return { width, height };

  return width / height > ratio
    ? { width: height * ratio, height }
    : { width, height: width / ratio };
};

const cancel = () => {
  isDialogVisible.value = false;
};

const handleCrop = () => {
  const result = cropperRef.value?.getResult();
  if (!result?.canvas) return;

  pending.value = true;
  result.canvas.toBlob(
    (blob) => {
      pending.value = false;
      if (!blob) return;

      const croppedFile = new File([blob], props.file?.name ?? "cropped.png", { type: blob.type });
      emit("cropped", croppedFile);
      isDialogVisible.value = false;
    },
    props.outputType,
    0.92,
  );
};
</script>

<style scoped>
.cropper-wrap {
  height: 360px;
  border-radius: 12px;
  overflow: hidden;
  background: #111;
}
.cropper {
  height: 100%;
  width: 100%;
}
</style>
