<!--
  Invoice setup. Each branch prints its own invoice (name, logo, address,
  phones, numbers, days to pay, notes); the company tab holds the defaults a
  branch falls back to for whatever it leaves empty. The preview on the
  right is the real printed sheet with sample figures, updated as you type.
-->
<template>
  <VCard :loading="loading">
    <VTabs v-model="tab" show-arrows>
      <VTab value="company" prepend-icon="mdi-office-building-cog-outline">
        {{ t.t('pages.company_setting.tab_company', 'Company (default)') }}
      </VTab>
      <VTab v-for="b in branches" :key="b.id" :value="b.id" prepend-icon="mdi-domain">
        {{ b.name_kh }}
      </VTab>
    </VTabs>
    <VDivider />

    <VRow no-gutters>
      <!-- 👉 The form of the chosen tab -->
      <VCol cols="12" lg="5" class="setup-form">
        <!-- Company: the defaults -->
        <VForm v-if="tab === 'company'" ref="companyFormRef" lazy-validation :disabled="!canEditCompany" class="pa-6">
          <p class="text-body-2 text-medium-emphasis mb-6">
            {{ t.t('pages.company_setting.company_hint', 'Used by every branch for whatever it leaves empty, and on reports over all branches.') }}
          </p>
          <LogoField v-model:file="company.logoFile" v-model:removed="company.removeLogo" :path="company.logoPath" :label="t.t('pages.company_setting.logo', 'Logo')" :disabled="!canEditCompany" />
          <VRow class="mt-2">
            <VCol cols="12" md="6">
              <VTextField v-model="company.data.name_kh" :rules="[requiredValidator]" :label="t.t('pages.company_setting.name_kh', 'Name (Khmer)')" />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField v-model="company.data.name_en" :label="t.t('pages.company_setting.name_en', 'Name (English)')" />
            </VCol>
          </VRow>

          <h6 class="text-h6 mt-6 mb-4">{{ t.t('pages.company_setting.contact', 'Default contact') }}</h6>
          <AddressFields v-model="company.data" @line="company.line = $event" />
          <VRow>
            <VCol cols="12">
              <VTextField v-model="company.data.phones" :label="t.t('pages.company_setting.phones', 'Phones')" placeholder="092 222 152 / 097 248 2222" />
            </VCol>
          </VRow>

          <h6 class="text-h6 mt-6 mb-4">{{ t.t('pages.company_setting.invoice', 'Invoice') }}</h6>
          <VRow>
            <VCol cols="12">
              <VTextField
                v-model.number="company.data.due_days"
                type="number"
                min="0"
                :rules="[requiredValidator]"
                :label="t.t('pages.company_setting.due_days', 'Days to pay')"
                :hint="t.t('pages.company_setting.due_days_hint', 'Due date = invoice date + these days')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="company.data.invoice_notes_kh"
                rows="3"
                auto-grow
                :label="t.t('pages.company_setting.invoice_notes', 'Invoice Notes (footer)')"
                :hint="t.t('dialogs.branch.invoice_notes_line', 'One note per line')"
                persistent-hint
              />
            </VCol>
          </VRow>
        </VForm>

        <!-- A branch: its own invoice -->
        <VForm v-else-if="branch" ref="branchFormRef" lazy-validation :disabled="!canEditBranch" class="pa-6">
          <p class="text-body-2 text-medium-emphasis mb-6">
            {{ t.t('pages.company_setting.branch_hint', 'Printed on this branch\'s invoices only. Leave a field empty to use the company\'s.') }}
          </p>
          <LogoField
            v-model:file="branch.logoFile"
            v-model:removed="branch.removeLogo"
            :path="branch.logoPath"
            :fallback="company.logoPath"
            :label="t.t('pages.company_setting.branch_logo', 'Logo (empty = company\'s)')"
            :disabled="!canEditBranch"
          />
          <VRow class="mt-2">
            <VCol cols="12" md="6">
              <VTextField
                v-model="branch.data.name_kh"
                :rules="[requiredValidator]"
                :label="t.t('pages.company_setting.title_kh', 'Invoice title (Khmer)')"
              />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField v-model="branch.data.name_en" :label="t.t('pages.company_setting.name_en', 'Name (English)')" />
            </VCol>
          </VRow>

          <h6 class="text-h6 mt-6 mb-4">{{ t.t('address.title', 'Address') }}</h6>
          <AddressFields v-model="branch.data" @line="branch.line = $event" />
          <VRow>
            <VCol cols="12">
              <VTextField v-model="branch.data.phones" :label="t.t('pages.company_setting.phones', 'Phones')" :placeholder="company.data.phones" />
            </VCol>
          </VRow>

          <h6 class="text-h6 mt-6 mb-4">{{ t.t('pages.company_setting.invoice', 'Invoice') }}</h6>
          <VRow>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="branch.data.invoice_prefix"
                :rules="[requiredValidator, prefixRule]"
                :label="t.t('dialogs.branch.invoice_prefix', 'Invoice prefix')"
                :hint="`${(branch.data.invoice_prefix || 'INV').toUpperCase()}${sampleNo}`"
                persistent-hint
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="branch.data.receipt_prefix"
                :rules="[requiredValidator, prefixRule]"
                :label="t.t('dialogs.branch.receipt_prefix', 'Receipt prefix')"
                :hint="`${(branch.data.receipt_prefix || 'RC').toUpperCase()}${sampleReceipt}`"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="branch.data.due_days"
                type="number"
                min="0"
                clearable
                clear-icon="mdi-close"
                :placeholder="String(company.data.due_days ?? '')"
                :label="t.t('dialogs.branch.due_days', 'Days to pay')"
                :hint="t.t('dialogs.branch.due_days_hint', 'Due date = invoice date + these days. Empty = company\'s')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="branch.data.invoice_notes_kh"
                rows="3"
                auto-grow
                :placeholder="company.data.invoice_notes_kh"
                :label="t.t('dialogs.branch.invoice_notes', 'Invoice Notes (footer)')"
                :hint="t.t('dialogs.branch.invoice_notes_hint', 'One note per line. Empty = company\'s')"
                persistent-hint
              />
            </VCol>
          </VRow>
        </VForm>

        <VDivider />
        <div class="d-flex align-center gap-3 pa-6">
          <span v-if="dirty" class="text-body-2 text-warning d-flex align-center gap-1">
            <VIcon icon="mdi-circle-medium" />{{ t.t('pages.company_setting.unsaved', 'Not saved yet') }}
          </span>
          <VSpacer />
          <VBtn v-if="dirty" variant="tonal" color="secondary" :disabled="pending" @click="reset">
            {{ t.t('common.cancel', 'Cancel') }}
          </VBtn>
          <VBtn v-if="canSave" :loading="pending" :disabled="!dirty" prepend-icon="mdi-content-save-outline" @click="save">
            {{ t.t('common.save', 'Save') }}
          </VBtn>
        </div>
      </VCol>

      <!-- 👉 The invoice as it prints, with sample figures -->
      <VCol ref="previewCol" cols="12" lg="7" class="paper-preview setup-preview">
        <div class="text-caption text-medium-emphasis mb-3 d-flex align-center gap-1">
          <VIcon icon="mdi-eye-outline" size="16" />
          {{ t.t('pages.company_setting.preview_hint', 'Preview with sample figures — updates as you type') }}
        </div>
        <div class="paper-page paper-a4" :style="{ zoom }">
          <InvoicePrintSheet :invoice="sample" :company="liveCompany" :branch="liveBranch" :channels="channels" />
        </div>
      </VCol>
    </VRow>
  </VCard>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import AddressFields from "@/components/customs/address/AddressFields.vue";
import InvoicePrintSheet from "@/components/customs/invoice/InvoicePrintSheet.vue";
import LogoField from "@/components/customs/LogoField.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import { pickAddress } from "@/utils/address";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { toFormData } from "@/utils/waterOptions";
import { useResizeObserver } from "@vueuse/core";
import { computed, onMounted, reactive, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const canEditCompany = computed(() => hasPermission("edit-company-setting"));
const canEditBranch = computed(() => hasPermission("edit-branches"));
const canSave = computed(() => (tab.value === "company" ? canEditCompany.value : canEditBranch.value));

const tab = ref("company");
const loading = ref(false);
const pending = ref(false);
const companyFormRef = ref();
const branchFormRef = ref();

//::::::::::::::::::::::::::::::::::::: COMPANY (the defaults)
const COMPANY_FIELDS = ["name_kh", "name_en", "phones", "invoice_notes_kh", "due_days"];
const company = reactive({ data: {}, saved: "", logoPath: null, logoFile: null, removeLogo: false, line: "", savedLine: "" });

const fillCompany = (x) => {
  company.data = { ...Object.fromEntries(COMPANY_FIELDS.map((f) => [f, x[f] ?? ""])), ...pickAddress(x) };
  company.saved = JSON.stringify(company.data);
  company.logoPath = x.logo_path;
  company.logoFile = null;
  company.removeLogo = false;
  company.savedLine = x.address_kh ?? "";
};

//::::::::::::::::::::::::::::::::::::: BRANCHES (each its own invoice)
const BRANCH_FIELDS = ["name_kh", "name_en", "phones", "invoice_prefix", "receipt_prefix", "due_days", "invoice_notes_kh"];
const branches = ref([]);
const branch = ref(null); // the form of the branch tab

const openBranch = (b) => {
  const data = { ...Object.fromEntries(BRANCH_FIELDS.map((f) => [f, b[f] ?? (f === "due_days" ? null : "")])), ...pickAddress(b) };
  branch.value = reactive({ source: b, data, saved: JSON.stringify(data), logoPath: b.logo_path, logoFile: null, removeLogo: false, line: "", savedLine: b.address_kh ?? "" });
};

watch(tab, (value) => {
  const b = branches.value.find((x) => x.id === value);
  if (b) openBranch(b);
  else branch.value = null;
});

const prefixRule = (v) => !v || /^[A-Za-z0-9]+$/.test(v) || t.t("dialogs.branch.prefix_rule", "Letters and digits only");

//::::::::::::::::::::::::::::::::::::: LOAD / SAVE
const load = async () => {
  loading.value = true;
  try {
    const [companyRes, branchRes, channelRes] = await Promise.all([
      axiosInstance.get("/company-setting"),
      hasPermission("view-branches") ? axiosInstance.get("/branch", { params: { per_page: 100 } }) : null,
      axiosInstance.get("/payment-channel/options"),
    ]);
    fillCompany(companyRes.data.data);
    branches.value = branchRes?.data.data || [];
    channels.value = (channelRes.data.data || []).filter((c) => c.show_on_invoice !== false);
    const b = branches.value.find((x) => x.id === tab.value);
    if (b) openBranch(b);
  } catch (error) {
    console.error("Error loading invoice setup:", error);
  } finally {
    loading.value = false;
  }
};

const current = computed(() => (tab.value === "company" ? company : branch.value));
const dirty = computed(() => {
  const c = current.value;

  return !!c && (JSON.stringify(c.data) !== c.saved || !!c.logoFile || c.removeLogo);
});

const reset = () => {
  if (tab.value === "company") fillCompany({ ...JSON.parse(company.saved), logo_path: company.logoPath, address_kh: company.savedLine });
  else if (branch.value) openBranch(branch.value.source);
};

const pickedFile = (file) => (Array.isArray(file) ? file[0] : file) || null;

const save = async () => {
  const isCompany = tab.value === "company";
  const { valid } = await (isCompany ? companyFormRef : branchFormRef).value.validate();
  if (!valid) return;
  pending.value = true;
  try {
    const c = current.value;
    const body = isCompany
      ? { ...c.data }
      : {
          // The rest of the branch (code, status…) as it is.
          code: c.source.code,
          is_active: c.source.is_active,
          sort_order: c.source.sort_order ?? 0,
          ...c.data,
          invoice_prefix: String(c.data.invoice_prefix).toUpperCase(),
          receipt_prefix: String(c.data.receipt_prefix).toUpperCase(),
          due_days: c.data.due_days === "" || c.data.due_days == null ? null : Number(c.data.due_days),
        };
    const fd = toFormData({ ...body, remove_logo: c.removeLogo });
    const file = pickedFile(c.logoFile);
    if (file) fd.append("logo", file);
    const headers = { headers: { "Content-Type": "multipart/form-data" } };
    if (isCompany) {
      const res = await axiosInstance.post("/company-setting", fd, headers);
      fillCompany(res.data.data);
    } else {
      await axiosInstance.post(`/branch/${c.source.uuid}`, fd, headers);
      const res = await axiosInstance.get("/branch", { params: { per_page: 100 } });
      branches.value = res.data.data || [];
      openBranch(branches.value.find((x) => x.id === tab.value));
    }
    trigger(t.t("common.saved", "Saved successfully"));
  } catch (error) {
    console.error("Error saving invoice setup:", error);
  } finally {
    pending.value = false;
  }
};

//::::::::::::::::::::::::::::::::::::: PREVIEW
const channels = ref([]);
const blobUrls = new WeakMap(); // one preview URL per picked file
const logoSrc = (state) => {
  const file = pickedFile(state.logoFile);
  if (file) {
    if (!blobUrls.has(file)) blobUrls.set(file, URL.createObjectURL(file));

    return blobUrls.get(file);
  }

  return state.removeLogo ? "" : state.logoPath || "";
};
// A picked address shows at once; a record whose address was never picked
// keeps showing what it saved.
const addressOf = (state) => state.line || (state.data.province_id ? "" : state.savedLine);

const liveCompany = computed(() => ({ ...company.data, logo_path: logoSrc(company), address_kh: addressOf(company) }));
const liveBranch = computed(() =>
  branch.value
    ? { ...branch.value.data, logo_path: logoSrc(branch.value), address_kh: addressOf(branch.value) }
    : null,
);

const now = new Date();
const pad = (n) => String(n).padStart(2, "0");
const yy = String(now.getFullYear()).slice(2);
const sampleNo = `${yy}${pad(now.getMonth() + 1)}-000001`;
const sampleReceipt = `${yy}${pad(now.getMonth() + 1)}${pad(now.getDate())}-0001`;
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

// A typical invoice: last month's water, issued on the 8th.
const sample = computed(() => {
  const b = liveBranch.value;
  const prefix = (b?.invoice_prefix || "INV").toUpperCase();
  // The branch's own days to pay, else the company's.
  const own = b?.due_days;
  const dueDays = own !== null && own !== undefined && own !== "" ? Number(own) : Number(company.data.due_days) || 10;
  const from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
  const to = new Date(now.getFullYear(), now.getMonth(), 0);
  const issued = new Date(now.getFullYear(), now.getMonth(), 8);
  const due = new Date(issued);
  due.setDate(due.getDate() + dueDays);

  return {
    invoice_number: `${prefix}${sampleNo}`,
    invoice_date: iso(issued),
    payment_start_date: iso(issued),
    period_from: iso(from),
    period_to: iso(to),
    due_date: iso(due),
    zone_label: "A",
    location_code: "A-0001",
    meter_size: "15mm",
    meter_number: "0001",
    previous_reading: 120,
    current_reading: 135,
    consumption: 15,
    last_payment_date: null,
    balance_brought_forward: 0,
    payment_received: 0,
    balance_at_billing_date: 0,
    total_balance: 35500,
    total_due: 35500,
    billing_period: { month: from.getMonth() + 1, year: from.getFullYear() },
    customer: { customer_code: "000-000001", full_name: t.t("pages.company_setting.sample_customer", "Sample Customer"), address_short: "ផ្ទះលេខ១២ ភូមិ… ឃុំ…" },
    items: [
      { id: 1, item_type: "water_usage", from_m3: 0, to_m3: 15, quantity: 15, rate: 2300, amount: 34500 },
      { id: 2, item_type: "meter_rent", rate: 1000, amount: 1000 },
    ],
    branch: b,
  };
});

// The A4 page scaled to the column's width.
const previewCol = ref();
const zoom = ref(1);
useResizeObserver(previewCol, (entries) => {
  const width = entries[0].contentRect.width;
  zoom.value = Math.min(1, Math.max(0.4, width / 794));
});

onMounted(load);
</script>

<style scoped>
.setup-form {
  border-inline-end: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.setup-preview {
  align-self: flex-start;
  position: sticky;
  inset-block-start: 80px;
}
</style>
