<!--
  RowMenu: a row's extra actions (VListItem children).
  In a table: behind a ⋮ button, as a menu.
  In ListTable's grid view: the same items laid out as round icon buttons
  on the card, each with its label as a tooltip.
-->
<template>
  <VList
    v-if="grid"
    ref="inlineRef"
    class="row-menu-inline"
    density="default"
    bg-color="transparent"
    @mouseover="hover"
    @focusin="hover"
    @mouseleave="tip.open = false"
    @focusout="tip.open = false"
  >
    <slot />
    <!-- One tooltip, moved to the icon under the pointer (the items are slot content) -->
    <VTooltip v-model="tip.open" :activator="tip.el" location="top">{{ tip.text }}</VTooltip>
  </VList>
  <VBtn v-else v-tooltip="t.t('common.more_actions', 'More actions')" icon variant="text" color="medium-emphasis">
    <VIcon icon="mdi-dots-vertical" />
    <VMenu activator="parent">
      <VList>
        <slot />
      </VList>
    </VMenu>
  </VBtn>
</template>

<script setup>
import { useTranslateStore } from "@/stores/translate";
import { computed, inject, nextTick, onMounted, onUpdated, reactive, ref } from "vue";

const t = useTranslateStore();

const listGrid = inject("listGrid", null);
const grid = computed(() => !!listGrid?.value);

// Icon-only in grid view: each item's title shows as its tooltip (and is
// its accessible name).
const tip = reactive({ open: false, el: undefined, text: "" });
const hover = (event) => {
  const li = event.target.closest?.(".v-list-item");
  const text = li?.getAttribute("aria-label");
  if (!li || !text) return;
  if (tip.el !== li) {
    tip.el = li;
    tip.text = text;
  }
  tip.open = true;
};

const inlineRef = ref();
const label = () => {
  const el = inlineRef.value?.$el;
  if (!el) return;
  el.querySelectorAll(".v-list-item").forEach((li) => {
    const text = li.querySelector(".v-list-item-title")?.textContent?.trim();
    if (text) li.setAttribute("aria-label", text);
  });
};
onMounted(() => nextTick(label));
onUpdated(() => nextTick(label));
</script>

<style lang="scss">
.v-list.row-menu-inline {
  display: flex;
  flex-wrap: wrap;
  padding: 0;
  gap: 2px;

  > .v-divider {
    display: none;
  }

  .v-list-item {
    justify-content: center;
    padding: 0 !important;
    border-radius: 50%;
    block-size: 40px;
    inline-size: 40px;
    min-block-size: 40px;

    .v-list-item__prepend {
      margin: 0;

      > .v-icon {
        margin-inline-end: 0 !important;
        opacity: 1;
      }
    }

    .v-list-item__spacer,
    .v-list-item__content {
      display: none;
    }
  }
}
</style>
