<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="2">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('common.search', 'Search')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="billingPeriodId" :items="branchPeriods" item-title="title" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.invoices.period', 'Billing Period')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="channelId" :items="channels" item-title="name" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.payments.channel', 'Channel')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="status" :items="waterOptions('paymentStatus')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('common.status', 'Status')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <AppDateTimePicker v-model="dateRange" clearable :label="t.t('pages.payments.payment_dates', 'Payment Dates')" clear-icon="mdi-close" floating-label :config="{ dateFormat: 'Y-m-d', mode: 'range' }" />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="fetch">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-if="hasPermission('create-payments')" v-tooltip="t.t('pages.payments.add', 'Receive Payment')" icon rounded="sm" @click="dialogForm = true">
                <VIcon icon="mdi-plus" />
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />
      <ListTable
        :grid="listView === 'grid'"
        :items-per-page="perPage"
        :page="page"
        :items-length="total"
        :headers="headers"
        :items="items"
        :loading="loading"
        :items-per-page-options="[10, 20, 50, 100]"
        @update:page="onPage"
        @update:items-per-page="onPerPage"
      >
        <template #item.receipt_number="{ item }">
          <a href="#" class="font-weight-medium" @click.prevent="openReceipt(item)">{{ item.receipt_number }}</a>
        </template>
        <template #item.payment_date="{ item }">
          <span class="text-no-wrap">{{ payDate(item.payment_date) }}</span>
        </template>
        <template #item.customer_code="{ item }">{{ item.customer?.customer_code ?? '-' }}</template>
        <template #item.customer="{ item }">{{ item.customer?.full_name ?? '-' }}</template>
        <template #item.channel="{ item }">
          {{ item.payment_channel?.name ?? '-' }}
        </template>
        <template #item.reference="{ item }">
          <span class="text-no-wrap">{{ item.reference_number || '-' }}</span>
        </template>
        <!-- Each invoice it pays (one per connection): number, location, amount. -->
        <template #item.invoices="{ item }">
          <div class="pay-lines">
            <div v-for="a in item.allocations" :key="a.id" class="pay-line gap-2">
              <a href="#" class="font-weight-medium" @click.prevent="openInvoice(a.invoice)">{{ a.invoice?.invoice_number }}</a>
              <span class="text-medium-emphasis">· {{ a.invoice?.location_code ?? '-' }}</span>
              <span v-if="a.invoice?.billing_period" class="text-caption text-medium-emphasis">
                ({{ String(a.invoice.billing_period.month).padStart(2, '0') }}/{{ a.invoice.billing_period.year }})
              </span>
              <VSpacer />
              <span>{{ riel(a.amount) }} ៛</span>
            </div>
            <span v-if="!item.allocations?.length" class="text-medium-emphasis">-</span>
          </div>
        </template>
        <template #item.amount="{ item }">
          <strong :class="item.status === 'reversed' ? 'text-decoration-line-through text-medium-emphasis' : ''">{{ riel(item.amount) }} ៛</strong>
        </template>
        <template #item.receiver="{ item }">{{ item.entered_by_user?.name ?? item.receiver?.full_name ?? '-' }}</template>
        <template #item.status="{ item }">
          <VChip :color="waterColor('paymentStatus', item.status)">{{ waterLabel('paymentStatus', item.status) }}</VChip>
        </template>
        <template #item.action="{ item }">
          <div class="d-flex align-center gap-1">
            <VBtn v-tooltip="t.t('common.view', 'View')" icon variant="text" color="info" @click="openView(item)">
              <VIcon icon="mdi-eye-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('pages.payments.receipt_print', 'Receipt')" icon variant="text" @click="openReceipt(item)">
              <VIcon icon="mdi-receipt-text-outline" />
            </VBtn>
            <VBtn
              v-if="hasPermission('reverse-payments') && item.status !== 'reversed'"
              v-tooltip="t.t('pages.payments.reverse', 'Reverse')"
              icon
              variant="text"
              color="error"
              @click="reverse(item)"
            >
              <VIcon icon="mdi-undo" />
            </VBtn>
          </div>
        </template>
        <!-- 👉 Card view: one card per receipt, a line per invoice it pays -->
        <template #card="{ item }">
          <VCard variant="outlined" class="pay-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="grey-lighten-3">
                  <VIcon icon="mdi-cash-multiple" size="24" class="text-medium-emphasis" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ item.customer?.full_name ?? '-' }}</span>
                    <span v-if="item.customer?.customer_code" class="text-medium-emphasis text-no-wrap">· {{ item.customer.customer_code }}</span>
                    <VSpacer />
                    <VChip size="small" variant="tonal" color="secondary" class="font-weight-bold flex-shrink-0">{{ payDate(item.payment_date) }}</VChip>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="waterColor('paymentStatus', item.status)" variant="tonal" size="small">{{ waterLabel('paymentStatus', item.status) }}</VChip>
                    <a href="#" class="text-body-2 font-weight-medium" @click.prevent="openReceipt(item)">{{ item.receipt_number }}</a>
                    <span v-if="item.payment_channel" class="d-flex align-center gap-1 text-body-2 text-medium-emphasis">
                      <VIcon icon="mdi-bank-outline" size="16" />{{ item.payment_channel.name }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- One line per invoice paid: number · location (period), amount -->
              <div class="pay-card-box mt-3">
                <div v-for="a in item.allocations" :key="a.id" class="pay-card-row">
                  <!-- One line: location, then the invoice number (cut first when short of room) -->
                  <span class="d-flex align-center gap-2 pay-card-left">
                    <b class="text-high-emphasis text-no-wrap">{{ a.invoice?.location_code ?? '-' }}</b>
                    <a
                      v-tooltip="a.invoice?.billing_period ? `${String(a.invoice.billing_period.month).padStart(2, '0')}/${a.invoice.billing_period.year}` : undefined"
                      href="#"
                      class="text-caption font-weight-medium text-truncate"
                      @click.prevent="openInvoice(a.invoice)"
                    >{{ a.invoice?.invoice_number }}</a>
                  </span>
                  <span class="flex-shrink-0 font-weight-medium">{{ riel(a.amount) }} ៛</span>
                </div>
                <div class="pay-card-row" :class="{ 'pay-card-total': item.allocations?.length }">
                  <span>{{ t.t('pages.payments.amount', 'Amount') }}</span>
                  <span class="font-weight-bold text-primary" :class="{ 'text-decoration-line-through text-medium-emphasis': item.status === 'reversed' }">{{ riel(item.amount) }} ៛</span>
                </div>
              </div>
            </VCardText>

            <VSpacer />
            <VDivider class="mx-4" />
            <VCardActions class="px-4 py-3">
              <VBtn variant="tonal" color="primary" size="small" prepend-icon="mdi-eye-outline" @click="openView(item)">{{ t.t('common.view', 'View') }}</VBtn>
              <VSpacer />
              <VBtn v-tooltip="t.t('pages.payments.receipt_print', 'Receipt')" icon variant="tonal" color="info" rounded="lg" size="small" @click="openReceipt(item)">
                <VIcon icon="mdi-receipt-text-outline" />
              </VBtn>
              <VBtn
                v-if="hasPermission('reverse-payments') && item.status !== 'reversed'"
                v-tooltip="t.t('pages.payments.reverse', 'Reverse')"
                icon
                variant="tonal"
                color="error"
                rounded="lg"
                size="small"
                @click="reverse(item)"
              >
                <VIcon icon="mdi-undo" />
              </VBtn>
            </VCardActions>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <PaymentFormDialog v-model="dialogForm" :refetch="fetch" />
    <PaymentReceiptDialog v-model="dialogReceipt" :item-id="receiptId" />
    <DetailDrawer v-model="dialogView" :url="viewUrl" :build="paymentDetail" />
    <InvoiceDetailDialog v-model="dialogInvoice" :item-id="invoiceId" :refetch="fetch" />
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import InvoiceDetailDialog from "@/components/customs/invoice/InvoiceDetailDialog.vue";
import PaymentFormDialog from "@/components/customs/payment/PaymentFormDialog.vue";
import PaymentReceiptDialog from "@/components/customs/payment/PaymentReceiptDialog.vue";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import { paymentDetail } from "@/utils/detailViews";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { riel, waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { currentPeriodId, periodsOfBranch } from "@/utils/billingPeriod";
import { computed, onMounted, ref, watch } from "vue";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
// The period counts as a filter only when it isn't the current one.
const hasFilters = computed(
  () => billingPeriodId.value !== currentPeriodId(periods.value) || branchId.value || zoneIds.value.length || [searchQuery.value, channelId.value, status.value, dateRange.value].some((v) => v !== null && v !== undefined && v !== ""),
);
const clearFilters = () => {
  searchQuery.value = "";
  billingPeriodId.value = currentPeriodId(periods.value);
  branchId.value = null;
  zoneIds.value = [];
  channelId.value = null;
  status.value = null;
  dateRange.value = null;
};


// Date, plus the time only when one was recorded (not midnight).
const payDate = (value) => {
  const dt = new Date(value);
  const hasTime = !Number.isNaN(dt.getTime()) && (dt.getHours() || dt.getMinutes());

  return formatDateBySelectedFormat(value, !!hasTime);
};

const headers = computed(() => [
  { title: t.t("pages.payments.receipt", "Receipt"), key: "receipt_number", sortable: false },
  { title: t.t("pages.payments.pay_date", "Pay Date"), key: "payment_date", sortable: false },
  { title: t.t("pages.payments.customer_code", "Customer ID"), key: "customer_code", sortable: false },
  { title: t.t("pages.payments.customer", "Customer"), key: "customer", sortable: false },
  { title: t.t("pages.payments.channel", "Channel"), key: "channel", sortable: false },
  { title: t.t("pages.payments.reference", "Reference"), key: "reference", sortable: false },
  { title: t.t("pages.payments.invoices", "Invoices"), key: "invoices", sortable: false },
  { title: t.t("pages.payments.amount", "Amount"), key: "amount", sortable: false },
  { title: t.t("pages.payments.received_by", "Received By"), key: "receiver", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 150 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogForm = ref(false);
const dialogReceipt = ref(false);
const receiptId = ref(null);
const searchQuery = ref("");
const channelId = ref(null);
const status = ref(null);
// "Y-m-d to Y-m-d" (or one day while picking).
const dateRange = ref(null);
const dateFrom = computed(() => (dateRange.value ? String(dateRange.value).split(" to ")[0] : null));
const dateTo = computed(() => (dateRange.value ? String(dateRange.value).split(" to ").pop() : null));
// Payments of the period's invoices; starts on the current (open) period.
const billingPeriodId = ref(null);
const periods = ref([]);
const channels = ref([]);
// Branch + zones (empty = all): zones match the invoices a payment paid.
const branchId = ref(null);
const zoneIds = ref([]);
const zones = ref([]);
// The picked branch's periods; another branch picked moves to its current period.
const branchPeriods = computed(() => periodsOfBranch(periods.value, branchId.value));
watch(branchId, () => {
  if (billingPeriodId.value && !branchPeriods.value.some((p) => p.id === billingPeriodId.value)) {
    billingPeriodId.value = currentPeriodId(branchPeriods.value);
  }
});

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/payment",
  () => ({
    keyword: searchQuery.value,
    payment_channel_id: channelId.value,
    status: status.value,
    date_from: dateFrom.value,
    date_to: dateTo.value,
    billing_period_id: billingPeriodId.value,
    branch_id: branchId.value,
    zone_ids: zoneIds.value,
  }),
  [searchQuery, channelId, status, dateRange, billingPeriodId, branchId, zoneIds],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
// An invoice the payment covers: its own view / print.
const dialogInvoice = ref(false);
const invoiceId = ref(null);
const openInvoice = (invoice) => {
  if (!invoice) return;
  invoiceId.value = invoice.id;
  dialogInvoice.value = true;
};

const openReceipt = (item) => {
  receiptId.value = item.id;
  dialogReceipt.value = true;
};

const reverse = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("pages.payments.confirm_reverse_title", "Reverse Payment"),
    message: `${t.t("pages.payments.confirm_reverse", "The invoices it paid will be unpaid again.")} (${item.receipt_number})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.put(`/payment/${item.id}/reverse`);
    fetch();
  } catch (error) {
    console.error("Error reversing payment:", error);
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: VIEW DETAIL
const dialogView = ref(false);
const viewItem = ref(null);
const viewUrl = computed(() => (viewItem.value ? `/payment/${viewItem.value.id}` : ""));

const openView = (item) => {
  viewItem.value = item;
  dialogView.value = true;
};

onMounted(async () => {
  const [periodRes, channelRes, zoneRes] = await Promise.all([
    axiosInstance.get("/billing-period/options"),
    axiosInstance.get("/payment-channel/options"),
    axiosInstance.get("/zone/options"),
  ]);
  periods.value = periodRes.data.data;
  channels.value = channelRes.data.data;
  zones.value = zoneRes.data.data;
  // Changing the period fetches by itself.
  const current = currentPeriodId(periods.value);
  if (current) billingPeriodId.value = current;
  else fetch();
});
</script>

<style scoped>
/* A receipt paying several invoices: one line each. */
.pay-lines {
  display: flex;
  flex-direction: column;
  padding-block: 6px;
}
.pay-line {
  display: flex;
  align-items: center;
  min-block-size: 28px;
  white-space: nowrap;
}
.pay-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.pay-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 32px;
  white-space: nowrap;
}
.pay-card-left {
  flex: 1 1 auto;
  min-inline-size: 0;
}
.pay-card-total {
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  margin-block-start: 2px;
}
</style>
