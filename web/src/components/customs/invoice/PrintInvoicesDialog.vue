<template>
  <VDialog v-model="isDialogVisible" class="v-dialog-sm">
    <DialogCloseBtn @click="isDialogVisible = false" />
    <VCard :title="t.t('dialogs.print_invoices.title', 'Print Invoices')" :loading="loading">
      <VCardText>
        <p class="text-body-2 text-medium-emphasis">
          {{ t.t('dialogs.print_invoices.hint', 'Prints every invoice of the period, one per A4 page, in location order — to hand out branch by branch, zone by zone.') }}
          {{ t.t('dialogs.print_invoices.grouped_hint', 'A customer with several connections gets their invoices together.') }}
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
                :label="t.t('pages.invoices.period', 'Billing Period')"
              />
            </VCol>
            <VCol cols="12" class="py-0">
              <BranchZonesFields v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
            </VCol>
            <VCol cols="12" class="pb-0">
              <VSwitch v-model="unpaidOnly" hide-details :label="t.t('dialogs.print_invoices.unpaid_only', 'Only invoices still owed')" />
            </VCol>
            <VCol cols="12">
              <VSwitch v-model="withSummary" hide-details :label="t.t('dialogs.print_invoices.summary', 'Summary page for customers with several connections')" />
            </VCol>
          </VRow>
        </VForm>

        <VAlert v-if="printed !== null" class="mt-4" :type="printed ? 'success' : 'warning'">
          <template v-if="printed">{{ t.t('dialogs.print_invoices.sent', 'Invoices sent to print') }}: <strong>{{ printed }}</strong></template>
          <template v-else>{{ t.t('dialogs.print_invoices.none', 'No invoices to print for this period, branch and zones.') }}</template>
        </VAlert>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" @click="isDialogVisible = false">{{ t.t('common.close', 'Close') }}</VBtn>
        <VBtn prepend-icon="mdi-printer-outline" :loading="loading" @click="print">{{ t.t('common.print', 'Print') }}</VBtn>
      </VCardText>
    </VCard>

    <!-- The invoices to print, one sheet per page (not shown on screen). -->
    <div class="d-none">
      <div ref="batchRef" class="print-batch">
        <template v-for="group in groups" :key="group.key">
          <!-- Several connections: their summary first, then each invoice. -->
          <div v-if="withSummary && group.invoices.length > 1" class="print-page">
            <CustomerSummarySheet :invoices="group.invoices" :company="company" />
          </div>
          <div v-for="invoice in group.invoices" :key="invoice.id" class="print-page">
            <InvoicePrintSheet :invoice="invoice" :company="company" :channels="channels" />
          </div>
        </template>
      </div>
    </div>
  </VDialog>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import BranchZonesFields from "@/components/customs/branch/BranchZonesFields.vue";
import CustomerSummarySheet from "@/components/customs/invoice/CustomerSummarySheet.vue";
import InvoicePrintSheet from "@/components/customs/invoice/InvoicePrintSheet.vue";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { printElement } from "@/utils/printElement";
import { computed, nextTick, ref, watch } from "vue";

const t = useTranslateStore();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  // Start from the invoice list's current filters.
  billingPeriodId: { type: [Number, String], default: null },
  branchId: { type: [Number, String], default: null },
  zoneIds: { type: Array, default: () => [] },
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
const unpaidOnly = ref(false);
const withSummary = ref(true);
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
const loading = ref(false);
const printed = ref(null);

const invoices = ref([]);
const company = ref(null);
const channels = ref([]);
const batchRef = ref();
// The invoices by customer, in the order the server sent them (already together).
const groups = computed(() => {
  const list = [];
  for (const invoice of invoices.value) {
    const last = list[list.length - 1];
    if (last && last.customerId === invoice.customer_id) last.invoices.push(invoice);
    else list.push({ key: `${invoice.customer_id}-${invoice.id}`, customerId: invoice.customer_id, invoices: [invoice] });
  }
  return list;
});

const onOpen = async () => {
  printed.value = null;
  billingPeriodId.value = props.billingPeriodId;
  const [periodRes, zoneRes] = await Promise.all([axiosInstance.get("/billing-period/options"), axiosInstance.get("/zone/options")]);
  periods.value = periodRes.data.data;
  zones.value = zoneRes.data.data;
  // (After the zones load, so the branch's zones are known.)
  branchId.value = props.branchId;
  zoneIds.value = [...props.zoneIds];
  if (!billingPeriodId.value) billingPeriodId.value = periods.value[0]?.id ?? null;
};

watch(isDialogVisible, (value, old) => {
  if (value && !old) onOpen();
});

const print = async () => {
  const { valid } = await form.value.validate();
  if (!valid) return;

  loading.value = true;
  printed.value = null;
  try {
    const params = new URLSearchParams({ billing_period_id: billingPeriodId.value });
    if (branchId.value) params.append("branch_id", branchId.value);
    zoneIds.value.forEach((id) => params.append("zone_ids[]", id));
    if (unpaidOnly.value) params.append("unpaid_only", 1);
    const res = await axiosInstance.get(`/invoice/print-batch?${params}`);
    invoices.value = res.data.data;
    company.value = res.data.company;
    channels.value = res.data.channels;
    printed.value = invoices.value.length;
    if (!invoices.value.length) return;

    await nextTick();
    const period = periods.value.find((p) => p.id === billingPeriodId.value)?.title ?? "";
    // File name: the zone codes (or the branch, or "all").
    const picked = zones.value.filter((z) => zoneIds.value.includes(z.id)).map((z) => z.code);
    const zone = picked.length ? picked.join("-") : branchId.value ? `branch-${branchId.value}` : "all";
    printElement(batchRef.value, `invoices-${period}-${zone}`.replace(/[^\w-]+/g, "-"), { margin: "8mm" });
  } catch (error) {
    console.error("Error loading invoices to print:", error);
  } finally {
    loading.value = false;
  }
};
</script>
