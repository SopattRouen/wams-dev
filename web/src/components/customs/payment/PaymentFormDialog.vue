<template>
  <FormDrawer v-model="isDialogVisible" persistent max-width="760">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard :title="t.t('dialogs.payment.create_title', 'Receive Payment')" :loading="loading">
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12">
              <RemoteSelect
                v-model="data.customer_id"
                url="/customer/options"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.payment.customer', 'Customer')"
                @update:model-value="loadOutstanding"
              />
            </VCol>
          </VRow>

          <!-- 👉 Outstanding invoices -->
          <div v-if="data.customer_id" class="mt-5 mb-6">
            <div class="d-flex align-center justify-space-between mb-3">
              <h6 class="text-h6">{{ t.t('dialogs.payment.outstanding', 'Invoices to pay') }}</h6>
              <span class="text-body-2">
                {{ t.t('dialogs.payment.total_owed', 'Total owed') }}: <strong>{{ riel(totalOwed) }} ៛</strong>
              </span>
            </div>
            <VAlert v-if="!invoices.length && !loadingInvoices" type="success">
              {{ t.t('dialogs.payment.nothing_owed', 'This customer has nothing to pay.') }}
            </VAlert>
            <VTable v-else class="border rounded-lg pay-table">
              <thead>
                <tr>
                  <th style="inline-size: 44px" class="pe-0" />
                  <th>{{ t.t('dialogs.payment.invoice', 'Invoice') }}</th>
                  <th>{{ t.t('dialogs.payment.location', 'Location') }}</th>
                  <th>{{ t.t('dialogs.payment.due_date', 'Due') }}</th>
                  <th class="text-end">{{ t.t('dialogs.payment.remaining', 'Remaining') }}</th>
                  <th style="min-inline-size: 150px">{{ t.t('dialogs.payment.pay_now', 'Pay now') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="inv in invoices" :key="inv.id" :class="{ 'text-disabled': !Number(allocations[inv.id]) }">
                  <!-- Ticked = pay it (all that remains); unticked = not this time -->
                  <td class="pe-0">
                    <VCheckbox :model-value="Number(allocations[inv.id]) > 0" hide-details density="compact" @update:model-value="(on) => toggleInvoice(inv, on)" />
                  </td>
                  <td class="font-weight-medium">{{ inv.invoice_number }}</td>
                  <td>{{ inv.location_code }}</td>
                  <td>{{ formatDateBySelectedFormat(inv.due_date, false) }}</td>
                  <td class="text-end font-weight-medium">{{ riel(inv.remaining) }}</td>
                  <td>
                    <VTextField
                      v-model.number="allocations[inv.id]"
                      type="number"
                      min="0"
                      :max="inv.remaining"
                      density="compact"
                      class="pay-input"
                      hide-details
                      suffix="៛"
                      @update:model-value="syncAmount"
                    />
                  </td>
                </tr>
              </tbody>
            </VTable>
          </div>

          <VRow>
            <VCol cols="12" sm="6">
              <VTextField
                v-model.number="data.amount"
                type="number"
                min="1"
                suffix="៛"
                :rules="[requiredValidator, matchesAllocations]"
                :label="t.t('dialogs.payment.amount', 'Amount')"
                @update:model-value="spreadAmount"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <AppDateTimePicker v-model="data.payment_date" :rules="[requiredValidator]" :label="t.t('dialogs.payment.payment_date', 'Payment Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
            <VCol cols="12" sm="6">
              <VSelect
                v-model="data.payment_channel_id"
                :items="channels"
                item-title="name"
                item-value="id"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.payment.channel', 'Payment Channel')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.reference_number" :label="t.t('dialogs.payment.reference', 'Reference / Transaction ID')" />
            </VCol>
            <VCol cols="12">
              <VTextField v-model="data.notes" :label="t.t('common.notes', 'Notes')" />
            </VCol>
          </VRow>
        </VForm>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" :disabled="pending" @click="isDialogVisible = false">
          {{ t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn :loading="pending" :disabled="!invoices.length" prepend-icon="mdi-cash" @click="handleSave">
          {{ t.t('dialogs.payment.save', 'Save Payment') }}
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
  <PaymentReceiptDialog v-model="receiptOpen" :item-id="receiptId" />
</template>

<script setup>
import { localToday } from "@/utils/today";
import { requiredValidator } from "@/@core/utils/validators";
import PaymentReceiptDialog from "@/components/customs/payment/PaymentReceiptDialog.vue";
import RemoteSelect from "@/components/customs/water/RemoteSelect.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { riel } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  customerId: { type: [Number, String], default: null },
  // Pay only this invoice (the others start unticked).
  invoiceId: { type: [Number, String], default: null },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

//::::::::::::::::::::::::::::::::::::: STATES
const blank = () => ({
  customer_id: props.customerId,
  payment_channel_id: null,
  amount: null,
  payment_date: localToday(),
  reference_number: "",
  notes: "",
});
const form = ref();
const data = ref(blank());
const invoices = ref([]);
const allocations = ref({});
const channels = ref([]);
const loading = ref(false);
const loadingInvoices = ref(false);
const pending = ref(false);
const receiptOpen = ref(false);
const receiptId = ref(null);

const totalOwed = computed(() => invoices.value.reduce((sum, i) => sum + i.remaining, 0));
const allocatedTotal = computed(() => Object.values(allocations.value).reduce((s, v) => s + (Number(v) || 0), 0));
const matchesAllocations = (v) =>
  Number(v) === allocatedTotal.value || t.t("dialogs.payment.must_match", "Must equal the amounts paid on the invoices");

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
// Amount typed → spread over the invoices, earliest due first.
const spreadAmount = (value) => {
  let left = Number(value) || 0;
  const next = {};
  for (const inv of invoices.value) {
    const part = Math.min(left, inv.remaining);
    next[inv.id] = part;
    left -= part;
  }
  allocations.value = next;
};

// Tick / untick an invoice: pay all that remains on it, or nothing.
const toggleInvoice = (inv, on) => {
  allocations.value = { ...allocations.value, [inv.id]: on ? inv.remaining : 0 };
  syncAmount();
};

// Per-invoice amount edited → amount follows.
const syncAmount = () => {
  data.value.amount = allocatedTotal.value;
};

const loadOutstanding = async () => {
  invoices.value = [];
  allocations.value = {};
  data.value.amount = null;
  if (!data.value.customer_id) return;
  loadingInvoices.value = true;
  try {
    const res = await axiosInstance.get(`/invoice/outstanding?customer_id=${data.value.customer_id}`);
    invoices.value = res.data.data;
    const only = invoices.value.find((i) => i.id === Number(props.invoiceId));
    if (only) {
      // One invoice asked for: only it, in full.
      allocations.value = Object.fromEntries(invoices.value.map((i) => [i.id, i.id === only.id ? i.remaining : 0]));
      syncAmount();
    } else {
      // Default: pay everything owed.
      spreadAmount(totalOwed.value);
      data.value.amount = totalOwed.value || null;
    }
  } catch (error) {
    console.error("Error loading invoices:", error);
  } finally {
    loadingInvoices.value = false;
  }
};

const onOpen = async () => {
  data.value = blank();
  invoices.value = [];
  allocations.value = {};
  form.value?.resetValidation();
  loading.value = true;
  try {
    const channelRes = await axiosInstance.get("/payment-channel/options");
    channels.value = channelRes.data.data;
    data.value.payment_channel_id = channels.value[0]?.id ?? null;
    if (data.value.customer_id) await loadOutstanding();
  } catch (error) {
    console.error("Error loading options:", error);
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
    const payload = {
      ...data.value,
      allocations: Object.entries(allocations.value)
        .filter(([, amount]) => Number(amount) > 0)
        .map(([invoice_id, amount]) => ({ invoice_id: Number(invoice_id), amount: Number(amount) })),
    };
    const res = await axiosInstance.post("/payment", payload);
    trigger(`${t.t("dialogs.payment.saved", "Payment saved")} — ${res.data.data.receipt_number}`);
    isDialogVisible.value = false;
    receiptId.value = res.data.data.id;
    receiptOpen.value = true;
    await props.refetch();
  } catch (error) {
    console.error("Error saving payment:", error);
  } finally {
    pending.value = false;
  }
};
</script>

<style scoped>
/* Invoices to pay: room around each cell, values kept on one line. */
.pay-table th,
.pay-table td {
  padding-inline: 14px !important;
  white-space: nowrap;
}
.pay-table td {
  padding-block: 10px !important;
}
/* Pay now: wide enough for the whole amount, no spinner arrows over it. */
.pay-input {
  min-inline-size: 130px;
}
.pay-input :deep(input) {
  text-align: end;
  -moz-appearance: textfield;
}
.pay-input :deep(input::-webkit-outer-spin-button),
.pay-input :deep(input::-webkit-inner-spin-button) {
  margin: 0;
  -webkit-appearance: none;
}
</style>
