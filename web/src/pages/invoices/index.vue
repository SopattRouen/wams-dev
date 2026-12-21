<template>
  <div>
    <ConfirmDialog ref="dialogRef" />
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField v-model="searchQuery" variant="outlined" prepend-inner-icon="mdi-magnify" clearable :label="t.t('pages.invoices.search', 'Search invoice, customer, location')" />
          </VCol>
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="billingPeriodId" :items="branchPeriods" item-title="title" item-value="id" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('pages.invoices.period', 'Billing Period')" />
          </VCol>
          <BranchZonesToolbar v-model:branch-id="branchId" v-model:zone-ids="zoneIds" :zones="zones" />
          <VCol cols="12" sm="6" md="2">
            <VSelect v-model="status" :items="waterOptions('invoiceStatus')" clearable clear-icon="mdi-close" variant="outlined" :label="t.t('common.status', 'Status')" />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearFilters">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="fetch">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <VBtn
                v-if="hasPermission('generate-invoices') && selectedPeriod && !selectedPeriod.is_closed"
                v-tooltip="t.t('pages.invoices.unissue_all', 'Back to draft (whole period)')"
                icon
                rounded="sm"
                variant="tonal"
                color="warning"
                :loading="unissuing"
                @click="unissueAll"
              >
                <VIcon icon="mdi-file-undo-outline" />
              </VBtn>
              <VBtn
                v-if="hasPermission('view-invoices')"
                v-tooltip="t.t('dialogs.print_invoices.title', 'Print Invoices')"
                icon
                rounded="sm"
                variant="tonal"
                color="primary"
                @click="dialogPrint = true"
              >
                <VIcon icon="mdi-printer-outline" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-if="hasPermission('generate-invoices')" prepend-icon="mdi-file-document-outline" @click="dialogGenerate = true">
                {{ t.t('pages.invoices.generate', 'Generate') }}
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <!-- 👉 Drafts made from the meter readings, waiting for the accountant -->
      <VAlert
        v-if="draftCount && hasPermission('generate-invoices')"
        type="info"
        icon="mdi-file-document-edit-outline"
        class="mx-5 mb-4"
      >
        <div class="d-flex align-center flex-wrap gap-3">
          <div class="me-auto">
            <strong>{{ draftCount }}</strong> {{ t.t('pages.invoices.drafts_waiting', 'draft invoice(s) from the meter readings are waiting to be issued.') }}
            <div class="text-body-2">{{ t.t('pages.invoices.drafts_hint', 'Check them, then issue: issued invoices can be paid and printed for customers.') }}</div>
          </div>
          <VBtn v-if="status !== 'draft'" variant="outlined" @click="status = 'draft'">
            {{ t.t('pages.invoices.show_drafts', 'Show drafts') }}
          </VBtn>
          <VBtn color="white" class="text-info" prepend-icon="mdi-send-outline" :loading="issuing" @click="issueAll">
            {{ t.t('pages.invoices.issue_all', 'Issue all') }} ({{ draftCount }})
          </VBtn>
        </div>
      </VAlert>

      <VDivider />
      <ListTable
        :grid="listView === 'grid'"
        class="table-nowrap"
        :items-per-page="perPage"
        :page="page"
        :items-length="total"
        :headers="headers"
        :items="rows"
        :loading="loading"
        :items-per-page-options="[10, 20, 50, 100]"
        @update:page="onPage"
        @update:items-per-page="onPerPage"
      >
        <!-- One row per customer and period: a line per invoice (one per
             connection), and their sum when there are several. -->
        <template #item.customer_code="{ item }">{{ item.customer?.customer_code ?? '-' }}</template>
        <template #item.customer="{ item }">
          <div class="d-flex flex-column">
            <span class="font-weight-medium">{{ item.customer?.full_name ?? '-' }}</span>
            <span class="text-caption text-medium-emphasis">{{ String(item.billing_period?.month).padStart(2, '0') }}/{{ item.billing_period?.year }}</span>
          </div>
        </template>
        <template #item.invoice_number="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line"><a href="#" class="font-weight-medium" @click.prevent="openDetail(x)">{{ x.invoice_number }}</a></div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">{{ t.t('common.total', 'Total') }} ({{ lines(item).length }})</div>
          </div>
        </template>
        <template #item.location_code="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line">{{ x.location_code ?? '-' }}</div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">&nbsp;</div>
          </div>
        </template>
        <template #item.consumption="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line">{{ riel(x.consumption) }} m³</div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">{{ riel(item.totals.consumption) }} m³</div>
          </div>
        </template>
        <template #item.current_charges="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line">{{ riel(x.current_charges) }}</div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">{{ riel(item.totals.current_charges) }}</div>
          </div>
        </template>
        <template #item.total_due="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line"><strong>{{ riel(x.total_due) }}</strong></div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">{{ riel(item.totals.total_due) }}</div>
          </div>
        </template>
        <template #item.amount_paid="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line"><span :class="x.amount_paid ? 'text-success' : 'text-medium-emphasis'">{{ riel(x.amount_paid) }}</span></div>
            <div v-if="hasTotal(item)" class="inv-line inv-total"><span :class="item.totals.amount_paid ? 'text-success' : ''">{{ riel(item.totals.amount_paid) }}</span></div>
          </div>
        </template>
        <template #item.due_date="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line"><span :class="isOverdue(x) ? 'text-error font-weight-medium' : ''">{{ d(x.due_date) }}</span></div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">&nbsp;</div>
          </div>
        </template>
        <template #item.status="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line">
              <VChip :color="waterColor('invoiceStatus', shownStatus(x))" size="small">{{ waterLabel('invoiceStatus', shownStatus(x)) }}</VChip>
              <!-- 👉 Unpaid balance moved into a newer invoice: pay that one -->
              <span v-if="x.carried_to" class="text-caption ms-2">
                {{ t.t('pages.invoices.carried_to', 'Moved to') }}
                <a href="#" class="font-weight-medium" @click.prevent="openDetail(x.carried_to)">{{ x.carried_to.invoice_number }}</a>
              </span>
            </div>
            <div v-if="hasTotal(item)" class="inv-line inv-total">&nbsp;</div>
          </div>
        </template>
        <template #item.action="{ item }">
          <div class="inv-lines">
            <div v-for="(x, i) in lines(item)" :key="i" class="inv-line">
              <VBtn v-tooltip="t.t('pages.invoices.view_print', 'View / Print')" icon variant="text" color="info" size="small" @click="openDetail(x)">
                <VIcon icon="mdi-eye-outline" />
              </VBtn>
              <RowMenu v-if="(hasPermission('generate-invoices') && canUnissue(x)) || (hasPermission('generate-invoices') && x.status === 'draft' && !x.billing_period?.is_closed) || (hasPermission('create-payments') && x.status !== 'draft' && x.amount_paid < x.total_due && !x.carried_to) || (hasPermission('delete-invoices') && !x.amount_paid && !x.billing_period?.is_closed)">
                <VListItem v-if="hasPermission('generate-invoices') && x.status === 'draft' && !x.billing_period?.is_closed" link prepend-icon="mdi-send-outline" @click="issue([x.id])">
                  <VListItemTitle>{{ t.t('pages.invoices.issue', 'Issue Invoice') }}</VListItemTitle>
                </VListItem>
                <VListItem v-if="hasPermission('generate-invoices') && canUnissue(x)" link class="text-warning" prepend-icon="mdi-file-undo-outline" @click="unissue(x)">
                  <VListItemTitle>{{ t.t('pages.invoices.unissue', 'Back to Draft') }}</VListItemTitle>
                </VListItem>
                <VListItem v-if="hasPermission('create-payments') && x.status !== 'draft' && x.amount_paid < x.total_due && !x.carried_to" link prepend-icon="mdi-cash" @click="receivePayment(x, hasTotal(item))">
                  <VListItemTitle>{{ hasTotal(item) ? t.t('pages.invoices.pay_this', 'Pay this invoice only') : t.t('pages.invoices.receive_payment', 'Receive Payment') }}</VListItemTitle>
                </VListItem>
                <VListItem v-if="hasPermission('delete-invoices') && !x.amount_paid && !x.billing_period?.is_closed" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(x)">
                  <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
                </VListItem>
              </RowMenu>
            </div>
            <!-- 👉 Several drafts: issue the customer's invoices together -->
            <div v-if="hasTotal(item)" class="inv-line inv-total">
              <VBtn
                v-if="hasPermission('generate-invoices') && drafts(item).length > 1"
                variant="tonal"
                size="small"
                prepend-icon="mdi-send-outline"
                :loading="issuing"
                @click="issue(drafts(item).map((x) => x.id))"
              >
                {{ t.t('pages.invoices.issue', 'Issue Invoice') }} ({{ drafts(item).length }})
              </VBtn>
            </div>
          </div>
        </template>
        <!-- 👉 Card view: one card per customer and period, a line per invoice -->
        <template #card="{ item }">
          <VCard variant="outlined" class="inv-card h-100 d-flex flex-column">
            <VCardText class="pb-3">
              <div class="d-flex align-start gap-3">
                <VAvatar size="48" rounded="lg" color="grey-lighten-3">
                  <VIcon :icon="lines(item).length > 1 ? 'mdi-file-document-multiple-outline' : 'mdi-file-document-outline'" size="24" class="text-medium-emphasis" />
                </VAvatar>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-center gap-2">
                    <span class="text-h6 text-primary font-weight-bold text-truncate">{{ item.customer?.full_name ?? '-' }}</span>
                    <span v-if="item.customer?.customer_code" class="text-medium-emphasis text-no-wrap">· {{ item.customer.customer_code }}</span>
                    <VSpacer />
                    <VChip size="small" variant="tonal" color="secondary" class="font-weight-bold flex-shrink-0">
                      {{ String(item.billing_period?.month).padStart(2, '0') }}/{{ item.billing_period?.year }}
                    </VChip>
                  </div>
                  <div class="d-flex align-center flex-wrap gap-2 mt-1">
                    <VChip :color="waterColor('invoiceStatus', cardStatus(item))" variant="tonal" size="small">{{ waterLabel('invoiceStatus', cardStatus(item)) }}</VChip>
                    <span class="d-flex align-center gap-1 text-body-2 text-medium-emphasis">
                      <VIcon icon="mdi-map-marker-outline" size="16" />{{ lines(item).length }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- One line per invoice: number · location, amount due, status -->
              <div class="inv-card-box mt-3">
                <div v-for="x in lines(item)" :key="x.id" class="inv-card-row">
                  <!-- One line: location, then the invoice number (cut first when short of room) -->
                  <span class="d-flex align-center gap-2 inv-card-left">
                    <b class="text-high-emphasis text-no-wrap">{{ x.location_code ?? '-' }}</b>
                    <a href="#" class="text-caption font-weight-medium text-truncate" @click.prevent="openDetail(x)">{{ x.invoice_number }}</a>
                  </span>
                  <span class="d-flex align-center flex-shrink-0">
                    <span class="font-weight-bold" :class="isOverdue(x) ? 'text-error' : 'text-primary'">{{ riel(x.total_due) }} ៛</span>
                    <VIcon v-tooltip="waterLabel('invoiceStatus', shownStatus(x))" icon="mdi-circle" size="9" :color="waterColor('invoiceStatus', shownStatus(x))" class="ms-2 me-1" />
                    <VBtn icon variant="text" size="x-small" color="medium-emphasis">
                      <VIcon icon="mdi-dots-vertical" />
                      <VMenu activator="parent">
                        <VList>
                          <VListItem link prepend-icon="mdi-eye-outline" @click="openDetail(x)">
                            <VListItemTitle>{{ t.t('pages.invoices.view_print', 'View / Print') }}</VListItemTitle>
                          </VListItem>
                          <VListItem v-if="hasPermission('generate-invoices') && x.status === 'draft' && !x.billing_period?.is_closed" link prepend-icon="mdi-send-outline" @click="issue([x.id])">
                            <VListItemTitle>{{ t.t('pages.invoices.issue', 'Issue Invoice') }}</VListItemTitle>
                          </VListItem>
                          <VListItem v-if="hasPermission('create-payments') && x.status !== 'draft' && x.amount_paid < x.total_due && !x.carried_to" link prepend-icon="mdi-cash" @click="receivePayment(x)">
                            <VListItemTitle>{{ t.t('pages.invoices.pay_this', 'Pay this invoice only') }}</VListItemTitle>
                          </VListItem>
                          <VListItem v-if="hasPermission('generate-invoices') && canUnissue(x)" link class="text-warning" prepend-icon="mdi-file-undo-outline" @click="unissue(x)">
                            <VListItemTitle>{{ t.t('pages.invoices.unissue', 'Back to Draft') }}</VListItemTitle>
                          </VListItem>
                          <VListItem v-if="hasPermission('delete-invoices') && !x.amount_paid && !x.billing_period?.is_closed" link class="text-error" prepend-icon="mdi-trash-can-outline" @click="remove(x)">
                            <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
                          </VListItem>
                        </VList>
                      </VMenu>
                    </VBtn>
                  </span>
                </div>
                <div v-if="hasTotal(item)" class="inv-card-row inv-card-total">
                  <span>{{ t.t('common.total', 'Total') }}</span>
                  <span class="font-weight-bold">{{ riel(item.totals.total_due) }} ៛</span>
                </div>
              </div>
            </VCardText>

            <!-- The customer's drafts issued together; a payment covers all their invoices -->
            <template v-if="drafts(item).length || payable(item)">
              <VSpacer />
              <VDivider class="mx-4" />
              <VCardActions class="px-4 py-3 gap-2">
                <VBtn v-if="hasPermission('generate-invoices') && drafts(item).length" variant="tonal" color="primary" size="small" prepend-icon="mdi-send-outline" :loading="issuing" @click="issue(drafts(item).map((x) => x.id))">
                  {{ t.t('pages.invoices.issue', 'Issue Invoice') }}<template v-if="drafts(item).length > 1">&nbsp;({{ drafts(item).length }})</template>
                </VBtn>
                <VBtn v-if="hasPermission('create-payments') && payable(item)" variant="tonal" color="success" size="small" prepend-icon="mdi-cash" @click="receivePayment(payable(item), false)">
                  {{ t.t('pages.invoices.receive_payment', 'Receive Payment') }}
                </VBtn>
              </VCardActions>
            </template>
          </VCard>
        </template>
      </ListTable>
    </VCard>

    <GenerateInvoiceDialog v-model="dialogGenerate" :billing-period-id="billingPeriodId" :refetch="refetchAll" />
    <PrintInvoicesDialog v-model="dialogPrint" :billing-period-id="billingPeriodId" :branch-id="branchId" :zone-ids="zoneIds" />
    <InvoiceDetailDialog v-model="dialogDetail" :item-id="selectedId" :refetch="refetchAll" />
    <PaymentFormDialog v-model="dialogPayment" :customer-id="selectedCustomerId" :invoice-id="selectedInvoiceId" :refetch="fetch" />
  </div>
</template>

<script setup>
import { localToday } from "@/utils/today";
import { useListView } from "@/composables/useListView";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import BranchZonesToolbar from "@/components/customs/branch/BranchZonesToolbar.vue";
import GenerateInvoiceDialog from "@/components/customs/invoice/GenerateInvoiceDialog.vue";
import PrintInvoicesDialog from "@/components/customs/invoice/PrintInvoicesDialog.vue";
import InvoiceDetailDialog from "@/components/customs/invoice/InvoiceDetailDialog.vue";
import PaymentFormDialog from "@/components/customs/payment/PaymentFormDialog.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useServerTable } from "@/composables/useServerTable";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { formatDateBySelectedFormat } from "@/utils/format";
import { hasPermission } from "@/utils/hasPermission";
import { riel, waterColor, waterLabel, waterOptions } from "@/utils/waterOptions";
import { currentPeriodId, periodsOfBranch } from "@/utils/billingPeriod";
import { computed, onMounted, ref, watch } from "vue";
import { useRoute } from "vue-router";

const t = useTranslateStore();
const listView = useListView();
// Toolbar: clear every filter at once.
// The period counts as a filter only when it isn't the current one.
const hasFilters = computed(
  () => billingPeriodId.value !== currentPeriodId(periods.value) || branchId.value || zoneIds.value.length || [searchQuery.value, status.value].some((v) => v !== null && v !== undefined && v !== ""),
);
const clearFilters = () => {
  searchQuery.value = "";
  billingPeriodId.value = currentPeriodId(periods.value);
  branchId.value = null;
  zoneIds.value = [];
  status.value = null;
};

const { trigger } = useSnackbar();
const route = useRoute();
const d = (v) => formatDateBySelectedFormat(v, false);

// One row / card per customer and period.
const rows = computed(() => items.value);
const customerHeaders = computed(() => [
  { title: t.t("pages.invoices.customer_code", "Customer ID"), key: "customer_code", sortable: false },
  { title: t.t("pages.invoices.customer", "Customer"), key: "customer", sortable: false },
]);
const invoiceHeader = computed(() => ({ title: t.t("pages.invoices.invoice", "Invoice"), key: "invoice_number", sortable: false }));
const headers = computed(() => [
  ...customerHeaders.value,
  invoiceHeader.value,
  { title: t.t("pages.invoices.location", "Location"), key: "location_code", sortable: false },
  { title: t.t("pages.invoices.consumption", "Usage"), key: "consumption", sortable: false },
  { title: t.t("pages.invoices.charges", "Charges (៛)"), key: "current_charges", sortable: false },
  { title: t.t("pages.invoices.total_due", "Total Due (៛)"), key: "total_due", sortable: false },
  { title: t.t("pages.invoices.paid", "Paid (៛)"), key: "amount_paid", sortable: false },
  { title: t.t("pages.invoices.due_date", "Due Date"), key: "due_date", sortable: false },
  { title: t.t("common.status", "Status"), key: "status", sortable: false },
  { title: t.t("common.actions", "Actions"), key: "action", sortable: false, width: 130 },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const dialogRef = ref();
const dialogGenerate = ref(false);
const dialogDetail = ref(false);
const dialogPayment = ref(false);
const selectedId = ref(null);
const selectedCustomerId = ref(null);
const searchQuery = ref("");
const billingPeriodId = ref(route.query.billing_period_id ? Number(route.query.billing_period_id) : null);
const customerId = ref(route.query.customer_id ? Number(route.query.customer_id) : null);
// Branch + zones: filter the list, and limit "issue all" / "back to draft".
const branchId = ref(null);
const zoneIds = ref([]);
const dialogPrint = ref(false);
const status = ref(null);
const periods = ref([]);
const zones = ref([]);
// The picked branch's periods; another branch picked moves to its current period.
const branchPeriods = computed(() => periodsOfBranch(periods.value, branchId.value));
watch(branchId, () => {
  if (billingPeriodId.value && !branchPeriods.value.some((p) => p.id === billingPeriodId.value)) {
    billingPeriodId.value = currentPeriodId(branchPeriods.value);
  }
});
// The branch / zones part of a request.
const zoneFilter = () => ({ branch_id: branchId.value || undefined, zone_ids: zoneIds.value.length ? zoneIds.value : undefined });

const { items, total, page, perPage, loading, fetch, onPage, onPerPage } = useServerTable(
  "/invoice",
  () => ({
    keyword: searchQuery.value,
    billing_period_id: billingPeriodId.value,
    customer_id: customerId.value,
    branch_id: branchId.value,
    zone_ids: zoneIds.value,
    status: status.value,
    // One row per customer and period (a customer with several connections
    // has several invoices).
    group: "customer",
  }),
  [searchQuery, billingPeriodId, branchId, zoneIds, status],
);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS
const today = localToday();
// Past due and unpaid (not when its balance was carried into a newer invoice).
const isOverdue = (item) => !item.carried_to && ["issued", "partially_paid", "overdue"].includes(item.status) && item.due_date < today;
const shownStatus = (item) => (item.carried_to ? "carried" : isOverdue(item) ? "overdue" : item.status);

// A row's invoices; the sum line shows when there are several.
const lines = (item) => item.invoices ?? [item];
const hasTotal = (item) => lines(item).length > 1;
// An invoice of the row still to pay (the payment form takes the customer).
const payable = (item) => lines(item).find((x) => x.status !== "draft" && x.amount_paid < x.total_due && !x.carried_to);
// The card's status: the most pressing of its invoices.
const STATUS_ORDER = ["overdue", "draft", "partially_paid", "issued", "carried", "paid", "cancelled"];
const cardStatus = (item) => lines(item).map(shownStatus).sort((a, b) => STATUS_ORDER.indexOf(a) - STATUS_ORDER.indexOf(b))[0];
const drafts = (item) => lines(item).filter((x) => x.status === "draft" && !x.billing_period?.is_closed);

const openDetail = (item) => {
  selectedId.value = item.id;
  dialogDetail.value = true;
};

// The customer's payment form; with an invoice, only that one is ticked.
const selectedInvoiceId = ref(null);
const receivePayment = (item, onlyThis = true) => {
  selectedCustomerId.value = item.customer_id;
  selectedInvoiceId.value = onlyThis ? item.id : null;
  dialogPayment.value = true;
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: DRAFTS → ISSUED
const draftCount = ref(0);
const issuing = ref(false);

// Drafts matching the period / zone filters (all open periods when none).
const loadDraftCount = async () => {
  if (!hasPermission("generate-invoices")) return;
  const params = new URLSearchParams({ status: "draft", per_page: 1 });
  if (billingPeriodId.value) params.append("billing_period_id", billingPeriodId.value);
  if (branchId.value) params.append("branch_id", branchId.value);
  zoneIds.value.forEach((id) => params.append("zone_ids[]", id));
  try {
    const res = await axiosInstance.get(`/invoice?${params.toString()}`);
    draftCount.value = res.data.meta?.total ?? res.data.total ?? 0;
  } catch (error) {
    console.error("Error counting drafts:", error);
  }
};

const refetchAll = () => Promise.all([fetch(), loadDraftCount()]);

const issue = async (ids) => {
  issuing.value = true;
  try {
    const res = await axiosInstance.post("/invoice/issue", { ids });
    trigger(`${t.t("pages.invoices.issued_n", "Issued")}: ${res.data.issued}`);
    refetchAll();
  } catch (error) {
    console.error("Error issuing invoices:", error);
  } finally {
    issuing.value = false;
  }
};

const issueAll = async () => {
  const confirm = await dialogRef.value.show({
    title: t.t("pages.invoices.issue_all", "Issue all"),
    message: `${t.t("pages.invoices.issue_confirm", "Issue these draft invoices? They can then be paid, and their readings are locked.")} (${draftCount.value})`,
    type: "info",
  });
  if (!confirm) return;
  issuing.value = true;
  try {
    const res = await axiosInstance.post("/invoice/issue", { billing_period_id: billingPeriodId.value, ...zoneFilter() });
    trigger(`${t.t("pages.invoices.issued_n", "Issued")}: ${res.data.issued}`);
    if (status.value === "draft") status.value = null;
    refetchAll();
  } catch (error) {
    console.error("Error issuing invoices:", error);
  } finally {
    issuing.value = false;
  }
};

watch([billingPeriodId, branchId, zoneIds], loadDraftCount);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ISSUED → BACK TO DRAFT
// Undo "issue": only unpaid, open period, and not carried into a newer invoice
// (the server checks again and says why when it can't).
const unissuing = ref(false);
const selectedPeriod = computed(() => periods.value.find((p) => p.id === billingPeriodId.value));
const canUnissue = (item) =>
  ["issued", "overdue"].includes(item.status) && !item.amount_paid && !item.carried_to && !item.billing_period?.is_closed;

const unissueDone = (data) => {
  const skipped = Object.values(data.skipped || {}).reduce((a, b) => a + b, 0);
  const msg = `${t.t("pages.invoices.unissued_n", "Back to draft")}: ${data.reverted}`
    + (skipped ? ` · ${t.t("pages.invoices.unissue_skipped", "Skipped (paid or carried)")}: ${skipped}` : "");
  trigger(msg, skipped && !data.reverted ? "warning" : "success");
  refetchAll();
};

const unissue = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("pages.invoices.unissue", "Back to Draft"),
    message: `${t.t("pages.invoices.unissue_confirm", "Move back to draft? It can't be paid until issued again, and its meter reading can be corrected.")} (${item.invoice_number})`,
    type: "warning",
  });
  if (!confirm) return;
  unissuing.value = true;
  try {
    const res = await axiosInstance.post("/invoice/unissue", { ids: [item.id] });
    unissueDone(res.data);
  } catch (error) {
    console.error("Error moving invoice back to draft:", error);
  } finally {
    unissuing.value = false;
  }
};

const unissueAll = async () => {
  const confirm = await dialogRef.value.show({
    title: t.t("pages.invoices.unissue_all", "Back to draft (whole period)"),
    message: `${t.t("pages.invoices.unissue_all_confirm", "Move every unpaid issued invoice of this period (and zone) back to draft? Paid ones and ones carried into a newer invoice are skipped.")} (${selectedPeriod.value?.title})`,
    type: "warning",
  });
  if (!confirm) return;
  unissuing.value = true;
  try {
    const res = await axiosInstance.post("/invoice/unissue", { billing_period_id: billingPeriodId.value, ...zoneFilter() });
    unissueDone(res.data);
  } catch (error) {
    console.error("Error moving invoices back to draft:", error);
  } finally {
    unissuing.value = false;
  }
};

const remove = async (item) => {
  const confirm = await dialogRef.value.show({
    title: t.t("common.confirm_delete", "Confirm Delete"),
    message: `${t.t("dialogs.confirm.are_you_sure", "Are you sure?")} (${item.invoice_number})`,
    type: "danger",
  });
  if (!confirm) return;
  try {
    await axiosInstance.delete(`/invoice/${item.id}`);
    refetchAll();
  } catch (error) {
    console.error("Error deleting invoice:", error);
  }
};

onMounted(async () => {
  const [periodRes, zoneRes] = await Promise.all([
    axiosInstance.get("/billing-period/options"),
    axiosInstance.get("/zone/options"),
  ]);
  periods.value = periodRes.data.data;
  zones.value = zoneRes.data.data;
  // Start on the current (open) period unless a link chose one; changing it
  // refetches by itself.
  if (billingPeriodId.value == null && !route.query.billing_period_id) {
    const current = currentPeriodId(periods.value);
    if (current) {
      billingPeriodId.value = current;
      return;
    }
  }
  refetchAll();
});
</script>

<style scoped>
/* A customer row: one line per invoice, the same height in every column. */
.inv-lines {
  display: flex;
  flex-direction: column;
  padding-block: 6px;
}
.inv-line {
  display: flex;
  align-items: center;
  min-block-size: 40px;
  white-space: nowrap;
}
.inv-card-box {
  border-radius: 10px;
  background: rgba(var(--v-theme-on-surface), 0.04);
  padding: 6px 12px;
}
.inv-card-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-block-size: 32px;
  white-space: nowrap;
}
.inv-card-left {
  flex: 1 1 auto;
  min-inline-size: 0;
}
.inv-card-total {
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  margin-block-start: 2px;
  font-weight: 600;
}
.inv-total {
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
  font-weight: 600;
}
</style>
