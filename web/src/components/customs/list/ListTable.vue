<!--
  ListTable: VDataTableServer (or, with client, VDataTable) with every cell
  on one line, plus a grid view.

  Use it in place of the table: all props, events and #item.<key>
  slots pass straight through. A #card="{ item }" slot draws each card
  of the grid view itself. Otherwise, with grid, the same rows show as cards:
  the first column is the card title, each other column a "label: value"
  line with an icon (header.icon, else utils/fieldIcons by key) (drawn by the same #item.<key> slot), and the actions column at the
  bottom. Paging, per-page and loading stay the table's own.
-->
<template>
  <component
    :is="client ? VDataTable : VDataTableServer"
    v-bind="$attrs"
    :headers="headers"
    :hide-default-header="grid"
    class="list-table"
    :class="{ 'list-table--grid': grid }"
  >
    <template v-for="name in passSlots" :key="name" #[name]="p">
      <slot :name="name" v-bind="p || {}" />
    </template>

    <template v-if="grid" #body="{ items }">
      <tr class="list-grid-row">
        <td :colspan="headers.length">
          <VProgressLinear v-if="$attrs.loading" indeterminate color="primary" class="mb-3" />
          <VRow v-if="items.length">
            <VCol v-for="(row, i) in items" :key="rowKey(row, i)" cols="12" sm="6" lg="4" xl="3">
              <!-- A page's own card (#card), else the default label: value card. -->
              <slot v-if="$slots.card" name="card" :item="raw(row)" :index="i" />
              <VCard v-else variant="outlined" class="list-grid-card h-100 d-flex flex-column">
                <VCardItem v-if="titleHeader" class="list-grid-head">
                  <div class="text-h6 text-truncate">
                    <slot :name="`item.${titleHeader.key}`" v-bind="cellProps(row, titleHeader, i)">{{ show(raw(row), titleHeader.key) }}</slot>
                  </div>
                </VCardItem>
                <VCardText class="list-grid-body flex-grow-1">
                  <div v-for="h in fieldHeaders" :key="h.key" class="list-grid-field">
                    <span class="list-grid-label text-medium-emphasis">
                      <VIcon :icon="h.icon || fieldIcon(h.key)" size="18" class="list-grid-label-icon" />
                      <span>{{ h.title }}</span>
                    </span>
                    <span class="list-grid-value">
                      <slot :name="`item.${h.key}`" v-bind="cellProps(row, h, i)">{{ show(raw(row), h.key) }}</slot>
                    </span>
                  </div>
                </VCardText>
                <template v-if="actionHeader">
                  <VDivider />
                  <VCardActions class="list-grid-actions">
                    <slot :name="`item.${actionHeader.key}`" v-bind="cellProps(row, actionHeader, i)" />
                  </VCardActions>
                </template>
              </VCard>
            </VCol>
          </VRow>
          <div v-else-if="!$attrs.loading" class="text-center text-medium-emphasis py-8">
            {{ t.t('common.no_data', 'No data available') }}
          </div>
        </td>
      </tr>
    </template>
  </component>
</template>

<script setup>
import { useTranslateStore } from "@/stores/translate";
import { fieldIcon } from "@/utils/fieldIcons";
import { computed, provide, useSlots } from "vue";
import { VDataTable, VDataTableServer } from "vuetify/components";

defineOptions({ inheritAttrs: false });

const props = defineProps({
  headers: { type: Array, default: () => [] },
  grid: { type: Boolean, default: false },
  // A client-side VDataTable instead of VDataTableServer.
  client: { type: Boolean, default: false },
});

const t = useTranslateStore();
const slots = useSlots();

// RowMenu shows its items as buttons on the cards in grid view.
provide("listGrid", computed(() => props.grid));

// In grid mode the body is ours; every other slot goes to the table (#card is ours).
const passSlots = computed(() => Object.keys(slots).filter((n) => n !== "card" && !(props.grid && n === "body")));

const isAction = (h) => h.key === "action" || h.key === "actions";
// A running-number column means nothing on a card.
const isIndex = (h) => h.key === "index" || h.key === "no";
const actionHeader = computed(() => props.headers.find(isAction));
const titleHeader = computed(() => props.headers.find((h) => !isAction(h) && !isIndex(h)));
const fieldHeaders = computed(() => props.headers.filter((h) => !isAction(h) && !isIndex(h) && h !== titleHeader.value));

const raw = (row) => row?.raw ?? row;
const rowKey = (row, i) => raw(row)?.id ?? i;
const get = (obj, path) => String(path).split(".").reduce((o, k) => o?.[k], obj);
const show = (obj, key) => {
  const v = get(obj, key);
  return v === null || v === undefined || v === "" ? "-" : v;
};
const cellProps = (row, column, index) => ({
  item: raw(row),
  internalItem: row,
  value: get(raw(row), column.key),
  column,
  index,
});
</script>

<style lang="scss">
// Every cell on one line; a wide table scrolls sideways instead.
.list-table > .v-table__wrapper > table > tbody > tr > td {
  white-space: nowrap;
}

.list-table--grid {
  > .v-table__wrapper > table > tbody > tr.list-grid-row {
    > td {
      block-size: auto !important;
      padding-block: 16px !important;
      white-space: normal;
    }

    &:hover > td {
      background: transparent !important;
    }
  }
}

.list-grid-card {
  // Title row, then the fields, then the actions — each with its own room.
  .list-grid-head {
    padding: 20px 20px 12px;
  }

  .list-grid-body {
    padding: 0 20px 12px;
  }

  // One field per line, a hairline between lines so values stay on their row.
  .list-grid-field {
    display: flex;
    align-items: center;
    gap: 16px;
    justify-content: space-between;
    min-block-size: 44px;
    padding-block: 6px;

    & + .list-grid-field {
      border-block-start: 1px dashed rgba(var(--v-border-color), var(--v-border-opacity));
    }
  }

  .list-grid-label {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    font-size: 0.9375rem;
    gap: 8px;
    white-space: nowrap;
  }

  .list-grid-label-icon {
    color: rgb(var(--v-theme-primary));
    opacity: 0.85;
  }

  .list-grid-value {
    overflow: hidden;
    min-inline-size: 0;
    text-align: end;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .list-grid-actions {
    gap: 4px;
    min-block-size: 0;
    padding: 8px 12px;
  }
}
</style>
