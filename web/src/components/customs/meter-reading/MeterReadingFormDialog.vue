<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.meter_reading.edit_title', 'Edit Meter Reading') : t.t('dialogs.meter_reading.create_title', 'New Meter Reading')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="5">
              <VSelect
                v-model="data.billing_period_id"
                :items="branchPeriods"
                item-title="title"
                item-value="id"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.meter_reading.billing_period', 'Billing Period')"
                @update:model-value="loadPrevious"
              />
            </VCol>
            <VCol cols="12" sm="7">
              <RemoteSelect
                v-model="data.meter_id"
                url="/meter/options"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.meter_reading.meter', 'Meter')"
                @selected="onMeterSelected"
              />
            </VCol>
            <VCol cols="6">
              <VTextField v-model.number="data.previous_reading" type="number" min="0" suffix="m³" :rules="[requiredValidator]" :label="t.t('dialogs.meter_reading.previous', 'Previous Reading')" />
            </VCol>
            <VCol cols="6">
              <VTextField
                v-model.number="data.current_reading"
                type="number"
                min="0"
                suffix="m³"
                autofocus
                :rules="[requiredValidator, notBelowPrevious]"
                :label="t.t('dialogs.meter_reading.current', 'Current Reading')"
              />
            </VCol>
            <VCol v-if="data.current_reading !== null && data.current_reading !== ''" cols="12">
              <VAlert :type="consumption < 0 ? 'error' : 'info'" icon="mdi-water-outline">
                {{ t.t('dialogs.meter_reading.consumption', 'Consumption') }}:
                <strong>{{ consumption }} m³</strong>
              </VAlert>
            </VCol>
            <VCol cols="12" sm="6">
              <AppDateTimePicker v-model="data.reading_date" :rules="[requiredValidator]" :label="t.t('dialogs.meter_reading.reading_date', 'Reading Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="12" sm="6">
              <VSelect v-model="data.reading_type" :items="waterOptions('readingType', data.reading_type)" :rules="[requiredValidator]" :label="t.t('dialogs.meter_reading.type', 'Reading Type')" />
            </VCol>
            <VCol cols="12" class="d-flex align-center gap-4">
              <VAvatar v-if="photoPreview" size="56" rounded="lg">
                <VImg :src="photoPreview" cover />
              </VAvatar>
              <VFileInput
                v-model="photoFile"
                accept="image/*"
                prepend-icon=""
                prepend-inner-icon="mdi-camera-outline"
                :label="t.t('dialogs.meter_reading.photo', 'Meter Photo')"
                @update:model-value="removePhoto = false"
              />
              <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="photoPreview" icon variant="text" color="error" @click="photoFile = null; removePhoto = true">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="data.notes" rows="2" auto-grow :label="t.t('common.notes', 'Notes')" />
            </VCol>
          </VRow>
        </VForm>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" :disabled="pending" @click="isDialogVisible = false">
          {{ t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn v-if="!isEdit" variant="tonal" :loading="pending" @click="handleSave(true)">
          {{ t.t('dialogs.meter_reading.save_next', 'Save & Next') }}
        </VBtn>
        <VBtn :loading="pending" @click="handleSave(false)">
          {{ isEdit ? t.t('common.update', 'Update') : t.t('common.create', 'Create') }}
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { localToday } from "@/utils/today";
import { requiredValidator } from "@/@core/utils/validators";
import RemoteSelect from "@/components/customs/water/RemoteSelect.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { fileHref } from "@/utils/fileHref";
import { toFormData, waterOptions } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  // The period picked on the list page.
  billingPeriodId: { type: [Number, String], default: null },
  // New reading for this meter (from a meter waiting on the list).
  meterId: { type: [Number, String], default: null },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});
const isEdit = computed(() => !!props.itemId);

//::::::::::::::::::::::::::::::::::::: STATES
const FIELDS = ["meter_id", "billing_period_id", "previous_reading", "current_reading", "reading_date", "reading_type", "notes"];
const today = () => localToday();
const form = ref();
const data = ref({});
const periods = ref([]);
const photoPath = ref(null);
const photoFile = ref(null);
const removePhoto = ref(false);
// The meter's branch: only that branch's periods can take its reading.
const meterBranchId = ref(null);
const branchPeriods = computed(() => (meterBranchId.value ? periods.value.filter((p) => p.branch_id === meterBranchId.value) : periods.value));
const keepPeriodInBranch = () => {
  if (meterBranchId.value && !branchPeriods.value.some((p) => p.id === data.value.billing_period_id)) {
    data.value.billing_period_id = branchPeriods.value[0]?.id ?? null;
  }
};
const onMeterSelected = (item) => {
  meterBranchId.value = item?.branch_id ?? null;
  keepPeriodInBranch();
  loadPrevious();
};
// A meter given by id (from the list): look up its branch.
const loadMeterBranch = async (id) => {
  try {
    const res = await axiosInstance.get(`/meter/options?id=${id}`);
    meterBranchId.value = res.data.data.find((m) => m.id === Number(id))?.branch_id ?? null;
  } catch (error) {
    console.error("Error loading meter:", error);
  }
};
const loading = ref(false);
const pending = ref(false);

const blank = (keep = {}) => ({
  meter_id: null,
  billing_period_id: keep.billing_period_id ?? props.billingPeriodId ?? null,
  previous_reading: 0,
  current_reading: null,
  reading_date: keep.reading_date ?? today(),
  reading_type: "actual",
  notes: "",
});

const consumption = computed(() => (Number(data.value.current_reading) || 0) - (Number(data.value.previous_reading) || 0));
const notBelowPrevious = (v) =>
  Number(v) >= Number(data.value.previous_reading) || t.t("dialogs.meter_reading.below_previous", "Must not be lower than the previous reading");

const pickedFile = computed(() => (Array.isArray(photoFile.value) ? photoFile.value[0] : photoFile.value) || null);
const photoPreview = computed(() => {
  if (pickedFile.value) return URL.createObjectURL(pickedFile.value);
  return removePhoto.value ? "" : fileHref(photoPath.value);
});

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
// Previous reading = the meter's last reading before this period.
const loadPrevious = async () => {
  if (isEdit.value || !data.value.meter_id) return;
  try {
    const params = new URLSearchParams({ meter_id: data.value.meter_id });
    if (data.value.billing_period_id) params.append("billing_period_id", data.value.billing_period_id);
    const res = await axiosInstance.get(`/meter-reading/previous?${params.toString()}`);
    data.value.previous_reading = res.data.data.previous_reading;
  } catch (error) {
    console.error("Error loading previous reading:", error);
  }
};

const resetForm = (keep = {}) => {
  data.value = blank(keep);
  // "Save & Next" keeps the period, so the next meter stays in its branch.
  if (!keep.billing_period_id) meterBranchId.value = null;
  photoPath.value = null;
  photoFile.value = null;
  removePhoto.value = false;
  form.value?.resetValidation();
};

const onOpen = async () => {
  resetForm();
  loading.value = true;
  try {
    const requests = [
      axiosInstance.get("/billing-period/options?open_only=1"),
    ];
    if (isEdit.value) requests.push(axiosInstance.get(`/meter-reading/${props.itemId}`));
    const [periodRes, itemRes] = await Promise.all(requests);
    periods.value = periodRes.data.data;
    if (itemRes) {
      const x = itemRes.data.data;
      data.value = Object.fromEntries(FIELDS.map((f) => [f, x[f] ?? null]));
      meterBranchId.value = x.meter?.connection?.zone?.branch_id ?? null;
      photoPath.value = x.photo_path;
      // A closed period isn't in the open list — keep it selectable for display.
      if (x.billing_period && !periods.value.some((p) => p.id === x.billing_period_id)) {
        periods.value.push({ id: x.billing_period_id, branch_id: x.billing_period.branch_id ?? meterBranchId.value, title: `${String(x.billing_period.month).padStart(2, "0")}/${x.billing_period.year}` });
      }
    } else {
      if (!data.value.billing_period_id && periods.value.length) data.value.billing_period_id = periods.value[0].id;
      if (props.meterId) {
        data.value.meter_id = Number(props.meterId);
        await loadMeterBranch(props.meterId);
        keepPeriodInBranch();
        loadPrevious();
      }
    }
  } catch (error) {
    console.error("Error loading meter reading:", error);
  } finally {
    loading.value = false;
  }
};

watch(isDialogVisible, (value, old) => {
  if (value && !old) onOpen();
});

// "Save & Next" keeps the period and date for the next meter.
const handleSave = async (next = false) => {
  const { valid } = await form.value.validate();
  if (!valid) return;
  pending.value = true;
  try {
    const fd = toFormData({ ...data.value, notes: data.value.notes ?? "", remove_photo: removePhoto.value });
    if (pickedFile.value) fd.append("photo", pickedFile.value);
    const url = isEdit.value ? `/meter-reading/${props.itemId}` : "/meter-reading";
    await axiosInstance.post(url, fd, { headers: { "Content-Type": "multipart/form-data" } });
    trigger(t.t("common.saved", "Saved successfully"));
    await props.refetch();
    if (next) resetForm(data.value);
    else isDialogVisible.value = false;
  } catch (error) {
    console.error("Error saving meter reading:", error);
  } finally {
    pending.value = false;
  }
};
</script>
