<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.billing_period.edit_title', 'Edit Billing Period') : t.t('dialogs.billing_period.create_title', 'Create Billing Period')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <!-- Each branch has its own periods (hidden for a branch user). -->
            <!-- New: pick several branches to create the same period in each. -->
            <VCol cols="12">
              <BranchSelect v-if="isEdit" v-model="data.branch_id" required />
              <BranchSelect
                v-else
                v-model="data.branch_ids"
                multiple
                required
                :label="t.t('common.branches', 'Branches')"
                :hint="data.branch_ids.length > 1 ? t.t('dialogs.billing_period.branches_hint', 'One billing period is created for each branch, with the same dates') : ''"
                @update:model-value="loadDefaults"
              />
            </VCol>
            <VCol cols="6">
              <VTextField v-model.number="data.year" type="number" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.year', 'Year')" @update:model-value="loadDefaults" />
            </VCol>
            <VCol cols="6">
              <VSelect v-model="data.month" :items="MONTHS" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.month', 'Month')" @update:model-value="loadDefaults" />
            </VCol>
            <VCol cols="6">
              <AppDateTimePicker v-model="data.period_from" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.period_from', 'Period From')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="6">
              <AppDateTimePicker v-model="data.period_to" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.period_to', 'Period To')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="6">
              <AppDateTimePicker v-model="data.invoice_date" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.invoice_date', 'Invoice Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="6">
              <AppDateTimePicker v-model="data.payment_start_date" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.payment_start_date', 'Payment Start Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="12">
              <AppDateTimePicker v-model="data.due_date" :rules="[requiredValidator]" :label="t.t('dialogs.billing_period.due_date', 'Due Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
          </VRow>
        </VForm>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" :disabled="pending" @click="isDialogVisible = false">
          {{ t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn :loading="pending" @click="handleSave">
          {{ isEdit ? t.t('common.update', 'Update') : t.t('common.create', 'Create') }}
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
import { useBranches } from "@/composables/useBranches";
import { MONTHS } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const { current: currentBranch } = useBranches();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  // The branch picked on the list page (a new period starts there).
  branchId: { type: [Number, String], default: null },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});
const isEdit = computed(() => !!props.itemId);

//::::::::::::::::::::::::::::::::::::: STATES
const FIELDS = ["branch_id", "year", "month", "period_from", "period_to", "invoice_date", "payment_start_date", "due_date"];
const blank = () => {
  // Default: last month (the month just read).
  const d = new Date();
  d.setDate(1);
  d.setMonth(d.getMonth() - 1);
  const branchId = props.branchId || currentBranch.value || null;
  return { branch_id: branchId, branch_ids: branchId ? [Number(branchId)] : [], year: d.getFullYear(), month: d.getMonth() + 1, period_from: "", period_to: "", invoice_date: "", payment_start_date: "", due_date: "" };
};
const form = ref();
const data = ref(blank());
const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
// Fill the dates for the chosen month (server rule: invoiced on the 8th of the next month).
const loadDefaults = async () => {
  if (isEdit.value || !data.value.year || !data.value.month) return;
  try {
    // The branch's own due days.
    const params = new URLSearchParams({ year: data.value.year, month: data.value.month });
    // The first branch picked gives the default dates.
    const branchId = data.value.branch_ids?.[0] ?? data.value.branch_id;
    if (branchId) params.append("branch_id", branchId);
    const res = await axiosInstance.get(`/billing-period/defaults?${params}`);
    Object.assign(data.value, res.data.data);
  } catch (error) {
    console.error("Error loading defaults:", error);
  }
};

const onOpen = async () => {
  data.value = blank();
  form.value?.resetValidation();
  if (!isEdit.value) return loadDefaults();
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/billing-period/${props.itemId}`);
    const x = res.data.data;
    data.value = Object.fromEntries(FIELDS.map((f) => [f, x[f]]));
  } catch (error) {
    console.error("Error loading billing period:", error);
  } finally {
    loading.value = false;
  }
};

watch(isDialogVisible, (value, old) => {
  if (value && !old) onOpen();
});

const handleSave = async () => {
  const { valid } = await form.value.validate();
  if (!valid) return;
  pending.value = true;
  try {
    if (isEdit.value) await axiosInstance.put(`/billing-period/${props.itemId}`, data.value);
    else {
      // A branch user with one branch never picks: the API uses theirs.
      const { branch_id, branch_ids, ...rest } = data.value;
      const payload = branch_ids?.length ? { ...rest, branch_ids } : { ...rest, branch_id };
      await axiosInstance.post("/billing-period", payload);
    }
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving billing period:", error);
  } finally {
    pending.value = false;
  }
};
</script>
