<!--
  A logo picker: the image (or the fallback one, faded, when empty), the file
  input and a remove button. v-model:file is the picked file, v-model:removed
  asks the API to delete the saved one.
-->
<template>
  <div class="d-flex align-center gap-4">
    <VAvatar size="72" rounded="lg" color="secondary" variant="tonal">
      <VImg v-if="shown" :src="fileHref(shown)" :class="{ 'logo-fallback': usesFallback }" />
      <VIcon v-else icon="mdi-image-outline" size="28" />
    </VAvatar>
    <VFileInput
      :model-value="file"
      accept="image/*"
      prepend-icon=""
      prepend-inner-icon="mdi-upload"
      class="flex-grow-1"
      :label="label"
      :disabled="disabled"
      @update:model-value="emit('update:file', $event); emit('update:removed', false)"
    />
    <VBtn
      v-if="own && !disabled"
      v-tooltip="t.t('common.delete', 'Delete')"
      icon
      variant="text"
      color="error"
      @click="emit('update:file', null); emit('update:removed', true)"
    >
      <VIcon icon="mdi-trash-can-outline" />
    </VBtn>
  </div>
</template>

<script setup>
import { useTranslateStore } from "@/stores/translate";
import { fileHref } from "@/utils/fileHref";
import { computed } from "vue";

const props = defineProps({
  file: { type: [Object, Array], default: null },
  removed: { type: Boolean, default: false },
  path: { type: String, default: null },
  // Shown faded when there is no own logo (e.g. the company's for a branch).
  fallback: { type: String, default: null },
  label: { type: String, default: "" },
  disabled: { type: Boolean, default: false },
});
const emit = defineEmits(["update:file", "update:removed"]);

const t = useTranslateStore();

const picked = computed(() => (Array.isArray(props.file) ? props.file[0] : props.file) || null);
const pickedUrl = computed(() => (picked.value ? URL.createObjectURL(picked.value) : ""));
const own = computed(() => pickedUrl.value || (props.removed ? "" : props.path || ""));
const usesFallback = computed(() => !own.value && !!props.fallback);
const shown = computed(() => own.value || props.fallback || "");
</script>

<style scoped>
.logo-fallback {
  opacity: 0.45;
}
</style>
