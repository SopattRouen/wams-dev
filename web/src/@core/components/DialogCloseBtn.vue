<script setup>
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  icon: {
    type: String,
    required: false,
    default: 'mdi-close',
  },
  iconSize: {
    type: String,
    required: false,
    default: '20',
  },
})
</script>

<template>
  <IconBtn
    v-tooltip="t.t('common.close', 'Close')"
    variant="elevated"
    size="30"
    :ripple="false"
    class="v-dialog-close-btn"
  >
    <VIcon
      :icon="props.icon"
      :size="props.iconSize"
    />
  </IconBtn>
</template>
