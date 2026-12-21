<!--
  Record the readings of every waiting meter of one customer at once (a
  customer with several connections). One date and type for all; each meter
  its own current reading and optional photo. Meters left blank are skipped.
-->
<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard :title="t.t('dialogs.customer_readings.title', 'Record Readings')" :subtitle="subtitle">
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="6">
              <AppDateTimePicker v-model="readingDate" :rules="[requiredValidator]" :label="t.t('dialogs.meter_reading.reading_date', 'Reading Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="12" sm="6">
              <VSelect v-model="readingType" :items="waterOptions('readingType', readingType)" :rules="[requiredValidator]" :label="t.t('dialogs.meter_reading.type', 'Reading Type')" />
            </VCol>

            <template v-for="(m, i) in lines" :key="m.meter_id">
              <VCol cols="12" class="pb-0">
                <VDivider v-if="i" class="mb-3" />
                <div class="d-flex align-center flex-wrap gap-2">
                  <VIcon icon="mdi-gauge" size="20" color="primary" />
                  <span class="font-weight-medium">{{ m.meter_number }}</span>
                  <span class="text-medium-emphasis">· {{ m.location_code }}</span>
                  <VSpacer />
                  <VChip v-if="m.done" color="success" size="small" prepend-icon="mdi-check">{{ t.t('common.saved', 'Saved successfully') }}</VChip>
                  <VChip v-else-if="m.current_reading !== null && m.current_reading !== ''" :color="usage(m) < 0 ? 'error' : 'primary'" variant="tonal" size="small">
                    {{ usage(m) }} m³
                  </VChip>
                </div>
              </VCol>
              <VCol cols="6" sm="4">
                <VTextField v-model.number="m.previous_reading" type="number" min="0" suffix="m³" :disabled="m.done" :rules="[requiredValidator]" :label="t.t('dialogs.meter_reading.previous', 'Previous Reading')" />
              </VCol>
              <VCol cols="6" sm="4">
                <VTextField
                  v-model.number="m.current_reading"
                  type="number"
                  min="0"
                  suffix="m³"
                  :disabled="m.done"
                  :autofocus="i === 0"
                  :rules="[(v) => notBelowPrevious(v, m)]"
                  :label="t.t('dialogs.meter_reading.current', 'Current Reading')"
                />
              </VCol>
              <VCol cols="12" sm="4">
                <VFileInput v-model="m.photo" accept="image/*" prepend-icon="" prepend-inner-icon="mdi-camera-outline" :disabled="m.done" :label="t.t('dialogs.meter_reading.photo', 'Meter Photo')" />
              </VCol>
            </template>
          </VRow>
        </VForm>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" :disabled="pending" @click="isDialogVisible = false">
          {{ t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn :loading="pending" @click="handleSave">
          {{ t.t('common.save', 'Save') }}
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { localToday } from "@/utils/today";
import { toFormData, waterOptions } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  // A row of the period list: { customer, billing_period, meters: [...] }.
  row: { type: Object, default: null },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const form = ref();
const readingDate = ref(localToday());
const readingType = ref("actual");
const lines = ref([]);
const pending = ref(false);

const subtitle = computed(() => {
  const c = props.row?.customer ?? props.row?.meter?.connection?.customer;
  return c ? [c.customer_code, c.full_name].filter(Boolean).join(" · ") : "";
});

const usage = (m) => (Number(m.current_reading) || 0) - (Number(m.previous_reading) || 0);
const filled = (m) => m.current_reading !== null && m.current_reading !== "";
const notBelowPrevious = (v, m) =>
  v === null || v === "" || Number(v) >= Number(m.previous_reading) || t.t("dialogs.meter_reading.below_previous", "Must not be lower than the previous reading");

watch(isDialogVisible, (value, old) => {
  if (!value || old) return;
  readingDate.value = localToday();
  readingType.value = "actual";
  // A customer row (its meters), or one meter's row (card view).
  lines.value = (props.row?.meters ?? (props.row ? [props.row] : []))
    .filter((m) => m.pending)
    .map((m) => ({
      meter_id: m.meter_id,
      meter_number: m.meter?.meter_number,
      location_code: m.meter?.connection?.location_code ?? "-",
      previous_reading: m.previous_reading ?? 0,
      current_reading: null,
      photo: null,
      done: false,
    }));
  form.value?.resetValidation();
});

// One reading per filled meter; a meter that fails stays open to fix.
const handleSave = async () => {
  const { valid } = await form.value.validate();
  if (!valid) return;
  const todo = lines.value.filter((m) => !m.done && filled(m));
  if (!todo.length) {
    trigger(t.t("dialogs.customer_readings.none", "Enter at least one current reading"), "warning");
    return;
  }
  pending.value = true;
  let failed = false;
  for (const m of todo) {
    try {
      const fd = toFormData({
        meter_id: m.meter_id,
        billing_period_id: props.row.billing_period.id,
        previous_reading: m.previous_reading,
        current_reading: m.current_reading,
        reading_date: readingDate.value,
        reading_type: readingType.value,
        notes: "",
      });
      const photo = Array.isArray(m.photo) ? m.photo[0] : m.photo;
      if (photo) fd.append("photo", photo);
      await axiosInstance.post("/meter-reading", fd, { headers: { "Content-Type": "multipart/form-data" } });
      m.done = true;
    } catch (error) {
      failed = true;
      console.error("Error saving meter reading:", error);
    }
  }
  pending.value = false;
  await props.refetch();
  if (!failed) {
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
  }
};
</script>
