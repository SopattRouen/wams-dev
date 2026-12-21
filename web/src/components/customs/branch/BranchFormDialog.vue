<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.branch.edit_title', 'Edit Branch') : t.t('dialogs.branch.create_title', 'Create Branch')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="4">
              <VTextField v-model="data.code" :rules="[requiredValidator]" :label="t.t('dialogs.branch.code', 'Code')" />
            </VCol>
            <VCol cols="12" sm="8">
              <VTextField v-model="data.name_kh" :rules="[requiredValidator]" :label="t.t('dialogs.branch.name_kh', 'Name (Khmer)')" />
            </VCol>
            <VCol cols="12">
              <VTextField v-model="data.name_en" :label="t.t('dialogs.branch.name_en', 'Name (English)')" />
            </VCol>
            <VCol cols="12" class="pb-0">
              <h6 class="text-h6">{{ t.t('address.title', 'Address') }}</h6>
              <small class="text-medium-emphasis">{{ t.t('dialogs.branch.print_hint', 'Printed on this branch\'s invoices and receipts. Empty = company\'s') }}</small>
            </VCol>
            <VCol cols="12">
              <AddressFields v-model="data" />
            </VCol>
            <VCol cols="12">
              <VTextField v-model="data.phones" :label="t.t('dialogs.branch.phones', 'Phones')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="data.invoice_prefix"
                :rules="[requiredValidator, prefixRule]"
                :label="t.t('dialogs.branch.invoice_prefix', 'Invoice prefix')"
                :hint="`${(data.invoice_prefix || 'INV').toUpperCase()}2612-000001`"
                persistent-hint
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="data.receipt_prefix"
                :rules="[requiredValidator, prefixRule]"
                :label="t.t('dialogs.branch.receipt_prefix', 'Receipt prefix')"
                :hint="`${(data.receipt_prefix || 'RC').toUpperCase()}261210-0001`"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="data.due_days"
                type="number"
                min="0"
                clearable
                clear-icon="mdi-close"
                :label="t.t('dialogs.branch.due_days', 'Days to pay')"
                :placeholder="String(companyDueDays ?? '')"
                :hint="t.t('dialogs.branch.due_days_hint', 'Due date = invoice date + these days. Empty = company\'s')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="data.invoice_notes_kh"
                rows="3"
                auto-grow
                :label="t.t('dialogs.branch.invoice_notes', 'Invoice Notes (footer)')"
                :hint="t.t('dialogs.branch.invoice_notes_hint', 'One note per line. Empty = company\'s')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model.number="data.sort_order" type="number" min="0" :label="t.t('dialogs.branch.sort_order', 'Order')" />
            </VCol>
            <VCol cols="12" sm="6" class="d-flex align-center">
              <VSwitch v-model="data.is_active" color="success" hide-details :label="t.t('common.active', 'Active')" />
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
import { useBranches } from "@/composables/useBranches";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import AddressFields from "@/components/customs/address/AddressFields.vue";
import { blankAddress, pickAddress } from "@/utils/address";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const { load: reloadBranches } = useBranches();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});
const isEdit = computed(() => !!props.itemId);

//::::::::::::::::::::::::::::::::::::: STATES
const FIELDS = ["code", "name_kh", "name_en", "phones", "invoice_prefix", "receipt_prefix", "due_days", "invoice_notes_kh", "sort_order", "is_active"];
const blank = () => ({
  code: "", name_kh: "", name_en: "", phones: "", ...blankAddress(),
  invoice_prefix: "", receipt_prefix: "", due_days: null, invoice_notes_kh: "", sort_order: 0, is_active: true,
});
const form = ref();
const data = ref(blank());
const loading = ref(false);
const pending = ref(false);

// The company's days to pay, shown as the placeholder (what empty means).
const companyDueDays = ref(null);
watch(isDialogVisible, async (open) => {
  if (!open || companyDueDays.value !== null || !hasPermission("view-company-setting")) return;
  try {
    companyDueDays.value = (await axiosInstance.get("/company-setting")).data.data?.due_days ?? null;
  } catch {
    // Placeholder only.
  }
});

const prefixRule = (v) => !v || /^[A-Za-z0-9]+$/.test(v) || t.t("dialogs.branch.prefix_rule", "Letters and digits only");

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  data.value = blank();
  form.value?.resetValidation();
  if (!isEdit.value) return;
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/branch/${props.itemId}`);
    const b = res.data.data;
    data.value = { ...Object.fromEntries(FIELDS.map((k) => [k, b[k] ?? blank()[k]])), ...pickAddress(b) };
  } catch (error) {
    console.error("Error loading branch:", error);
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
  const payload = {
    ...data.value,
    invoice_prefix: data.value.invoice_prefix.toUpperCase(),
    receipt_prefix: data.value.receipt_prefix.toUpperCase(),
    due_days: data.value.due_days === "" || data.value.due_days == null ? null : Number(data.value.due_days),
    invoice_notes_kh: data.value.invoice_notes_kh || null,
  };
  try {
    if (isEdit.value) await axiosInstance.put(`/branch/${props.itemId}`, payload);
    else await axiosInstance.post("/branch", payload);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    reloadBranches(true);
    await props.refetch();
  } catch (error) {
    console.error("Error saving branch:", error);
  } finally {
    pending.value = false;
  }
};
</script>
