<!--
  Table / grid switch for a list toolbar (v-model: "table" | "grid").
  A framed pair as tall as the toolbar's other buttons; the active view sits
  in a soft primary circle.
-->
<template>
  <div class="list-view-toggle">
    <VBtn
      v-for="opt in options"
      :key="opt.value"
      v-tooltip="opt.title"
      icon
      size="40"
      variant="text"
      :color="view === opt.value ? 'primary' : 'secondary'"
      :class="{ 'is-active': view === opt.value }"
      :aria-pressed="view === opt.value"
      @click="view = opt.value"
    >
      <VIcon :icon="opt.icon" />
    </VBtn>
  </div>
</template>

<script setup>
import { useTranslateStore } from "@/stores/translate";
import { computed } from "vue";

const view = defineModel({ type: String, default: "table" });
const t = useTranslateStore();

const options = computed(() => [
  { value: "grid", icon: "mdi-view-grid-outline", title: t.t("common.grid_view", "Grid view") },
  { value: "table", icon: "mdi-view-agenda-outline", title: t.t("common.table_view", "Table view") },
]);
</script>

<style lang="scss">
.list-view-toggle {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 8px;
  block-size: 48px;
  gap: 2px;
  padding-inline: 3px;

  // Not the toolbar's 48px square: these sit inside the frame.
  .v-btn.v-btn--icon {
    --v-btn-height: 40px;

    block-size: 40px;
    inline-size: 40px;
  }

  .v-btn.is-active {
    background: rgba(var(--v-theme-primary), 0.12);
  }
}
</style>
