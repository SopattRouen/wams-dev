<template>
  <VDialog v-model="isDialogVisible" max-width="900" scrollable>
    <DialogCloseBtn @click="isDialogVisible = false" />
    <VCard :loading="loading">
      <!-- 👉 Its unpaid balance is now owed on a newer invoice -->
      <VAlert v-if="invoice?.carried_to" type="info" variant="tonal" class="ma-5 mb-0 me-14" icon="mdi-swap-horizontal">
        {{ t.t('dialogs.invoice.carried_note', 'The unpaid balance of this invoice was carried as debt into invoice') }}
        <a href="#" class="font-weight-bold" @click.prevent="load(true, invoice.carried_to.id)">{{ invoice.carried_to.invoice_number }}</a>.
        {{ t.t('dialogs.invoice.carried_pay', 'Collect payment on that invoice.') }}
      </VAlert>
      <!-- 👉 Where it is: branch and zone (on screen only, not printed) -->
      <VCardText v-if="invoice && (invoice.branch || invoice.connection?.zone)" class="d-flex align-center flex-wrap gap-x-5 gap-y-1 pb-0 pe-14 text-body-2">
        <span v-if="invoice.branch" class="d-inline-flex align-center gap-1">
          <VIcon icon="mdi-office-building-outline" size="18" color="primary" />
          <span class="text-medium-emphasis">{{ t.t('common.branch', 'Branch') }}:</span>
          <span class="font-weight-medium">{{ invoice.branch.name_kh }}</span>
        </span>
        <span v-if="invoice.connection?.zone" class="d-inline-flex align-center gap-1">
          <VIcon icon="mdi-map-marker-outline" size="18" color="primary" />
          <span class="text-medium-emphasis">{{ t.t('pages.invoices.zone', 'Zone') }}:</span>
          <span class="font-weight-medium">{{ invoice.connection.zone.code }} - {{ invoice.connection.zone.name }}</span>
        </span>
      </VCardText>
      <!-- 👉 The paper invoice, exactly as printed -->
      <VCardText v-if="invoice" class="paper-preview">
        <div class="paper-page paper-a4">
          <InvoicePrintSheet ref="sheetRef" :invoice="invoice" :company="company" :channels="channels" />
        </div>
      </VCardText>

      <VDivider />

      <VCardText class="d-flex align-center gap-3 flex-wrap pa-5">
        <!-- 👉 Receipts of this invoice: one button, the list in a menu -->
        <VBtn
          v-if="receipts.length"
          variant="tonal"
          color="secondary"
          prepend-icon="mdi-receipt-text-outline"
        >
          {{ t.t('dialogs.invoice.receipts', 'Receipts') }}
          <VChip size="x-small" color="primary" variant="flat" class="ms-2">{{ receipts.length }}</VChip>
          <VIcon icon="mdi-chevron-up" end />

          <VMenu activator="parent" location="top start" offset="8">
            <VList class="pa-1 rounded-lg receipt-menu" min-width="380">
              <VListSubheader>
                {{ t.t('dialogs.invoice.receipts', 'Receipts') }}
                · {{ t.t('dialogs.invoice.paid_total', 'Paid') }} {{ riel(paidTotal) }} ៛
              </VListSubheader>
              <VListItem
                v-for="r in receipts"
                :key="r.id"
                rounded="lg"
                :class="{ 'receipt-reversed': r.status === 'reversed' }"
                @click="openReceipt(r.paymentId)"
              >
                <template #prepend>
                  <VAvatar size="34" rounded="lg" :color="waterColor('paymentStatus', r.status)" variant="tonal">
                    <VIcon icon="mdi-receipt-text-outline" size="18" />
                  </VAvatar>
                </template>
                <VListItemTitle class="font-weight-medium">{{ r.number }}</VListItemTitle>
                <VListItemSubtitle>{{ r.date }}<span v-if="r.channel"> · {{ r.channel }}</span></VListItemSubtitle>
                <template #append>
                  <div class="text-end ms-4">
                    <div class="font-weight-medium text-no-wrap">{{ riel(r.amount) }} ៛</div>
                    <VChip size="x-small" :color="waterColor('paymentStatus', r.status)">{{ waterLabel('paymentStatus', r.status) }}</VChip>
                  </div>
                </template>
              </VListItem>
            </VList>
          </VMenu>
        </VBtn>
        <VSpacer />
        <VBtn color="secondary" variant="tonal" @click="isDialogVisible = false">{{ t.t('common.close', 'Close') }}</VBtn>
        <VBtn v-if="canIssue" color="info" prepend-icon="mdi-send-outline" :loading="issuing" @click="issueThis">
          {{ t.t('pages.invoices.issue', 'Issue Invoice') }}
        </VBtn>
        <VBtn v-if="canUnissue" variant="tonal" color="warning" prepend-icon="mdi-file-undo-outline" :loading="unissuing" @click="unissueThis">
          {{ t.t('pages.invoices.unissue', 'Back to Draft') }}
        </VBtn>
        <VBtn v-if="canReceive" color="success" prepend-icon="mdi-cash" @click="paymentOpen = true">
          {{ t.t('pages.invoices.receive_payment', 'Receive Payment') }}
        </VBtn>
        <VBtn prepend-icon="mdi-printer-outline" :disabled="!invoice" @click="print">{{ t.t('common.print', 'Print') }}</VBtn>
      </VCardText>
    </VCard>
    <PaymentReceiptDialog v-model="receiptOpen" :item-id="receiptId" />
    <PaymentFormDialog v-if="invoice" v-model="paymentOpen" :customer-id="invoice.customer_id" :refetch="afterPayment" />
  </VDialog>
</template>

<script setup>
import InvoicePrintSheet from "@/components/customs/invoice/InvoicePrintSheet.vue";
import PaymentFormDialog from "@/components/customs/payment/PaymentFormDialog.vue";
import PaymentReceiptDialog from "@/components/customs/payment/PaymentReceiptDialog.vue";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { printElement } from "@/utils/printElement";
import { formatDateBySelectedFormat } from "@/utils/format";
import { riel, waterColor, waterLabel } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  // Called after a payment is received here, so the list behind can refresh.
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const invoice = ref(null);
const company = ref(null);
const channels = ref([]);
const loading = ref(false);
const sheetRef = ref();

// fresh = false keeps the current invoice on screen while reloading (after a
// payment), so the payment form and its receipt stay open.
// id: open another invoice in the same dialog (the one a balance was carried into).
const load = async (fresh = true, id = null) => {
  if (fresh) invoice.value = null;
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/invoice/${id ?? invoice.value?.id ?? props.itemId}`);
    invoice.value = res.data.data;
    company.value = res.data.company;
    channels.value = res.data.channels;
  } catch (error) {
    console.error("Error loading invoice:", error);
  } finally {
    loading.value = false;
  }
};

watch(isDialogVisible, (value, old) => {
  if (value && !old && props.itemId) load(true, props.itemId);
});

// One row per payment, newest first; reversed ones don't count as paid.
const receipts = computed(() =>
  (invoice.value?.allocations ?? [])
    .map((a) => ({
      id: a.id,
      paymentId: a.payment_id,
      number: a.payment?.receipt_number,
      date: a.payment?.payment_date ? formatDateBySelectedFormat(a.payment.payment_date, false) : "",
      sortKey: a.payment?.payment_date ?? "",
      channel: a.payment?.payment_channel?.name,
      amount: a.amount,
      status: a.payment?.status,
    }))
    .sort((x, y) => String(y.sortKey).localeCompare(String(x.sortKey)) || y.id - x.id),
);
const paidTotal = computed(() => receipts.value.filter((r) => r.status === "completed").reduce((sum, r) => sum + Number(r.amount || 0), 0));

const receiptOpen = ref(false);
const receiptId = ref(null);
const openReceipt = (id) => {
  receiptId.value = id;
  receiptOpen.value = true;
};

// Receive payment: only while something is still owed on it.
const paymentOpen = ref(false);
const canReceive = computed(() => {
  const i = invoice.value;

  return !!i && hasPermission("create-payments") && !["cancelled", "draft"].includes(i.status) && !i.carried_to && i.total_due - i.amount_paid > 0;
});

// A draft (made from the meter reading) waits for the accountant to issue it.
const canIssue = computed(() => invoice.value?.status === "draft" && !invoice.value?.billing_period?.is_closed && hasPermission("generate-invoices"));
const issuing = ref(false);
const issueThis = async () => {
  issuing.value = true;
  try {
    await axiosInstance.post("/invoice/issue", { ids: [invoice.value.id] });
    await load(false);
    props.refetch();
  } catch (error) {
    console.error("Error issuing invoice:", error);
  } finally {
    issuing.value = false;
  }
};
// Undo "issue" while nothing depends on it (no payment, open period, not carried).
const canUnissue = computed(() => {
  const i = invoice.value;

  return !!i && hasPermission("generate-invoices") && ["issued", "overdue"].includes(i.status)
    && !i.amount_paid && !i.carried_to && !i.billing_period?.is_closed;
});
const unissuing = ref(false);
const unissueThis = async () => {
  unissuing.value = true;
  try {
    await axiosInstance.post("/invoice/unissue", { ids: [invoice.value.id] });
    await load(false);
    props.refetch();
  } catch (error) {
    console.error("Error moving invoice back to draft:", error);
  } finally {
    unissuing.value = false;
  }
};

const afterPayment = () => {
  load(false);
  props.refetch();
};

const print = () => printElement(sheetRef.value, invoice.value?.invoice_number, { margin: "8mm" });
</script>

<style scoped>
.receipt-reversed {
  opacity: 0.6;
}

.receipt-reversed :deep(.v-list-item-title) {
  text-decoration: line-through;
}
</style>
