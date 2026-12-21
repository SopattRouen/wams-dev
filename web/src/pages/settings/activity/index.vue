<template>
  <ConfirmDialog ref="dialogRef" />
  <VCard>
    <!-- ───────────────────────── HEADER ───────────────────────── -->
    <VCardText>
      <VRow dense class="list-toolbar">
        <VCol cols="12" sm="6" md="3">
          <VTextField
            v-model="searchQuery"
            :label="t.t('common.search', 'Search')"
            prepend-inner-icon="mdi-magnify"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
          />
        </VCol>
        <VCol cols="12" sm="6" md="2">
          <VAutocomplete
            v-model="selectedFilter"
            :items="statuses"
            :item-title="(item) => formTranslater(item.name)"
            item-value="id"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
            :label="t.t('common.status', 'Status')"
          />
        </VCol>
        <VCol cols="12" sm="6" md="2">
          <VAutocomplete
            v-model="selectedFilterMethod"
            :items="methods"
            :item-title="(item) => formTranslater(item.name)"
            item-value="id"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
            :label="t.t('pages.settings_activity.method', 'Method')"
          />
        </VCol>
        <VCol cols="12" md="auto">
          <div class="d-flex align-center gap-2 justify-end toolbar-actions">
            <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!hasFilters" @click="clearAll">
              <VIcon icon="mdi-filter-off-outline" />
            </VBtn>
            <VBtn v-tooltip="t.t('common.more_filters', 'More filters')" icon rounded="sm" variant="tonal" :color="showFilter ? 'primary' : 'secondary'" @click="showFilter = !showFilter">
              <VBadge :model-value="!!activeFilterCount" :content="activeFilterCount" color="primary" floating>
                <VIcon icon="mdi-tune-variant" />
              </VBadge>
            </VBtn>
            <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="resetAndLoad">
              <VIcon icon="mdi-refresh" />
            </VBtn>
            <ListViewToggle v-model="listView" />
          </div>
        </VCol>
      </VRow>

      <VRow dense>
        <VCol cols="12">
          <!-- ───────────── FILTER PANEL ───────────── -->
          <VExpandTransition>
            <VRow dense v-if="showFilter" class="mt-2">
              <VCol cols="6" md="3">
                <AppDateTimePicker
                  v-model="filters.date_from"
                  :placeholder="t.t('pages.settings_activity.date_from', 'Date From')"
                  :config="{ dateFormat: 'Y-m-d' }"
                  clearable
                />
              </VCol>
              <VCol cols="6" md="3">
                <AppDateTimePicker
                  v-model="filters.date_to"
                  :placeholder="t.t('pages.settings_activity.date_to', 'Date To')"
                  :config="{ dateFormat: 'Y-m-d' }"
                  clearable
                />
              </VCol>
              <VCol cols="6" md="3">
                <VTextField
                  v-model="filters.ip"
                  :label="t.t('pages.settings_activity.ip_address', 'IP Address')"
                  clearable
                  clear-icon="mdi-close"
                  prepend-inner-icon="mdi-network-outline"
                />
              </VCol>
              <VCol cols="6" md="3">
                <VTextField
                  v-model="filters.url_filter"
                  :label="t.t('pages.settings_activity.url', 'URL')"
                  clearable
                  clear-icon="mdi-close"
                  prepend-inner-icon="mdi-link"
                />
              </VCol>
              <VCol cols="6" md="3">
                <VTextField
                  v-model="filters.user_id"
                  :label="t.t('pages.settings_activity.user_id', 'User ID')"
                  type="number"
                  clearable
                  clear-icon="mdi-close"
                  prepend-inner-icon="mdi-account-outline"
                />
              </VCol>
              <VCol cols="6" md="3" class="d-flex align-center">
                <VSwitch
                  v-model="selectedFilterNoIden"
                  :loading="pending"
                  color="success"
                  hide-details
                  :label="t.t('pages.settings_activity.no_identity', 'No Identity')"
                />
              </VCol>
              <VCol cols="12" md="2" class="flex align-center">
                <VBtn size="small" color="error" variant="text" @click="clearAll">
                  {{ t.t('pages.settings_activity.clear_all', 'Clear All') }}
                </VBtn>
              </VCol>
            </VRow>
          </VExpandTransition>
        </VCol>
      </VRow>
    </VCardText>

    <VDivider />

    <!-- ───────────────────────── TABLE ───────────────────────── -->
    <ListTable
      client
      :grid="listView === 'grid'"
      :headers="headers"
      :items="data"
      :loading="loading"
      :items-per-page="-1"
      fixed-header
      hide-default-footer
      scroll-off-screen
    >
      <!-- User -->
      <template #item.user_id="{ item }">
        <div class="d-flex align-center gap-1">
          <VAvatar size="38" color="primary" class="border" rounded="lg">
            <img
              v-if="userPhoto(item?.user)"
              :src="userPhoto(item?.user)"
              alt=""
            />
            <span v-else-if="item?.user" class="text-white text-sm font-weight-medium">{{ userInitials(item.user) }}</span>
            <VIcon v-else icon="mdi-account-outline" size="20" color="white" />
          </VAvatar>
          <div class="d-flex flex-column ms-1" v-if="item?.user">
            <span class="flex gap-1 items-center font-semibold text-sm">
              {{ item?.user?.first_name ?? item?.user?.name }}
              {{ item?.user?.last_name }}
              <small class="text-primary font-extrabold">
                {{ calculateAge(item?.user?.dob ?? "") }}ឆ្នាំ
              </small>
            </span>
            <small class="text-medium-emphasis text-xs">
              {{ item?.user?.email ?? item?.user?.full_name_en }}
            </small>
          </div>
          <VChip v-else size="x-small" color="warning" variant="tonal">
            <VIcon start icon="mdi-account-off-outline" size="10" />
            {{ t.t('pages.settings_activity.anonymous', 'Anonymous') }}
          </VChip>
        </div>
      </template>

      <!-- Method -->
      <template #item.method="{ item }">
        <VChip
          size="small"
          :color="methodColor(item.method)"
          variant="tonal"
          class="  font-bold"
        >
          {{ item.method }}
        </VChip>
      </template>

      <!-- Status -->
      <template #item.response_status="{ item }">
        <VChip
          size="small"
          :color="item?.response_status >= 200 && item?.response_status < 300 ? 'success' : item?.response_status >= 400 && item?.response_status < 500 ? 'warning' : 'error'"
          variant="tonal"
        >
          {{ item?.response_status }}
        </VChip>
      </template>

      <!-- URL -->
      <template #item.url="{ item }">
        <div class="text-xs" :title="item.url">
          {{ item.url }}
        </div>
      </template>

      <!-- IP -->
      <template #item.ip="{ item }">
        <span
          class="  text-xs text-medium-emphasis hover:cursor-copy"
          @click="copyText(item.ip)"
        >
          {{ item.ip }}
        </span>
      </template>

      <!-- Request Data -->
      <template #item.request_data="{ item }">
        <VBtn
          size="x-small"
          variant="tonal"
          color="primary"
          @click="handleDetail(item?.id, item?.request_data, 'Request Data')"
        >
          <VIcon start icon="mdi-eye-outline" size="12" />
          {{ t.t('common.view', 'View') }}
        </VBtn>
      </template>

      <!-- Response Data -->
      <template #item.response_data="{ item }">
        <VBtn
          size="x-small"
          variant="tonal"
          :color="item?.response_status >= 200 && item?.response_status < 300 ? 'success' : 'error'"
          @click="handleDetail(item?.id, item?.response_data, 'Response Data')"
        >
          <VIcon start icon="mdi-eye-outline" size="12" />
          {{ t.t('common.view', 'View') }}
        </VBtn>
      </template>

      <!-- User Agent -->
      <template #item.user_agent="{ item }">
        <VBtn
          size="x-small"
          variant="tonal"
          color="secondary"
          @click="handleDetail(item?.id, item?.user_agent, 'User Agent')"
        >
          <VIcon start icon="mdi-laptop" size="12" />
          {{ t.t('common.view', 'View') }}
        </VBtn>
      </template>

      <!-- Created At -->
      <template #item.created_at="{ item }">
        <span class="text-xs text-medium-emphasis">
          {{ formatDateBySelectedFormat(item?.created_at) }}
        </span>
      </template>

      <!-- Actions -->
      <template #item.actions="{ item }">
        <RowMenu>
          <VListItem link class="text-info" @click="handleDetail(item.id, item, 'Full Log')">
            <template #prepend><VIcon icon="mdi-eye-outline" /></template>
            <VListItemTitle>{{ t.t('pages.settings_activity.view_full_log', 'View Full Log') }}</VListItemTitle>
          </VListItem>
          <VListItem link class="text-error" @click="handleDelete(item.id)">
            <template #prepend><VIcon icon="mdi-trash-can-outline" /></template>
            <VListItemTitle>{{ t.t('common.delete', 'Delete') }}</VListItemTitle>
          </VListItem>
        </RowMenu>
      </template>
    </ListTable>

    <!-- ───────────────────────── CURSOR PAGINATION CONTROLS ───────────────────────── -->
    <VDivider />
    <VCardText class="d-flex align-center justify-space-between py-3">
      <VSelect
        v-model="perPage"
        :items="[10, 20, 50]"
        :label="t.t('pages.settings_activity.per_page', 'Per page')"
        hide-details
        style="max-width: 120px"
        @update:model-value="resetAndLoad"
      />
      <div class="d-flex align-center gap-2">
        <VBtn
          variant="outlined"
          size="small"
          prepend-icon="mdi-chevron-left"
          :disabled="cursorStack.length === 0 || loading"
          @click="goPrev"
        >
          {{ t.t('pages.settings_activity.prev', 'Prev') }}
        </VBtn>
        <VBtn
          variant="outlined"
          size="small"
          append-icon="mdi-chevron-right"
          :disabled="!hasMore || loading"
          @click="goNext"
        >
          {{ t.t('common.next', 'Next') }}
        </VBtn>
      </div>
    </VCardText>
  </VCard>

  <!-- ───────────────────────── DETAIL DIALOG ───────────────────────── -->
  <VDialog v-model="dialogDetail" max-width="720" scrollable>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <span class="text-base font-semibold">{{ detailTitleLabel }}</span>
        <VBtn icon="mdi-close" variant="text" size="small" @click="dialogDetail = false" />
      </VCardTitle>
      <VDivider />
      <VCardText class="pa-0">
        <!-- Full log view -->
        <template v-if="detailTitle === 'Full Log' && initData">
          <VList lines="two" class="py-0">
            <VListItem>
              <template #prepend><VIcon icon="mdi-account-outline" color="primary" /></template>
              <VListItemTitle>{{ t.t('pages.settings_activity.user', 'User') }}</VListItemTitle>
              <VListItemSubtitle>
                {{ initData?.user?.name ?? initData?.user?.full_name_en ?? t.t('pages.settings_activity.anonymous', 'Anonymous') }}
                <small v-if="initData?.user?.email" class="text-medium-emphasis ms-1">({{ initData.user.email }})</small>
              </VListItemSubtitle>
            </VListItem>
            <VDivider />
            <VListItem>
              <template #prepend><VIcon icon="mdi-routes" color="info" /></template>
              <VListItemTitle>{{ t.t('pages.settings_activity.method_url', 'Method & URL') }}</VListItemTitle>
              <VListItemSubtitle>
                <VChip size="x-small" :color="methodColor(initData?.method)" variant="tonal" class="me-2  ">
                  {{ initData?.method }}
                </VChip>
                {{ initData?.url }}
              </VListItemSubtitle>
            </VListItem>
            <VDivider />
            <VListItem>
              <template #prepend>
                <VIcon
                  :icon="initData?.response_status >= 200 && initData?.response_status < 300 ? 'mdi-check-circle-outline' : 'mdi-close-circle-outline'"
                  :color="initData?.response_status >= 200 && initData?.response_status < 300 ? 'success' : 'error'"
                />
              </template>
              <VListItemTitle>{{ t.t('pages.settings_activity.response_status', 'Response Status') }}</VListItemTitle>
              <VListItemSubtitle>
                <VChip
                  size="x-small"
                  :color="initData?.response_status >= 200 && initData?.response_status < 300 ? 'success' : 'error'"
                  variant="tonal"
                >
                  {{ initData?.response_status }}
                </VChip>
              </VListItemSubtitle>
            </VListItem>
            <VDivider />
            <VListItem>
              <template #prepend><VIcon icon="mdi-network-outline" color="warning" /></template>
              <VListItemTitle>{{ t.t('pages.settings_activity.ip_address', 'IP Address') }}</VListItemTitle>
              <VListItemSubtitle>{{ initData?.ip ?? '—' }}</VListItemSubtitle>
            </VListItem>
            <VDivider />
            <VListItem>
              <template #prepend><VIcon icon="mdi-clock-outline" color="secondary" /></template>
              <VListItemTitle>{{ t.t('common.created_at', 'Created At') }}</VListItemTitle>
              <VListItemSubtitle>{{ formatDateBySelectedFormat(initData?.created_at) }}</VListItemSubtitle>
            </VListItem>
            <VDivider />
            <VListItem v-if="initData?.user_agent">
              <template #prepend><VIcon icon="mdi-laptop" /></template>
              <VListItemTitle>{{ t.t('pages.settings_activity.user_agent', 'User Agent') }}</VListItemTitle>
              <VListItemSubtitle class="text-wrap">{{ initData?.user_agent }}</VListItemSubtitle>
            </VListItem>
          </VList>

          <VDivider />
          <div class="pa-4">
            <div class="text-sm font-semibold mb-2 text-medium-emphasis">{{ t.t('pages.settings_activity.request_data', 'Request Data') }}</div>
            <pre class="json-pre">{{ formatJson(initData?.request_data) }}</pre>
          </div>
          <VDivider />
          <div class="pa-4">
            <div class="text-sm font-semibold mb-2 text-medium-emphasis">{{ t.t('pages.settings_activity.response_data', 'Response Data') }}</div>
            <pre class="json-pre">{{ formatJson(initData?.response_data) }}</pre>
          </div>
        </template>

        <!-- JSON / string detail view -->
        <template v-else>
          <div class="pa-4">
            <pre class="json-pre">{{ formatJson(initData) }}</pre>
          </div>
        </template>
      </VCardText>
      <VDivider />
      <VCardActions class="pa-3 justify-end">
        <VBtn variant="tonal" color="secondary" @click="dialogDetail = false">{{ t.t('common.close', 'Close') }}</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import { onMounted, ref, watch, computed } from "vue";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import useSnackbar from "@/composables/useSnackbar";
import { userPhoto, userInitials } from "@/utils/fileHref";
import { formTranslater } from "@/utils/formLang";
import { useTranslateStore } from "@/stores/translate";
import { calculateAge, formatDateBySelectedFormat } from "@/utils/format";
import axiosInstance from "@/utils/axiosInstance";
import AppDateTimePicker from "@/@core/components/app-form-elements/AppDateTimePicker.vue";

const t = useTranslateStore();
const listView = useListView();

const headers = computed(() => [
  { title: t.t('pages.settings_activity.user', 'User'),             key: "user_id",         sortable: false, minWidth: 200 },
  { title: t.t('pages.settings_activity.method', 'Method'),         key: "method",           sortable: false },
  { title: t.t('common.status', 'Status'),                          key: "response_status",  sortable: false },
  { title: t.t('pages.settings_activity.url', 'URL'),               key: "url",              sortable: false, maxWidth: 280, minWidth: 180 },
  { title: t.t('pages.settings_activity.ip', 'IP'),                 key: "ip",               sortable: false },
  { title: t.t('pages.settings_activity.user_agent', 'User Agent'), key: "user_agent",       sortable: false },
  { title: t.t('pages.settings_activity.request', 'Request'),       key: "request_data",     sortable: false },
  { title: t.t('pages.settings_activity.response', 'Response'),     key: "response_data",    sortable: false },
  { title: t.t('common.created_at', 'Created At'),                  key: "created_at",       sortable: false },
  { title: "",                                                      key: "actions",          sortable: false },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const loading = ref(false);
const pending = ref(false);
const data    = ref([]);
const statuses = ref([]);
const methods  = ref([]);

const initId   = ref(null);
const initData = ref(null);

//:::::::::::::::::::::::: DIALOG
const dialogRef   = ref();
const dialogDetail = ref(false);
const detailTitle  = ref("");

//:::::::::::::::::::::::: CURSOR PAGINATION
const perPage     = ref(10);
const cursor      = ref(null);       // cursor to send for the current request
const nextCursor  = ref(null);       // cursor returned by API for the next page
const cursorStack = ref([]);         // history of cursors so we can go back
const hasMore     = ref(false);
const { trigger } = useSnackbar();

//:::::::::::::::::::::::: FILTER
const searchQuery          = ref("");
const selectedFilter       = ref(null);
const selectedFilterNoIden = ref(false);
const selectedFilterMethod = ref(null);
const showFilter           = ref(false);

const filters = ref({
  date_from:  null,
  date_to:    null,
  ip:         null,
  url_filter: null,
  user_id:    null,
});

const activeFilterCount = computed(() =>
  Object.values(filters.value).filter((v) => v !== null && v !== "").length,
);

const clearFilters = () => {
  Object.keys(filters.value).forEach((k) => (filters.value[k] = null));
};

// Toolbar: everything (top filters + the panel) clears at once.
const hasFilters = computed(() => !!searchQuery.value || (selectedFilter.value !== null && selectedFilter.value !== undefined) || (selectedFilterMethod.value !== null && selectedFilterMethod.value !== undefined) || !!selectedFilterNoIden.value || !!activeFilterCount.value);
const clearAll = () => {
  searchQuery.value = "";
  selectedFilter.value = null;
  selectedFilterMethod.value = null;
  selectedFilterNoIden.value = false;
  clearFilters();
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: HELPERS

const copyText = async (text) => {
  if (!text) return;
  await navigator.clipboard.writeText(text);
  trigger(t.t('pages.settings_activity.copied', 'Copied to clipboard'));
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: DETAIL TITLE LABEL
const detailTitleMap = computed(() => ({
  'Request Data':  t.t('pages.settings_activity.request_data', 'Request Data'),
  'Response Data': t.t('pages.settings_activity.response_data', 'Response Data'),
  'User Agent':    t.t('pages.settings_activity.user_agent', 'User Agent'),
  'Full Log':      t.t('pages.settings_activity.full_log', 'Full Log'),
}));
const detailTitleLabel = computed(() => detailTitleMap.value[detailTitle.value] ?? detailTitle.value);

const formatJson = (val) => {
  if (!val) return "—";

  try {
    const parsed = typeof val === "string" ? JSON.parse(val) : val;
    return JSON.stringify(parsed, null, 2);
  } catch {
    return String(val);
  }
};

const methodColor = (method) => {
  const map = {
    GET:    "info",
    POST:   "success",
    PUT:    "warning",
    PATCH:  "warning",
    DELETE: "error",
  };
  return map[method?.toUpperCase()] ?? "secondary";
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: FUNCTIONS

const getData = async () => {
  loading.value = true;
  try {
    const params = new URLSearchParams();

    // Cursor pagination
    params.append("per_page", perPage.value);
    if (cursor.value) params.append("cursor", cursor.value);

    // Search
    if (searchQuery.value) params.append("keyword", searchQuery.value);

    // Legacy filter controls
    if (selectedFilter.value !== null)       params.append("statusFilter", selectedFilter.value);
    if (selectedFilterMethod.value !== null)  params.append("methodFilter", selectedFilterMethod.value);
    if (selectedFilterNoIden.value !== null)  params.append("noIdenFilter", selectedFilterNoIden.value ? 1 : 0);

    // Advanced filters
    Object.entries(filters.value).forEach(([key, val]) => {
      if (val !== null && val !== "") params.append(key, val);
    });

    const res = await axiosInstance.get(`/setting/log?${params.toString()}`);
    data.value     = res.data.data;
    statuses.value = res.data.statuses;
    methods.value  = res.data.methods;
    nextCursor.value = res.data.meta.next_cursor;
    hasMore.value     = res.data.meta.has_more;
  } catch (error) {
    console.error("Error fetching:", error);
  } finally {
    loading.value = false;
  }
};

// Reset back to the first page (clears cursor history) and reload
const resetAndLoad = () => {
  cursor.value = null;
  cursorStack.value = [];
  getData();
};

const goNext = () => {
  if (!hasMore.value || !nextCursor.value) return;
  cursorStack.value.push(cursor.value); // remember where we came from
  cursor.value = nextCursor.value;
  getData();
};

const goPrev = () => {
  if (cursorStack.value.length === 0) return;
  cursor.value = cursorStack.value.pop(); // null brings us back to page 1
  getData();
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: ACTION HANDLERS

const handleDetail = (id, data, title = "Detail") => {
  initId.value    = id;
  initData.value  = data;
  detailTitle.value = title;
  dialogDetail.value = true;
};

const handleDelete = async (id) => {
  const confirm = await dialogRef.value.show({
    title:   t.t('common.confirm', 'Confirm'),
    message: t.t('pages.settings_activity.confirm_are_you_sure', 'Are you sure?'),
    type:    "primary",
  });
  if (!confirm) return;
  try {
    pending.value = true;
    // await axiosInstance.delete(`/setting/log/${id}`);
    trigger();
    resetAndLoad();
  } catch (error) {
    console.error("Error deleting log:", error);
  } finally {
    pending.value = false;
  }
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: DEBOUNCED FUNCTIONS

const debounce = (func, delay) => {
  let timeoutId;
  return (...args) => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => func.apply(null, args), delay);
  };
};

const debouncedSearch = debounce(() => resetAndLoad(), 500);
const debouncedFilter = debounce(() => resetAndLoad(), 300);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: WATCHERS

watch(searchQuery, () => debouncedSearch());
watch([selectedFilter, selectedFilterMethod, selectedFilterNoIden], () => debouncedFilter());
watch(filters, debouncedFilter, { deep: true });

//::::::::::::::::::::::::::::::::::::::::::::::::::::: INITIAL
onMounted(async () => {
  try {
    await getData();
  } catch (error) {
    console.error("Error during initialization:", error);
  }
});
</script>

<style scoped>
.json-pre {
  background: rgba(var(--v-theme-on-surface), 0.04);
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  border-radius: 8px;
  padding: 12px 16px;
  font-size: 12px;
  font-family: monospace;
  white-space: pre-wrap;
  word-break: break-all;
  max-height: 320px;
  overflow-y: auto;
  margin: 0;
}
</style>