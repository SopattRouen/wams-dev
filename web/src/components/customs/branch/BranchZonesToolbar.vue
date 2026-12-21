<!--
  Branch + zones filters for a list toolbar (two columns of its VRow):
  compact, the first zone then "+N". For dialogs use BranchZonesFields.
  v-model:branch-id  the branch (hidden for a user tied to one branch, or
                     when a branch is picked in the navbar)
  v-model:zone-ids   the zones (empty = all); a zone of another branch
                     drops out when the branch changes
  zones              /zone/options rows (id, branch_id, title)
  inline             plain boxes for a flex header (no VCol grid), e.g. the dashboard
-->
<template>
  <component :is="inline ? 'div' : VCol" v-if="!branchLocked && !currentBranch" v-bind="colAttrs">
    <BranchSelect :model-value="branchId" variant="outlined" :hide-details="inline" @update:model-value="emit('update:branchId', $event)" />
  </component>
  <component :is="inline ? 'div' : VCol" v-bind="colAttrs">
    <VAutocomplete
      :model-value="zoneIds"
      :items="branchZones"
      item-title="title"
      item-value="id"
      multiple
      clearable
      clear-icon="mdi-close"
      variant="outlined"
      :hide-details="inline"
      :label="label || t.t('pages.invoices.zone', 'Zone')"
      :no-data-text="t.t('common.no_data', 'No data')"
      @update:model-value="emit('update:zoneIds', $event ?? [])"
    >
      <template #selection="{ item, index }">
        <span v-if="index === 0" class="text-truncate">{{ item.title }}</span>
        <span v-else-if="index === 1" class="text-medium-emphasis text-no-wrap ms-1">+{{ zoneIds.length - 1 }}</span>
      </template>
    </VAutocomplete>
  </component>
</template>

<script setup>
import BranchSelect from "@/components/customs/branch/BranchSelect.vue";
import { useBranches } from "@/composables/useBranches";
import { useTranslateStore } from "@/stores/translate";
import { computed, watch } from "vue";
import { VCol } from "vuetify/components";

const props = defineProps({
  branchId: { type: [Number, String], default: null },
  zoneIds: { type: Array, default: () => [] },
  zones: { type: Array, default: () => [] },
  label: { type: String, default: "" },
  inline: { type: Boolean, default: false },
});

const emit = defineEmits(["update:branchId", "update:zoneIds"]);

const t = useTranslateStore();
const { current: currentBranch, locked: branchLocked } = useBranches();

const colAttrs = computed(() => (props.inline ? { style: "inline-size: 200px; max-inline-size: 100%" } : { cols: 12, sm: 6, md: 2 }));
const branchZones = computed(() => (props.branchId ? props.zones.filter((z) => z.branch_id === props.branchId) : props.zones));

watch(
  () => props.branchId,
  () => {
    const ids = new Set(branchZones.value.map((z) => z.id));
    if (props.zoneIds.some((id) => !ids.has(id))) emit("update:zoneIds", props.zoneIds.filter((id) => ids.has(id)));
  },
);
</script>
