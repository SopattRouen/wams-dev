<template>
  <VDialog v-model="isOpen" max-width="700" persistent fullscreen-mobile>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span>{{ t.t("pages.settings_translate.import_json_title", "Import Translations (JSON)") }}</span>
        <VBtn v-tooltip="t.t('common.close', 'Close')" icon variant="text" @click="close"><VIcon icon="mdi-close" /></VBtn>
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-4">
        <NoticeAlert color="info" class="mb-4" compact>
          <div class="text-body-2">
            {{
              t.t(
                "pages.settings_translate.import_json_hint",
                'Paste a JSON object mapping each language code to an array of { "key", "value" } pairs. Keys that already exist for a language are skipped.',
              )
            }}
          </div>
        </NoticeAlert>

        <VTextarea
          v-model="jsonText"
          :label="t.t('pages.settings_translate.json_payload', 'JSON')"
          rows="10"
          auto-grow
          class="json-textarea"
          spellcheck="false"
          :error-messages="parseError ? [parseError] : []"
          placeholder='{
  "en": [
    { "key": "app.title", "value": "My App" }
  ],
  "kh": [
    { "key": "app.title", "value": "កម្មវិធីរបស់ខ្ញុំ" }
  ]
}'
        />

        <div v-if="Object.keys(serverErrors).length" class="mt-3">
          <NoticeAlert
            v-for="(msgs, code) in serverErrors"
            :key="code"
            color="error"
            compact
            class="mb-2"
          >
            <strong>{{ code }}:</strong> {{ Array.isArray(msgs) ? msgs.join(" ") : msgs }}
          </NoticeAlert>
        </div>

        <div v-if="validated && summary.length" class="mt-4">
          <div class="text-subtitle-2 mb-2">
            {{ t.t("pages.settings_translate.import_json_preview", "Preview") }}
          </div>
          <VTable density="compact">
            <thead>
              <tr>
                <th>{{ t.t("pages.settings_translate.language_column", "Language") }}</th>
                <th>{{ t.t("pages.settings_translate.import_json_total", "Total") }}</th>
                <th>{{ t.t("pages.settings_translate.import_json_new", "New") }}</th>
                <th>{{ t.t("pages.settings_translate.import_json_skip", "Skip") }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in summary" :key="row.code">
                <td>{{ row.language }} ({{ row.code }})</td>
                <td>{{ row.total }}</td>
                <td><VChip size="x-small" color="success" variant="tonal">{{ row.new }}</VChip></td>
                <td><VChip size="x-small" color="warning" variant="tonal">{{ row.skip }}</VChip></td>
              </tr>
            </tbody>
          </VTable>
        </div>

        <NoticeAlert v-if="result" color="success" compact class="mt-4">
          <div class="text-body-2">{{ result }}</div>
        </NoticeAlert>
      </VCardText>
      <VDivider />
      <VCardActions class="pa-4">
        <VSpacer />
        <VBtn variant="outlined" color="secondary" @click="close">{{
          t.t("common.cancel", "Cancel")
        }}</VBtn>
        <VBtn
          variant="outlined"
          color="primary"
          :loading="validating"
          :disabled="!jsonText.trim()"
          @click="validate"
        >
          {{ t.t("pages.settings_translate.import_json_validate", "Validate") }}
        </VBtn>
        <VBtn color="primary" :loading="importing" :disabled="!canImport" @click="submit">
          {{ t.t("common.import", "Import") }}
        </VBtn>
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

const jsonText = ref("");
const parseError = ref("");
const serverErrors = ref({});
const summary = ref([]);
const validated = ref(false);
const validating = ref(false);
const importing = ref(false);
const result = ref(null);

const canImport = computed(
  () => validated.value && summary.value.length > 0 && Object.keys(serverErrors.value).length === 0,
);

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    jsonText.value = "";
    parseError.value = "";
    serverErrors.value = {};
    summary.value = [];
    validated.value = false;
    result.value = null;
  },
);

// Any edit invalidates a previous validation/preview so a stale summary can
// never be imported against text the user has since changed.
watch(jsonText, () => {
  validated.value = false;
  summary.value = [];
  serverErrors.value = {};
  result.value = null;
});

const close = () => {
  isOpen.value = false;
};

const parsePayload = () => {
  parseError.value = "";
  try {
    const parsed = JSON.parse(jsonText.value);
    if (typeof parsed !== "object" || parsed === null || Array.isArray(parsed)) {
      parseError.value = t.t(
        "pages.settings_translate.import_json_must_be_object",
        'Expected a JSON object like { "en": [ { "key": ..., "value": ... } ] }.',
      );
      return null;
    }
    return parsed;
  } catch (error) {
    parseError.value = `${t.t("pages.settings_translate.import_json_invalid", "Invalid JSON:")} ${error.message}`;
    return null;
  }
};

const validate = async () => {
  const payload = parsePayload();
  if (!payload) return;

  validating.value = true;
  serverErrors.value = {};
  summary.value = [];
  validated.value = false;
  try {
    const res = await axiosInstance.post("/setting/translation/import-json/validate", payload);
    summary.value = res.data.data ?? [];
    validated.value = true;
  } catch (error) {
    if (error.response?.status === 422) {
      serverErrors.value = error.response.data.errors ?? {};
    } else {
      trigger(
        error.response?.data?.error ||
          t.t("pages.settings_translate.import_json_validate_failed", "Failed to validate JSON."),
        "error",
      );
    }
    console.error("Error validating JSON import:", error);
  } finally {
    validating.value = false;
  }
};

const submit = async () => {
  if (!canImport.value) return;
  const payload = parsePayload();
  if (!payload) return;

  importing.value = true;
  try {
    const res = await axiosInstance.post("/setting/translation/import-json", payload);
    result.value = res.data.message;
    trigger(res.data.message);
    props.refetchList();
    isOpen.value = false;
  } catch (error) {
    if (error.response?.status === 422) {
      serverErrors.value = error.response.data.errors ?? {};
      validated.value = false;
    } else {
      trigger(
        error.response?.data?.error ||
          t.t("pages.settings_translate.import_json_failed", "Failed to import."),
        "error",
      );
    }
    console.error("Error importing JSON translations:", error);
  } finally {
    importing.value = false;
  }
};
</script>

<style scoped>
.json-textarea :deep(textarea) {
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 0.8125rem;
}
</style>
