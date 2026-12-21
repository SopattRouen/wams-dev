<template>
  <FormDrawer v-model="isOpen" max-width="600" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.edit_language", "Edit Language") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <VRow dense>
          <VCol cols="12" md="6">
            <VTextField
              v-model="form.code"
              :label="t.t('pages.settings_translate.language_code', 'Language Code') + ' *'"
              :error-messages="errors.code"
              readonly
            />
          </VCol>
          <VCol cols="12" md="6">
            <VTextField
              v-model="form.title"
              :label="t.t('pages.settings_translate.language_title', 'Title') + ' *'"
              :placeholder="t.t('pages.settings_translate.language_title_placeholder', 'e.g. English, ខ្មែរ')"
              :error-messages="errors.title"
              clearable
              clear-icon="mdi-close"
            />
          </VCol>
          <VCol cols="12">
            <FlagUploadField ref="flagFieldRef" v-model="flagFile" :error="errors.flag" />
          </VCol>
        </VRow>
      </VCardText>
      <VDivider />
      <VCardActions class="pa-4">
        <VSpacer />
        <VBtn variant="outlined" color="secondary" @click="close">{{
          t.t("common.cancel", "Cancel")
        }}</VBtn>
        <VBtn color="primary" :loading="submitting" @click="submit">{{
          t.t("common.update", "Update")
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
import FlagUploadField from "./FlagUploadField.vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const fileUrl = import.meta.env.VITE_FILE_URL;

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  language: { type: Object, default: null },
  refetchList: { type: Function, required: true },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const form = ref({ code: "", title: "" });
const errors = ref({});
const flagFile = ref(null);
const flagFieldRef = ref(null);
const submitting = ref(false);

watch(
  () => props.modelValue,
  (open) => {
    if (!open || !props.language) return;
    form.value = { code: props.language.code ?? "", title: props.language.title ?? "" };
    errors.value = {};
    flagFile.value = null;
    flagFieldRef.value?.reset(
      props.language.flag ? `${fileUrl}${props.language.flag}` : null,
    );
  },
);

const close = () => {
  isOpen.value = false;
};

const submit = async () => {
  if (!props.language) return;
  errors.value = {};
  submitting.value = true;
  try {
    const formData = new FormData();
    formData.append("code", form.value.code);
    formData.append("title", form.value.title);
    if (flagFile.value) formData.append("flag", flagFile.value);
    formData.append("_method", "PUT");

    await axiosInstance.post(`/setting/language/${props.language.id}`, formData, {
      headers: { "Content-Type": "multipart/form-data" },
    });

    trigger(t.t("pages.settings_translate.language_updated", "Language updated successfully"));
    isOpen.value = false;
    props.refetchList();
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {};
    } else {
      trigger(
        error.response?.data?.error ||
          t.t("pages.settings_translate.failed_save_language", "Failed to save language."),
        "error",
      );
    }
    console.error("Error updating language:", error);
  } finally {
    submitting.value = false;
  }
};
</script>
