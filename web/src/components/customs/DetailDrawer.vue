<!--
  Read-only detail of one record, as a drawer from the right (same look as
  the create / update forms). The page gives either a `url` to load (its JSON
  response is handed to `build`) or the row `item` itself, and a `build`
  function from utils/detailViews.js that turns it into:
    { title, subtitle, icon, chips: [{ text, color }],
      sections: [{ title, fields: [{ icon, label, value, chip, full }] }],
      tables:   [{ title, headers: [{ title, key, align }], rows, empty }] }
  A cell or field given as { text, color } shows as a chip; a header
  chip with plain: true (and an optional icon) shows as plain text.
  Slot #actions (gets the loaded response) adds buttons next to Close.
-->
<template>
  <FormDrawer v-model="isVisible" :width="width">
    <DialogCloseBtn @click="isVisible = false" />
    <VCard :loading="loading">
      <VCardText v-if="view" class="pb-0 detail-head">
        <div class="d-flex align-center gap-3 pe-8">
          <VAvatar size="48" rounded="lg" color="primary" variant="tonal">
            <VIcon :icon="view.icon || 'mdi-information-outline'" size="26" />
          </VAvatar>
          <div class="min-w-0 flex-grow-1">
            <!-- Title with its status chips right beside it (wrapping when long). -->
            <div class="d-flex flex-wrap align-center gap-x-2 gap-y-2">
              <h5 class="text-h5 text-truncate detail-title">{{ view.title || '-' }}</h5>
              <template v-for="(c, i) in (view.chips || []).filter((x) => x?.text)" :key="i">
                <span v-if="c.plain" class="d-inline-flex align-center gap-1 text-no-wrap text-body-2">
                  <VIcon v-if="c.icon" :icon="c.icon" size="18" color="primary" />{{ c.text }}
                </span>
                <VChip v-else size="small" :color="c.color || 'secondary'">{{ c.text }}</VChip>
              </template>
            </div>
            <div v-if="view.subtitle" class="text-body-2 text-medium-emphasis text-truncate">{{ view.subtitle }}</div>
          </div>
        </div>
      </VCardText>

      <VCardText v-if="view" class="detail-body">
        <!-- 👉 Label / value sections -->
        <section v-for="(s, si) in view.sections || []" :key="`s${si}`" class="mb-5">
          <div v-if="s.title" class="detail-caption">{{ s.title }}</div>
          <div class="detail-fields">
            <div v-for="(f, fi) in s.fields.filter((x) => x && !x.hidden)" :key="fi" class="detail-field" :class="{ 'detail-field--full': f.full }">
              <div class="detail-label">
                <VIcon :icon="f.icon || 'mdi-circle-small'" size="18" class="detail-label-icon" />
                <span>{{ f.label }}</span>
              </div>
              <div class="detail-value">
                <VChip v-if="f.chip" :color="f.chip">{{ blank(f.value) }}</VChip>
                <template v-else>{{ blank(f.value) }}</template>
              </div>
            </div>
          </div>
        </section>

        <!-- 👉 Related rows -->
        <section v-for="(tb, ti) in view.tables || []" :key="`t${ti}`" class="mb-5">
          <div class="detail-caption">{{ tb.title }} <small v-if="tb.rows?.length" class="text-disabled">({{ tb.rows.length }})</small></div>
          <VTable v-if="tb.rows?.length" class="detail-table border rounded">
            <thead>
              <tr>
                <th v-for="h in tb.headers" :key="h.key" :class="`text-${h.align || 'start'} text-no-wrap`">{{ h.title }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, ri) in tb.rows" :key="ri">
                <td v-for="h in tb.headers" :key="h.key" :class="`text-${h.align || 'start'} text-no-wrap`">
                  <VChip v-if="row[h.key] && typeof row[h.key] === 'object'" :color="row[h.key].color || 'secondary'" size="small">{{ row[h.key].text }}</VChip>
                  <template v-else>{{ blank(row[h.key]) }}</template>
                </td>
              </tr>
            </tbody>
          </VTable>
          <div v-else class="text-body-2 text-disabled">{{ tb.empty || t.t('common.no_data', 'No data') }}</div>
        </section>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <slot name="actions" :data="response" />
        <VBtn color="secondary" variant="tonal" @click="isVisible = false">
          {{ t.t('common.close', 'Close') }}
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  url: { type: String, default: "" },
  item: { type: Object, default: null },
  build: { type: Function, required: true },
  width: { type: [Number, String], default: 640 },
});

const emit = defineEmits(["update:modelValue"]);

const t = useTranslateStore();

const isVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const response = ref(null);
const loading = ref(false);

// Rebuilt when the language changes too.
const view = computed(() => (response.value ? props.build(response.value, t) : null));

const blank = (v) => (v === null || v === undefined || v === "" ? "-" : v);

const load = async () => {
  response.value = null;
  if (!props.url) {
    response.value = props.item ? { data: props.item } : null;
    return;
  }
  loading.value = true;
  try {
    const res = await axiosInstance.get(props.url);
    response.value = res.data;
  } catch (error) {
    console.error("Error loading detail:", error);
    isVisible.value = false;
  } finally {
    loading.value = false;
  }
};

watch(isVisible, (value, old) => {
  if (value && !old) load();
});
</script>

<style scoped>
/* A scrollable dialog lets every card section shrink and scroll; the header
   keeps its full height, only the body scrolls. */
.detail-head {
  flex: 0 0 auto !important;
  overflow: visible !important;
}

.detail-title {
  max-inline-size: 100%;
}

.detail-body {
  padding-block-start: 20px !important;
}

.detail-caption {
  color: rgb(var(--v-theme-primary));
  font-size: 0.8125rem;
  font-weight: 600;
  letter-spacing: 0.02em;
  margin-block-end: 0.5rem;
  text-transform: uppercase;
}

/* One field per row: icon + label on the left, value on the right, a dashed
   hairline between rows (the same look as the list grid cards). Long values
   (full: true — address, notes…) go under their label instead. */
.detail-field {
  display: flex;
  align-items: center;
  gap: 16px;
  justify-content: space-between;
  min-block-size: 44px;
  padding-block: 6px;
}

.detail-field + .detail-field {
  border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
}

.detail-field--full {
  flex-direction: column;
  align-items: stretch;
  gap: 4px;
  justify-content: center;
}

.detail-label {
  display: flex;
  flex: 0 0 auto;
  align-items: center;
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
  font-size: 0.9375rem;
  gap: 8px;
  white-space: nowrap;
}

.detail-label-icon {
  color: rgb(var(--v-theme-primary));
  opacity: 0.85;
}

.detail-value {
  min-inline-size: 0;
  color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
  font-weight: 500;
  line-height: 1.6;
  text-align: end;
  white-space: pre-line;
  word-break: break-word;
}

.detail-field--full .detail-value {
  padding-inline-start: 26px;
  text-align: start;
}

.detail-table :deep(th),
.detail-table :deep(td) {
  block-size: 40px !important;
  font-size: 0.8125rem;
}
</style>
