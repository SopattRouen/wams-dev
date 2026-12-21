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
            v-model="selectedEvent"
            :items="events"
            item-title="name"
            item-value="id"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
            :label="t.t('pages.settings_model_log.event_label', 'Event')"
          />
        </VCol>
        <VCol cols="12" sm="6" md="2">
          <VAutocomplete
            v-model="selectedModelType"
            :items="modelTypes"
            item-title="name"
            item-value="id"
            clearable
            clear-icon="mdi-close"
            variant="outlined"
            :label="t.t('pages.settings_model_log.model_label', 'Model')"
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
                  :placeholder="t.t('pages.settings_model_log.date_from', 'Date From')"
                  :config="{ dateFormat: 'Y-m-d' }"
                  clearable
                />
              </VCol>
              <VCol cols="6" md="3">
                <AppDateTimePicker
                  v-model="filters.date_to"
                  :placeholder="t.t('pages.settings_model_log.date_to', 'Date To')"
                  :config="{ dateFormat: 'Y-m-d' }"
                  clearable
                />
              </VCol>
              <VCol cols="6" md="2">
                <VTextField
                  v-model="filters.user_id"
                  :label="t.t('pages.settings_model_log.user_id', 'User ID')"
                  type="number"
                  clearable
                  clear-icon="mdi-close"
                  prepend-inner-icon="mdi-account-outline"
                />
              </VCol>
              <VCol cols="6" md="2">
                <VTextField
                  v-model="filters.model_id"
                  :label="t.t('pages.settings_model_log.model_id', 'Model ID')"
                  type="number"
                  clearable
                  clear-icon="mdi-close"
                  prepend-inner-icon="mdi-pound"
                />
              </VCol>
              <VCol cols="6" md="2">
                <VAutocomplete
                  v-model="filters.is_different"
                  :items="[
                    { id: '1', name: t.t('pages.settings_model_log.has_changes', 'Has Changes') },
                    { id: '0', name: t.t('pages.settings_model_log.no_changes', 'No Changes') },
                  ]"
                  item-title="name"
                  item-value="id"
                  :label="t.t('pages.settings_model_log.diff_label', 'Diff')"
                  clearable
                  clear-icon="mdi-close"
                />
              </VCol>
              <VCol cols="12" md="2" class="flex align-center">
                <VBtn size="small" color="error" variant="text" @click="clearAll">
                  {{ t.t('pages.settings_model_log.clear_all', 'Clear All') }}
                </VBtn>
              </VCol>
            </VRow>
          </VExpandTransition>
        </VCol>
      </VRow>
    </VCardText>

    <VDivider />

    <!-- ───────────────────────── TABLE ───────────────────────── -->
    <!-- Cursor pagination: VDataTable used purely for display, paging is handled manually
         via the Prev/Next controls below (no items-length / page model passed in). -->
    <ListTable
      client
      :grid="listView === 'grid'"
      :headers="headers"
      :items="data"
      :loading="loading"
      :items-per-page="-1"
      fixed-header
      hide-default-footer
    >
      <!-- Actor -->
      <template #item.actor="{ item }">
        <div class="d-flex align-center gap-2">
          <VAvatar size="34" color="primary" rounded="lg">
            <img
              v-if="userPhoto(item?.actor)"
              :src="userPhoto(item.actor)"
              alt=""
            />
            <span v-else class="text-white text-sm font-weight-medium">{{ userInitials(item?.actor) }}</span>
          </VAvatar>
          <div class="d-flex flex-column">
            <span class="text-sm font-semibold">{{ item?.actor?.name ?? '—' }}</span>
            <small class="text-medium-emphasis text-xs">{{ item?.actor?.email ?? '' }}</small>
          </div>
        </div>
      </template>

      <!-- Event -->
      <template #item.event="{ item }">
        <VChip
          size="small"
          :color="eventColor(item.event)"
          variant="tonal"
        >
          <VIcon start :icon="eventIcon(item.event)" size="12" />
          {{ item.event }}
        </VChip>
      </template>

      <!-- Model Type -->
      <template #item.model_type="{ item }">
        <div>
          <div class="text-sm font-semibold">{{ shortModelType(item.model_type) }}</div>
          <small class="text-medium-emphasis  ">ID: {{ item.model_id }}</small>
        </div>
      </template>

      <!-- Changed Fields -->
      <template #item.changes="{ item }">
        <div class="d-flex flex-wrap gap-1" style="max-width: 320px">
          <VChip
            v-for="field in (item.changes?.changed_fields ?? []).slice(0, 4)"
            :key="field"
            size="x-small"
            color="primary"
            variant="tonal"
          >
            {{ field }}
          </VChip>
          <VChip
            v-if="(item.changes?.changed_fields ?? []).length > 4"
            size="x-small"
            color="secondary"
            variant="tonal"
          >
            +{{ item.changes.changed_fields.length - 4 }} {{ t.t('pages.settings_model_log.more_suffix', 'more') }}
          </VChip>
        </div>
      </template>

      <!-- Is Different -->
      <template #item.is_different="{ item }">
        <VIcon
          :icon="item.is_different ? 'mdi-check-circle-outline' : 'mdi-minus-circle-outline'"
          :color="item.is_different ? 'success' : 'secondary'"
          size="20"
        />
      </template>

      <!-- Created At -->
      <template #item.created_at="{ item }">
        <span class="text-xs text-medium-emphasis">
          {{ formatDateBySelectedFormat(item?.created_at) }}
        </span>
      </template>

      <!-- Actions -->
      <template #item.actions="{ item }">
        <VBtn
          size="small"
          variant="tonal"
          color="info"
          @click="handleDetail(item)"
        >
          <VIcon start icon="mdi-eye-outline" size="14" />
          {{ t.t('pages.settings_model_log.diff_label', 'Diff') }}
        </VBtn>
      </template>
    </ListTable>

    <!-- ───────────────────────── CURSOR PAGINATION CONTROLS ───────────────────────── -->
    <VDivider />
    <VCardText class="d-flex align-center justify-space-between py-3">
      <VSelect
        v-model="perPage"
        :items="[10, 20, 50]"
        :label="t.t('pages.settings_model_log.per_page', 'Per page')"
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
          {{ t.t('pages.settings_model_log.prev', 'Prev') }}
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

  <!-- ───────────────────────── DETAIL / DIFF DIALOG ───────────────────────── -->
  <VDialog v-model="dialogDetail" max-width="860" scrollable>
    <VCard v-if="selectedLog">
      <VCardTitle class="d-flex align-center justify-space-between pa-4">
        <div class="d-flex align-center gap-3">
          <VChip :color="eventColor(selectedLog.event)" variant="tonal" size="small">
            <VIcon start :icon="eventIcon(selectedLog.event)" size="12" />
            {{ selectedLog.event }}
          </VChip>
          <span class="text-base font-semibold">
            {{ shortModelType(selectedLog.model_type) }}
            <span class="text-medium-emphasis font-normal">#{{ selectedLog.model_id }}</span>
          </span>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="dialogDetail = false" />
      </VCardTitle>

      <!-- Actor + Meta -->
      <VCardText class="pb-0">
        <VRow dense>
          <VCol cols="12" md="6">
            <div class="meta-block">
              <div class="meta-label">{{ t.t('pages.settings_model_log.actor', 'Actor') }}</div>
              <div class="d-flex align-center gap-2 mt-1">
                <VAvatar size="30" color="primary" rounded>
                  <img v-if="userPhoto(selectedLog?.actor)" :src="userPhoto(selectedLog.actor)" />
                  <span v-else class="text-white text-xs font-weight-medium">{{ userInitials(selectedLog?.actor) }}</span>
                </VAvatar>
                <div>
                  <div class="text-sm font-semibold">{{ selectedLog?.actor?.name ?? '—' }}</div>
                  <div class="text-xs text-medium-emphasis">{{ selectedLog?.actor?.email ?? '' }}</div>
                </div>
              </div>
            </div>
          </VCol>
          <VCol cols="6" md="3">
            <div class="meta-block">
              <div class="meta-label">{{ t.t('pages.settings_model_log.model_label', 'Model') }}</div>
              <div class="text-sm   mt-1">{{ selectedLog.model_type }}</div>
            </div>
          </VCol>
          <VCol cols="6" md="3">
            <div class="meta-block">
              <div class="meta-label">{{ t.t('pages.settings_model_log.logged_at', 'Logged At') }}</div>
              <div class="text-sm mt-1">{{ formatDateBySelectedFormat(selectedLog.created_at) }}</div>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider class="my-3" />

      <!-- Changed Fields Summary -->
      <VCardText class="pb-0" v-if="selectedLog?.changes?.changed_fields?.length">
        <div class="meta-label mb-2">{{ t.t('pages.settings_model_log.changed_fields', 'Changed Fields') }}</div>
        <div class="d-flex flex-wrap gap-1">
          <VChip
            v-for="field in selectedLog.changes.changed_fields"
            :key="field"
            size="small"
            color="warning"
            variant="tonal"
          >
            {{ field }}
          </VChip>
        </div>
      </VCardText>

      <VDivider class="my-3" />

      <!-- Diff View -->
      <VCardText class="pa-0">
        <!-- CREATED: show only new -->
        <template v-if="selectedLog.event === 'created'">
          <div class="diff-section-header diff-new-header">
            <VIcon icon="mdi-plus" size="14" class="me-1" /> {{ t.t('pages.settings_model_log.new_record', 'New Record') }}
          </div>
          <div class="diff-table-wrap">
            <table class="diff-table">
              <thead>
                <tr>
                  <th>{{ t.t('pages.settings_model_log.field_col', 'Field') }}</th>
                  <th>{{ t.t('pages.settings_model_log.value_col', 'Value') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="field in selectedLog.changes.changed_fields"
                  :key="field"
                  class="diff-row-new"
                >
                  <td class="diff-field">{{ field }}</td>
                  <td class="diff-val">{{ formatVal(selectedLog.changes.new?.[field]) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>

        <!-- DELETED: show only old -->
        <template v-else-if="selectedLog.event === 'deleted'">
          <div class="diff-section-header diff-old-header">
            <VIcon icon="mdi-trash-can-outline" size="14" class="me-1" /> {{ t.t('pages.settings_model_log.deleted_record', 'Deleted Record') }}
          </div>
          <div class="diff-table-wrap">
            <table class="diff-table">
              <thead>
                <tr>
                  <th>{{ t.t('pages.settings_model_log.field_col', 'Field') }}</th>
                  <th>{{ t.t('pages.settings_model_log.value_col', 'Value') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="field in selectedLog.changes.changed_fields"
                  :key="field"
                  class="diff-row-old"
                >
                  <td class="diff-field">{{ field }}</td>
                  <td class="diff-val">{{ formatVal(selectedLog.changes.old?.[field]) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>

        <!-- UPDATED: side-by-side diff of changed fields only -->
        <template v-else-if="selectedLog.event === 'updated'">
          <div class="diff-table-wrap">
            <table class="diff-table">
              <thead>
                <tr>
                  <th>{{ t.t('pages.settings_model_log.field_col', 'Field') }}</th>
                  <th class="diff-old-header">{{ t.t('pages.settings_model_log.before_col', 'Before') }}</th>
                  <th class="diff-new-header">{{ t.t('pages.settings_model_log.after_col', 'After') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="field in selectedLog.changes.changed_fields"
                  :key="field"
                >
                  <td class="diff-field">{{ field }}</td>
                  <td class="diff-val diff-old-cell">
                    {{ formatVal(selectedLog.changes.old?.[field]) }}
                  </td>
                  <td class="diff-val diff-new-cell">
                    {{ formatVal(selectedLog.changes.new?.[field]) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </VCardText>

      <VDivider class="mt-3" />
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
import { useTranslateStore } from "@/stores/translate";
import { formatDateBySelectedFormat } from "@/utils/format";
import axiosInstance from "@/utils/axiosInstance";
import AppDateTimePicker from "@/@core/components/app-form-elements/AppDateTimePicker.vue";

const t = useTranslateStore();
const listView = useListView();

const headers = computed(() => [
  { title: t.t('pages.settings_model_log.actor', 'Actor'),             key: "actor",        sortable: false, minWidth: 180 },
  { title: t.t('pages.settings_model_log.event_label', 'Event'),       key: "event",        sortable: false },
  { title: t.t('pages.settings_model_log.model_label', 'Model'),       key: "model_type",   sortable: false, minWidth: 160 },
  { title: t.t('pages.settings_model_log.changed_fields', 'Changed Fields'), key: "changes", sortable: false, minWidth: 240 },
  { title: t.t('pages.settings_model_log.has_diff', 'Has Diff'),       key: "is_different", sortable: false },
  { title: t.t('common.created_at', 'Created At'),                     key: "created_at",   sortable: false },
  { title: "",              key: "actions",      sortable: false },
]);

//::::::::::::::::::::::::::::::::::::::::::::::::::::: STATES
const loading = ref(false);
const pending = ref(false);
const data    = ref([]);

// Dropdown options from API
const events     = ref([]);
const modelTypes = ref([]);

//:::::::::::::::::::::::: DIALOG
const dialogRef   = ref();
const dialogDetail = ref(false);
const selectedLog  = ref(null);

//:::::::::::::::::::::::: CURSOR PAGINATION
const perPage     = ref(10);
const cursor      = ref(null);       // cursor to send for the current request
const nextCursor  = ref(null);       // cursor returned by API for the next page
const cursorStack = ref([]);         // history of cursors so we can go back
const hasMore     = ref(false);
const { trigger } = useSnackbar();

//:::::::::::::::::::::::: FILTER
const searchQuery       = ref("");
const selectedEvent     = ref(null);
const selectedModelType = ref(null);
const showFilter        = ref(false);

const filters = ref({
  date_from:    null,
  date_to:      null,
  user_id:      null,
  model_id:     null,
  is_different: null,
});

const activeFilterCount = computed(() =>
  Object.values(filters.value).filter((v) => v !== null && v !== "").length,
);

const clearFilters = () => {
  Object.keys(filters.value).forEach((k) => (filters.value[k] = null));
};

// Toolbar: everything (top filters + the panel) clears at once.
const hasFilters = computed(() => !!searchQuery.value || (selectedEvent.value !== null && selectedEvent.value !== undefined) || (selectedModelType.value !== null && selectedModelType.value !== undefined) || !!activeFilterCount.value);
const clearAll = () => {
  searchQuery.value = "";
  selectedEvent.value = null;
  selectedModelType.value = null;
  clearFilters();
};

//::::::::::::::::::::::::::::::::::::::::::::::::::::: HELPERS

const eventColor = (event) => {
  const map = { created: "success", updated: "warning", deleted: "error" };
  return map[event] ?? "secondary";
};

const eventIcon = (event) => {
  const map = { created: "mdi-plus", updated: "mdi-pencil-outline", deleted: "mdi-trash-can-outline" };
  return map[event] ?? "mdi-circle-outline";
};

const shortModelType = (modelType) => {
  if (!modelType) return "—";
  return modelType.split("\\").pop();
};

const formatVal = (val) => {
  if (val === null || val === undefined) return "null";
  if (typeof val === "boolean") return val ? "true" : "false";
  if (typeof val === "object") return JSON.stringify(val);
  return String(val);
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

    // Quick filters
    if (selectedEvent.value)     params.append("event", selectedEvent.value);
    if (selectedModelType.value) params.append("model_type", selectedModelType.value);

    // Advanced filters
    Object.entries(filters.value).forEach(([key, val]) => {
      if (val !== null && val !== "") params.append(key, val);
    });

    const res = await axiosInstance.get(`/setting/model-log?${params.toString()}`);
    data.value        = res.data.data;
    events.value      = res.data.events ?? [];
    modelTypes.value  = res.data.model_types ?? [];
    nextCursor.value  = res.data.meta.next_cursor;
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

const handleDetail = (item) => {
  selectedLog.value  = item;
  dialogDetail.value = true;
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

watch(searchQuery, debouncedSearch);
watch([selectedEvent, selectedModelType], debouncedFilter);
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
.meta-block {
  background: rgba(var(--v-theme-on-surface), 0.03);
  border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
  border-radius: 8px;
  padding: 10px 14px;
}

.meta-label {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: rgba(var(--v-theme-on-surface), 0.45);
}

.diff-table-wrap {
  overflow-x: auto;
  padding: 0 16px 16px;
}

.diff-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.diff-table th {
  padding: 8px 12px;
  text-align: left;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: rgba(var(--v-theme-on-surface), 0.5);
  border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.diff-table td {
  padding: 7px 12px;
  border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.05);
  vertical-align: top;
}

.diff-field {
  font-family: monospace;
  font-size: 12px;
  font-weight: 600;
  color: rgba(var(--v-theme-on-surface), 0.7);
  white-space: nowrap;
  width: 180px;
}

.diff-val {
  font-family: monospace;
  font-size: 12px;
  word-break: break-all;
}

.diff-old-cell {
  background: rgba(var(--v-theme-error), 0.06);
  color: rgb(var(--v-theme-error));
}

.diff-new-cell {
  background: rgba(var(--v-theme-success), 0.06);
  color: rgb(var(--v-theme-success));
}

.diff-row-new td {
  background: rgba(var(--v-theme-success), 0.05);
}

.diff-row-old td {
  background: rgba(var(--v-theme-error), 0.05);
}

.diff-section-header {
  display: flex;
  align-items: center;
  font-size: 12px;
  font-weight: 600;
  padding: 8px 16px;
  margin-bottom: 4px;
}

.diff-old-header {
  background: rgba(var(--v-theme-error), 0.08);
  color: rgb(var(--v-theme-error));
}

.diff-new-header {
  background: rgba(var(--v-theme-success), 0.08);
  color: rgb(var(--v-theme-success));
}
</style>