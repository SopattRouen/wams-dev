<template>
  <!-- The app's notice box (used instead of VAlert): thin tinted outline, a
       small icon on the first line and normal-coloured text.
       <NoticeAlert color="warning">…</NoticeAlert>
       <NoticeAlert type="info" title="…" icon="mdi-lock-outline" compact closable @click:close="…">…</NoticeAlert>
       A title can also be given as <div class="notice-alert__title">…</div>
       inside, or with the #title slot. -->
  <div
    class="notice-alert"
    :class="{ 'notice-alert--compact': isCompact }"
    :style="{ '--notice-color': `var(--v-theme-${tone})` }"
    :role="tone === 'error' || tone === 'warning' ? 'alert' : 'note'"
  >
    <slot name="prepend">
      <VIcon v-if="icon !== false" class="notice-alert__icon" :icon="iconName" :size="isCompact ? 16 : 18" />
    </slot>
    <div class="notice-alert__body">
      <div v-if="title || $slots.title" class="notice-alert__title"><slot name="title">{{ title }}</slot></div>
      <div class="notice-alert__text">
        <slot>{{ text }}</slot>
      </div>
    </div>
    <button v-if="closable" type="button" class="notice-alert__close" :aria-label="'Close'" @click="emit('click:close', $event)">
      <VIcon icon="mdi-close" size="16" />
    </button>
  </div>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({
  // A theme colour: warning, info, success, error, primary, secondary …
  color: { type: String, default: "" },
  // VAlert-style alias of color.
  type: { type: String, default: "" },
  // An icon name, or false for none; empty picks one from the colour.
  icon: { type: [String, Boolean], default: "" },
  title: { type: String, default: "" },
  text: { type: String, default: "" },
  compact: { type: Boolean, default: false },
  // VAlert-style: density="compact" is the same as compact.
  density: { type: String, default: "" },
  closable: { type: Boolean, default: false },
});
const emit = defineEmits(["click:close"]);

const ICONS = {
  warning: "mdi-alert-outline",
  info: "mdi-information-outline",
  success: "mdi-check-circle-outline",
  error: "mdi-alert-circle-outline",
};
const tone = computed(() => props.color || props.type || "info");
const isCompact = computed(() => props.compact || props.density === "compact");
const iconName = computed(() => (typeof props.icon === "string" && props.icon) || ICONS[tone.value] || "mdi-information-outline");
</script>

<style>
/* Not scoped: .notice-alert__title is also used for titles written inside the slot. */
.notice-alert {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px 16px;
  border: 1px solid rgba(var(--notice-color), 0.24);
  border-radius: 8px;
  background: rgba(var(--notice-color), 0.05);
}
.notice-alert__icon {
  flex-shrink: 0;
  margin-block-start: 3px;
  color: rgb(var(--notice-color));
}
.notice-alert__body {
  flex: 1;
  min-inline-size: 0;
}
.notice-alert__title {
  margin-block-end: 2px;
  color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
  font-size: 0.9375rem;
  font-weight: 600;
}
.notice-alert__text {
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
  font-size: 0.875rem;
  line-height: 1.75;
}
.notice-alert__close {
  display: inline-flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  inline-size: 24px;
  block-size: 24px;
  border-radius: 6px;
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
  cursor: pointer;
}
.notice-alert__close:hover {
  background: rgba(var(--notice-color), 0.12);
}
.notice-alert--compact {
  gap: 10px;
  padding: 8px 12px;
}
.notice-alert--compact .notice-alert__icon {
  margin-block-start: 2px;
}
</style>
