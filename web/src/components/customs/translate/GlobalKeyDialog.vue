<template>
  <VDialog v-model="isOpen" max-width="600" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.new_global_key", "New Global Key") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <VRow dense>
          <VCol cols="12">
            <VTextField
              v-model="form.key"
              :label="t.t('pages.settings_translate.key', 'Key') + ' *'"
              placeholder="e.g. navigation.about"
              :error-messages="errors.key"
              persistent-hint
              :hint="t.t('pages.settings_translate.global_key_hint', 'This key and its values will be added to all languages')"
            />
          </VCol>
          <VCol cols="12" v-for="lang in languages" :key="lang.id">
            <VTextField
              v-model="form.values[lang.id]"
              :error-messages="errors[`values.${lang.id}`]"
            >
              <template #label>
                <div class="d-flex align-center gap-2">
                  <VAvatar size="18" rounded="0">
                    <VImg :src="`${fileUrl}${lang?.flag}`" v-if="lang.flag" />
                    <VIcon icon="mdi-translate" size="12" v-else />
                  </VAvatar>
                  <span>{{ lang.title }} ({{ lang.code }}) *</span>
                </div>
              </template>
            </VTextField>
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
          t.t("common.create", "Create")
        }}</VBtn>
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
  refetchList: { type: Function, required: true },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const form = ref({ key: "", values: {} });
const errors = ref({});
const submitting = ref(false);

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    const values = {};
    props.languages.forEach((lang) => {
      values[lang.id] = "";
    });
    form.value = { key: "", values };
    errors.value = {};
  },
);

const close = () => {
  isOpen.value = false;
};

const submit = async () => {
  errors.value = {};
  let hasError = false;

  if (!form.value.key?.trim()) {
    errors.value.key = [t.t("pages.settings_translate.key_required", "Key is required")];
    hasError = true;
  }

  for (const lang of props.languages) {
    if (!form.value.values[lang.id]?.trim()) {
      errors.value[`values.${lang.id}`] = [
        `${lang.title} ${t.t("pages.settings_translate.value_required", "value is required.")}`,
      ];
      hasError = true;
    }
  }

  if (hasError) return;

  submitting.value = true;
  try {
    await axiosInstance.post("/setting/translation/global", form.value);
    trigger(t.t("pages.settings_translate.global_key_created", "Global key created successfully"));
    isOpen.value = false;
    props.refetchList();
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {};
    } else {
      trigger(
        error.response?.data?.error ||
          t.t("pages.settings_translate.failed_create_global_key", "Failed to create global key."),
        "error",
      );
    }
    console.error("Error saving global key:", error);
  } finally {
    submitting.value = false;
  }
};
</script>
