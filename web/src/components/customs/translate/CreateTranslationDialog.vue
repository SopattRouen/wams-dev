<template>
  <FormDrawer v-model="isOpen" max-width="600" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.add_translation_keys", "Add Translation Keys") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <div
          v-for="(row, index) in rows"
          :key="index"
          class="d-flex align-center gap-2 mb-2"
        >
          <VTextField
            v-model="row.key"
            :label="t.t('pages.settings_translate.key', 'Key') + ' *'"
            placeholder="e.g. navigation.about"
            hide-details
          />
          <VTextField
            v-model="row.value"
            :label="t.t('pages.settings_translate.value', 'Value') + ' *'"
            placeholder="e.g. About Us"
            hide-details
          />
          <VBtn v-tooltip="t.t('common.delete', 'Delete')"
            icon
            size="small"
            color="error"
            variant="tonal"
            @click="removeRow(index)"
            :disabled="rows.length === 1"
            ><VIcon icon="mdi-trash-can-outline" size="16"
          /></VBtn>
        </div>
        <VBtn
          size="small"
          variant="tonal"
          color="primary"
          prepend-icon="mdi-plus"
          @click="rows.push(defaultRow())"
          class="mt-2"
          >{{ t.t("pages.settings_translate.add_row", "Add Row") }}</VBtn
        >
        <div v-if="errorMsg" class="text-error text-caption mt-2">
          {{ errorMsg }}
        </div>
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
  refetchList: { type: Function, required: true },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const defaultRow = () => ({ key: "", value: "" });
const rows = ref([defaultRow()]);
const errorMsg = ref("");
const submitting = ref(false);

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    rows.value = [defaultRow()];
    errorMsg.value = "";
  },
);

const close = () => {
  isOpen.value = false;
};

const removeRow = (index) => {
  if (rows.value.length > 1) rows.value.splice(index, 1);
};

const submit = async () => {
  errorMsg.value = "";

  const translations = {};
  for (const row of rows.value) {
    if (!row.key.trim() || !row.value.trim()) {
      errorMsg.value = t.t("pages.settings_translate.all_fields_required", "All fields are required.");
      return;
    }
    if (translations[row.key.trim()]) {
      errorMsg.value = `${t.t("pages.settings_translate.duplicate_key", "Duplicate key:")} "${row.key.trim()}"`;
      return;
    }
    translations[row.key.trim()] = row.value.trim();
  }

  submitting.value = true;
  try {
    await axiosInstance.post(`/setting/language/${props.languageId}/translation`, {
      translations,
    });
    trigger(t.t("pages.settings_translate.keys_added", "Translation keys added successfully"));
    isOpen.value = false;
    props.refetchList();
  } catch (error) {
    if (error.response?.status === 422) {
      errorMsg.value = Object.values(error.response.data.errors ?? {})?.[0]?.[0] ?? "";
    } else {
      errorMsg.value =
        error.response?.data?.error ||
        t.t("pages.settings_translate.failed_add_keys", "Failed to add keys.");
    }
    console.error("Error adding keys:", error);
  } finally {
    submitting.value = false;
  }
};
</script>
