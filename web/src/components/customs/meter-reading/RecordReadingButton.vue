<!-- "Record reading" for a waiting meter, or a customer's waiting meters
     (count shown when several). A lock when the period is closed. -->
<template>
  <VIcon v-if="item.billing_period?.is_closed" icon="mdi-lock-outline" size="18" color="secondary" class="mx-2" />
  <VBtn
    v-else-if="hasPermission('create-meter-readings')"
    variant="tonal"
    color="success"
    size="small"
    prepend-icon="mdi-pencil-plus-outline"
    @click="emit('record', item)"
  >
    {{ t.t('pages.meter_readings.record', 'Record Reading') }}<template v-if="count > 1">&nbsp;({{ count }})</template>
  </VBtn>
</template>

<script setup>
import { useTranslateStore } from "@/stores/translate";
import { hasPermission } from "@/utils/hasPermission";
import { computed } from "vue";

const props = defineProps({
  // A customer row (pending = number waiting) or one meter's row.
  item: { type: Object, required: true },
});
const emit = defineEmits(["record"]);
const t = useTranslateStore();
const count = computed(() => (typeof props.item.pending === "number" ? props.item.pending : 1));
</script>
