<!--
  A create / update form shown as a drawer sliding in from the right, full
  height. Used in place of VDialog: same v-model, persistent, slots…, so it
  still stacks over other dialogs, keeps focus inside and respects persistent.
  Width: 480px, or 640px for forms that were wide dialogs (max-width ≥ 700),
  or the width prop. Styles: .form-drawer in styles.scss.
-->
<script setup>
import { computed, useAttrs } from "vue";

defineOptions({ inheritAttrs: false });

const props = defineProps({
  width: { type: [Number, String], default: null },
});

const attrs = useAttrs();

const drawerWidth = computed(() => {
  if (props.width) return `${parseInt(props.width, 10)}px`;
  const dialogWidth = parseInt(attrs["max-width"] ?? attrs.maxWidth ?? attrs.width ?? 0, 10);

  return dialogWidth >= 700 ? "640px" : "480px";
});

// Dialog-only sizing doesn't apply to a drawer.
const dialogAttrs = computed(() => {
  const rest = { ...attrs };
  for (const key of ["max-width", "maxWidth", "width", "fullscreen-mobile", "fullscreenMobile", "scrollable"]) delete rest[key];

  return rest;
});
</script>

<template>
  <VDialog
    v-bind="dialogAttrs"
    scrollable
    transition="scroll-x-reverse-transition"
    class="form-drawer"
    :style="{ '--form-drawer-width': drawerWidth }"
  >
    <template v-for="(_, name) in $slots" #[name]="scope">
      <slot :name="name" v-bind="scope || {}" />
    </template>
  </VDialog>
</template>
