<template>
  <FormDrawer v-model="isOpen" max-width="500" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.edit_translation", "Edit Translation") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <VTextField
          :model-value="translation?.key"
          :label="t.t('pages.settings_translate.key', 'Key')"
          readonly
          class="mb-2"
        />
        <VTextarea
          v-model="value"
          :label="t.t('pages.settings_translate.value', 'Value') + ' *'"
          :error-messages="errorMsg"
          auto-grow
          rows="2"
        />
      </VCardText>
      <VDivider />
      <VCardActions class="pa-4">
        <VSpacer />
        <VBtn variant="outlined" color="secondary" @click="close">{{
          t.t("common.cancel", "Cancel")
        }}</VBtn>
        <VBtn color="primary" :loading="submitting" @click="submit">{{
          t.t("common.save", "Save")
        }}</VBtn>
      </VCardActions>
    </VCard>
  </FormDrawer>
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
  languageId: { type: [Number, String], default: null },
  translation: { type: Object, default: null },
  refetchList: { type: Function, required: true },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const value = ref("");
const errorMsg = ref("");
const submitting = ref(false);

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    value.value = props.translation?.value ?? "";
    errorMsg.value = "";
  },
);

const close = () => {
  isOpen.value = false;
};

const submit = async () => {
  if (!props.translation) return;
  if (!value.value.trim()) {
    errorMsg.value = t.t("pages.settings_translate.value_required", "value is required.");
    return;
  }

  errorMsg.value = "";
  submitting.value = true;
  try {
    await axiosInstance.post(`/setting/language/${props.languageId}/translation`, {
      translations: { [props.translation.key]: value.value },
    });
    trigger(t.t("pages.settings_translate.translation_updated", "Translation updated successfully"));
    isOpen.value = false;
    props.refetchList();
  } catch (error) {
    if (error.response?.status === 422) {
      errorMsg.value = Object.values(error.response.data.errors ?? {})?.[0]?.[0] ?? "";
    } else {
      errorMsg.value =
        error.response?.data?.error ||
        t.t("pages.settings_translate.failed_update_translation", "Failed to update translation.");
    }
    console.error("Error updating translation:", error);
  } finally {
    submitting.value = false;
  }
};
</script>
