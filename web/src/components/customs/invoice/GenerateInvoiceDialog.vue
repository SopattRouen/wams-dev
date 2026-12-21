<template>
  <VDialog v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard :title="t.t('dialogs.generate_invoice.title', 'Generate Invoices')" :loading="loading">
      <VCardText>
        <p class="text-body-2 text-medium-emphasis">
          {{ t.t('dialogs.generate_invoice.hint_issue', 'Issues the period\'s draft invoices (made when the readings were saved) and creates any that are missing, priced with the tariff matching each connection\'s customer type, branch, zone and meter size (or its own tariff override).') }}
        </p>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12">
              <VSelect
                v-model="billingPeriodId"
                :items="branchPeriods"
                item-title="title"
                item-value="id"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.generate_invoice.billing_period', 'Billing Period')"
              />
            </VCol>
            <VCol cols="12" class="py-0">
              <BranchZonesFields v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
            </VCol>
          </VRow>
        </VForm>

        <VAlert v-if="result" class="mt-4" :type="result.created || result.issued ? 'success' : 'warning'">
          <div>{{ t.t('dialogs.generate_invoice.issued', 'Drafts issued') }}: <strong>{{ result.issued ?? 0 }}</strong></div>
          <div>{{ t.t('dialogs.generate_invoice.created', 'Invoices created') }}: <strong>{{ result.created }}</strong></div>
          <div v-for="(count, reason) in result.skipped" :key="reason">
            {{ skipLabel(reason) }}: <strong>{{ count }}</strong>
          </div>
        </VAlert>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" :disabled="pending" @click="isDialogVisible = false">
          {{ result ? t.t('common.close', 'Close') : t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn :loading="pending" prepend-icon="mdi-file-document-outline" @click="handleGenerate">
          {{ t.t('dialogs.generate_invoice.generate', 'Generate') }}
        </VBtn>
      </VCardText>
    </VCard>
  </VDialog>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import BranchZonesFields from "@/components/customs/branch/BranchZonesFields.vue";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  billingPeriodId: { type: [Number, String], default: null },
  // Start from the list's branch / zones (billing periods page).
  branchId: { type: [Number, String], default: null },
  zoneIds: { type: Array, default: () => [] },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const form = ref();
const billingPeriodId = ref(null);
const branchId = ref(null);
const zoneIds = ref([]);

const periods = ref([]);
const zones = ref([]);
// The picked branch's periods (each branch has its own); picking a period
// with no branch chosen takes the period's branch.
const branchPeriods = computed(() => (branchId.value ? periods.value.filter((p) => p.branch_id === Number(branchId.value)) : periods.value));
watch(branchId, () => {
  if (billingPeriodId.value && !branchPeriods.value.some((p) => p.id === billingPeriodId.value)) {
    billingPeriodId.value = (branchPeriods.value.find((p) => !p.is_closed) ?? branchPeriods.value[0])?.id ?? null;
  }
});
watch(billingPeriodId, (id) => {
  const p = periods.value.find((x) => x.id === id);
  if (p && !branchId.value) branchId.value = p.branch_id;
});
const result = ref(null);
const loading = ref(false);
const pending = ref(false);

const skipLabel = (reason) =>
  ({
    already_invoiced: t.t("dialogs.generate_invoice.skip_already", "Skipped — connection already invoiced"),
    no_connection: t.t("dialogs.generate_invoice.skip_connection", "Skipped — meter not on a connection"),
    no_tariff: t.t("dialogs.generate_invoice.skip_no_tariff", "Skipped — no matching tariff (or it has no price blocks)"),
  })[reason] ?? reason;

const onOpen = async () => {
  result.value = null;
  branchId.value = props.branchId;
  zoneIds.value = [...props.zoneIds];
  billingPeriodId.value = props.billingPeriodId;
  loading.value = true;
  try {
    const [periodRes, zoneRes] = await Promise.all([
      axiosInstance.get("/billing-period/options?open_only=1"),
      axiosInstance.get("/zone/options"),
    ]);
    periods.value = periodRes.data.data;
    zones.value = zoneRes.data.data;
    if (!periods.value.some((p) => p.id === billingPeriodId.value)) billingPeriodId.value = periods.value[0]?.id ?? null;
  } catch (error) {
    console.error("Error loading options:", error);
  } finally {
    loading.value = false;
  }
};

watch(isDialogVisible, (value, old) => {
  if (value && !old) onOpen();
});

const handleGenerate = async () => {
  const { valid } = await form.value.validate();
  if (!valid) return;
  pending.value = true;
  try {
    const res = await axiosInstance.post("/invoice/generate", {
      billing_period_id: billingPeriodId.value,
      branch_id: branchId.value,
      zone_ids: zoneIds.value,
    });
    result.value = res.data.data;
    await props.refetch();
  } catch (error) {
    console.error("Error generating invoices:", error);
  } finally {
    pending.value = false;
  }
};
</script>
