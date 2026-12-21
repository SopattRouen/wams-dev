<template>
  <VDialog v-model="isDialogVisible" class="v-dialog-lg" :persistent="busy">
    <DialogCloseBtn :disabled="busy" @click="close" />
    <VCard :loading="loading">
      <VCardItem class="pb-2">
        <VCardTitle>{{ t.t('dialogs.download_invoices.title', 'Download Invoices') }} · {{ periodLabel }}</VCardTitle>
        <VCardSubtitle>
          {{ period?.branch?.name_kh ?? '' }}
          <template v-if="summary.count"> · {{ summary.count }} {{ t.t('dialogs.download_invoices.invoices', 'invoices') }} · {{ riel(summary.total_due) }} ៛</template>
        </VCardSubtitle>
      </VCardItem>

      <VCardText>
        <p class="text-body-2 text-medium-emphasis mb-4">
          {{ t.t('dialogs.download_invoices.hint', 'Each invoice is saved as its own PDF (A4), named in walking order. "Download all" saves every invoice in one folder, plus "_All invoices" to print them in one go.') }}
          <template v-if="!pickFolder">
            {{ t.t('dialogs.download_invoices.zip_hint', 'This browser cannot save into a folder, so the folder comes as a .zip file.') }}
          </template>
        </p>

        <!-- 👉 Download all / progress -->
        <div class="d-flex align-center gap-3 flex-wrap mb-4">
          <VTextField
            v-model="keyword"
            hide-details
            clearable
            prepend-inner-icon="mdi-magnify"
            :placeholder="t.t('dialogs.download_invoices.search', 'Search invoice, customer or location')"
            style="min-inline-size: 220px; max-inline-size: 360px;"
            :disabled="busy"
          />
          <VSpacer />
          <VBtn
            variant="tonal"
            prepend-icon="mdi-folder-multiple-outline"
            :disabled="!summary.count || busy"
            :append-icon="running === 'all' ? 'mdi-timer-sand' : undefined"
            @click="downloadAll"
          >
            {{ t.t('dialogs.download_invoices.all', 'Download all') }} ({{ summary.count }})
          </VBtn>
          <VBtn
            prepend-icon="mdi-folder-download-outline"
            :disabled="!rows.length || busy || loading"
            :append-icon="running === 'page' ? 'mdi-timer-sand' : undefined"
            @click="downloadPage"
          >
            {{ t.t('dialogs.download_invoices.page', 'Download this page') }} ({{ pageRange }})
          </VBtn>
        </div>

        <VAlert v-if="allRunning" type="info" variant="tonal" class="mb-4">
          <div class="d-flex align-center gap-3">
            <div class="flex-grow-1">
              <template v-if="allTotal">
                {{ t.t('dialogs.download_invoices.saving', 'Saving invoices') }}: <strong>{{ done }}</strong> / {{ allTotal }}
              </template>
              <template v-else>{{ t.t('dialogs.download_invoices.loading_all', 'Getting every invoice of the period…') }}</template>
              <VProgressLinear class="mt-2" :indeterminate="!allTotal" :model-value="allTotal ? (done / allTotal) * 100 : 0" rounded height="6" />
            </div>
            <VBtn size="small" variant="tonal" color="secondary" @click="cancelled = true">{{ t.t('common.cancel', 'Cancel') }}</VBtn>
          </div>
        </VAlert>
        <VAlert v-else-if="result" type="success" variant="tonal" class="mb-4" closable @click:close="result = null">
          {{ result }}
        </VAlert>
        <VAlert v-if="error" type="error" variant="tonal" class="mb-4" closable @click:close="error = ''">
          {{ error }}
        </VAlert>

        <!-- 👉 One by one -->
        <VTable v-if="summary.count" density="comfortable" fixed-header height="420" :class="{ 'opacity-60': loading }">
          <thead>
            <tr>
              <th style="inline-size: 56px;">#</th>
              <th>{{ t.t('dialogs.download_invoices.number', 'Invoice No.') }}</th>
              <th>{{ t.t('pages.invoices.customer', 'Customer') }}</th>
              <th>{{ t.t('pages.invoices.location', 'Location') }}</th>
              <th class="text-end">{{ t.t('pages.invoices.total_due', 'Total Due') }}</th>
              <th class="text-center" style="inline-size: 72px;">PDF</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="invoice in rows" :key="invoice.id">
              <td class="text-medium-emphasis">{{ invoice.walk_no }}</td>
              <td class="text-no-wrap font-weight-medium">{{ invoice.invoice_number }}</td>
              <td class="py-2">
                <div>{{ invoice.customer?.full_name }}</div>
                <div class="text-caption text-medium-emphasis">{{ invoice.customer?.customer_code }}</div>
              </td>
              <td class="text-no-wrap">{{ invoice.location_code }}</td>
              <td class="text-end text-no-wrap">{{ riel(invoice.total_due) }}</td>
              <td class="text-center">
                <VBtn
                  v-tooltip="t.t('dialogs.download_invoices.one', 'Download PDF')"
                  icon
                  variant="text"
                  color="primary"
                  size="small"
                  :loading="oneRunning === invoice.id"
                  :disabled="busy && oneRunning !== invoice.id"
                  @click="downloadOne(invoice)"
                >
                  <VIcon icon="mdi-file-download-outline" />
                </VBtn>
              </td>
            </tr>
            <tr v-if="!rows.length && !loading">
              <td colspan="6" class="text-center text-medium-emphasis py-6">{{ t.t('common.no_data', 'No data available') }}</td>
            </tr>
          </tbody>
        </VTable>
        <!-- 👉 Pages -->
        <div v-if="summary.count && meta" class="d-flex align-center justify-space-between flex-wrap gap-3 mt-4">
          <div class="d-flex align-center gap-3">
            <span class="text-body-2 text-medium-emphasis text-no-wrap">{{ t.t('dialogs.download_invoices.per_page', 'Per page') }}</span>
            <VSelect
              v-model="perPage"
              :items="PER_PAGE_OPTIONS"
              hide-details
              :disabled="loading || busy"
              style="inline-size: 100px;"
            />
            <span class="text-body-2 text-medium-emphasis text-no-wrap">{{ rangeText }}</span>
          </div>
          <VPagination
            v-model="page"
            :length="meta.last_page"
            :total-visible="5"
            :disabled="loading || busy"
          />
        </div>
        <div v-else-if="!loading && !error" class="text-center text-medium-emphasis py-8">
          {{ t.t('dialogs.download_invoices.none', 'This period has no invoices.') }}
        </div>
      </VCardText>

      <VCardText class="d-flex justify-end">
        <VBtn color="secondary" variant="tonal" :disabled="busy" @click="close">{{ t.t('common.close', 'Close') }}</VBtn>
      </VCardText>
    </VCard>

    <!-- The sheet being drawn to PDF: laid out at the paper's printable
         width, off screen (html2canvas needs it rendered, not hidden). -->
    <Teleport to="body">
      <div class="invoice-pdf-host" aria-hidden="true">
        <div ref="sheetRef" class="invoice-pdf-page">
          <InvoicePrintSheet v-if="current" :key="current.id" :invoice="current" :company="company" :channels="channels" />
        </div>
      </div>
    </Teleport>
  </VDialog>
</template>

<script setup>
import InvoicePrintSheet from "@/components/customs/invoice/InvoicePrintSheet.vue";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { canPickFolder, downloadBlob, invoiceFileName, openFolderTarget, pagesPdf, safeName, sheetImage } from "@/utils/invoicePdf";
import { riel } from "@/utils/waterOptions";
import { computed, nextTick, ref, watch } from "vue";

const t = useTranslateStore();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  // The (closed) billing period: { id, year, month, branch }.
  period: { type: Object, default: null },
});
const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

// "_All invoices" files hold this many invoices each.
const PER_PRINT_FILE = 100;

// Invoices per page (the viewer's choice is kept for next time).
const PER_PAGE_OPTIONS = [10, 20, 50, 100];
const readPerPage = () => {
  try {
    const n = Number(localStorage.getItem("download-invoices.per-page"));

    return PER_PAGE_OPTIONS.includes(n) ? n : 20;
  } catch {
    return 20;
  }
};
const perPage = ref(readPerPage());

const pickFolder = canPickFolder();
const loading = ref(false);
// The current page (server-side paging and search), and the whole period.
const rows = ref([]);
const meta = ref(null);
const summary = ref({ count: 0, customers: 0, total_due: 0 });
const page = ref(1);
const company = ref(null);
const channels = ref([]);
const keyword = ref("");
const current = ref(null);
const sheetRef = ref();
const oneRunning = ref(null);
// "page" or "all" while saving (allRunning: either).
const running = ref(null);
const allRunning = computed(() => running.value !== null);
const allTotal = ref(0);
const cancelled = ref(false);
const done = ref(0);
const result = ref(null);
const error = ref("");

const busy = computed(() => allRunning.value || oneRunning.value !== null);
const pad2 = (n) => String(n).padStart(2, "0");
const periodLabel = computed(() => (props.period ? `${pad2(props.period.month)}/${props.period.year}` : ""));
const folderName = computed(() => {
  const p = props.period;
  if (!p) return "Invoices";

  return safeName(`Invoices ${p.year}-${pad2(p.month)}${p.branch?.code ? ` ${p.branch.code}` : ""}`);
});
// "1–100": the walking order numbers on this page.
const pageRange = computed(() => {
  const list = rows.value;
  if (!list.length) return "";
  const first = list[0].walk_no;
  const last = list[list.length - 1].walk_no;

  return first === last ? `${first}` : `${first}–${last}`;
});

// "21–40 / 2000"
const rangeText = computed(() => {
  const m = meta.value;
  if (!m || !m.total) return "";
  const from = (m.current_page - 1) * m.per_page + 1;

  return `${from}–${Math.min(from + m.per_page - 1, m.total)} / ${m.total}`;
});

// Invoice staff use the invoice print batch; meter readers the
// closed-period one (same data).
const endpoint = () => (hasPermission("view-invoices") ? "/invoice/print-batch" : "/invoice/print-closed");

// Logos come embedded (data URLs): a canvas can't draw images from the
// storage server (another origin).
const withImages = (data) => {
  const images = data.images ?? {};
  const img = (path) => (path && images[path]) || "";
  company.value = data.company ? { ...data.company, logo_path: img(data.company.logo_path) } : null;
  channels.value = (data.channels ?? []).map((c) => ({ ...c, logo_path: img(c.logo_path) }));

  return (data.data ?? []).map((i) => ({
    ...i,
    branch: i.branch ? { ...i.branch, logo_path: img(i.branch.logo_path) } : i.branch,
  }));
};

const loadErrorText = (e) =>
  e?.response?.data?.error || e?.response?.data?.message || t.t("dialogs.download_invoices.load_failed", "Could not load the invoices.");

let request = 0;
const loadPage = async () => {
  if (!props.period) return;
  const mine = ++request;
  loading.value = true;
  error.value = "";
  try {
    const res = await axiosInstance.get(endpoint(), {
      params: {
        billing_period_id: props.period.id,
        embed_images: 1,
        page: page.value,
        per_page: perPage.value,
        keyword: keyword.value?.trim() || undefined,
      },
    });
    if (mine !== request) return; // a newer page / search was asked
    rows.value = withImages(res.data);
    meta.value = res.data.meta;
    summary.value = res.data.summary ?? summary.value;
  } catch (e) {
    if (mine === request) error.value = loadErrorText(e);
  } finally {
    if (mine === request) loading.value = false;
  }
};

watch(page, () => loadPage());

// Another page size: back to page 1 (or reload when already there).
watch(perPage, (n) => {
  try {
    localStorage.setItem("download-invoices.per-page", String(n));
  } catch {
    // private window: not kept
  }
  if (page.value !== 1) page.value = 1;
  else loadPage();
});

// Search on the server, a moment after typing stops.
let searchTimer;
watch(keyword, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    if (page.value !== 1) page.value = 1; // (reloads)
    else loadPage();
  }, 400);
});

watch(isDialogVisible, (value, old) => {
  if (value && !old) {
    result.value = null;
    rows.value = [];
    meta.value = null;
    summary.value = { count: 0, customers: 0, total_due: 0 };
    keyword.value = "";
    clearTimeout(searchTimer);
    if (page.value !== 1) page.value = 1;
    else loadPage();
  }
});

const close = () => {
  if (!busy.value) isDialogVisible.value = false;
};

// Draw one invoice off screen → page image.
const draw = async (invoice) => {
  current.value = invoice;
  await nextTick();

  return sheetImage(sheetRef.value.firstElementChild);
};

const downloadOne = async (invoice) => {
  oneRunning.value = invoice.id;
  error.value = "";
  try {
    const pdf = pagesPdf([await draw(invoice)]);
    downloadBlob(new Blob([pdf], { type: "application/pdf" }), invoiceFileName(invoice.walk_no, summary.value.count, invoice));
  } catch (e) {
    console.error("Invoice PDF failed:", e);
    error.value = t.t("dialogs.download_invoices.failed", "Could not save the invoices.");
  } finally {
    oneRunning.value = null;
    current.value = null;
  }
};

// Drawing a page holds the browser for a moment; waiting a frame between
// pages keeps the progress moving smoothly.
const nextFrame = () => new Promise((resolve) => requestAnimationFrame(() => setTimeout(resolve, 0)));

// Saves invoices in a new folder (or a .zip with it): one PDF each, named
// by walking order, plus "_All invoices" files (100 each) to print at once.
const saveFolder = async (kind, folder, getList) => {
  error.value = "";
  result.value = null;
  let target;
  try {
    target = await openFolderTarget(folder);
  } catch (e) {
    if (e?.name !== "AbortError") error.value = t.t("dialogs.download_invoices.failed", "Could not save the invoices.");

    return; // folder picker closed
  }

  running.value = kind;
  cancelled.value = false;
  done.value = 0;
  allTotal.value = 0;
  let list;
  try {
    list = await getList();
  } catch (e) {
    error.value = loadErrorText(e);
    running.value = null;

    return;
  }
  const total = list.length;
  allTotal.value = total;
  // File numbers padded to the whole period's count (001 … 2000).
  const width = String(Math.max(summary.value.count, total)).length;
  const num = (n) => String(n).padStart(width, "0");
  let pages = [];
  let partFirst = null;
  let partLast = null;

  const flushPart = async (last) => {
    if (!pages.length) return;
    const name = total <= PER_PRINT_FILE ? "_All invoices.pdf" : `_All invoices ${num(partFirst)}-${num(partLast)}.pdf`;
    await target.add(name, pagesPdf(pages));
    pages = [];
    partFirst = null;
  };

  try {
    for (let n = 0; n < total; n++) {
      if (cancelled.value) break;
      const invoice = list[n];
      const walk = invoice.walk_no || n + 1;
      const image = await draw(invoice);
      await target.add(invoiceFileName(walk, summary.value.count || total, invoice), pagesPdf([image]));
      pages.push(image);
      partFirst ??= walk;
      partLast = walk;
      if (pages.length === PER_PRINT_FILE) await flushPart();
      done.value = n + 1;
      // Let the browser paint (progress bar) before drawing the next one.
      await nextFrame();
    }
    if (!cancelled.value) {
      await flushPart();
      await target.finish();
      result.value = target.kind === "folder"
        ? `${t.t("dialogs.download_invoices.saved_folder", "Invoices saved in the folder")} "${folder}": ${total}`
        : `${t.t("dialogs.download_invoices.saved_zip", "Invoices saved as")} "${folder}.zip": ${total}`;
    }
  } catch (e) {
    console.error("Invoice PDFs failed:", e);
    error.value = t.t("dialogs.download_invoices.failed", "Could not save the invoices.");
  } finally {
    running.value = null;
    current.value = null;
  }
};

// The invoices shown on this page (per-page choice, search included), in a
// folder named by their walking order numbers: "Invoices 2027-06 KN 0001-0100".
const downloadPage = () => {
  const list = [...rows.value];
  const width = String(summary.value.count || list.length).length;
  const num = (n) => String(n).padStart(width, "0");
  const first = list[0]?.walk_no;
  const last = list[list.length - 1]?.walk_no;
  const range = first === last ? num(first) : `${num(first)}-${num(last)}`;
  const search = keyword.value?.trim() ? ` ${safeName(keyword.value.trim())}` : "";

  return saveFolder("page", `${folderName.value} ${range}${search}`, async () => list);
};

// Every invoice of the period (fetched whole).
const downloadAll = () =>
  saveFolder("all", folderName.value, async () => {
    const res = await axiosInstance.get(endpoint(), { params: { billing_period_id: props.period.id, embed_images: 1 } });

    return withImages(res.data);
  });
</script>

<style scoped>
.invoice-pdf-host {
  position: fixed;
  inset-block-start: 0;
  inset-inline-start: -10000px;
  pointer-events: none;
}

/* The printable width of A4 (210mm − 2 × 12mm), as printElement uses. */
.invoice-pdf-page {
  box-sizing: border-box;
  background: #fff;
  inline-size: 186mm;
}
</style>
