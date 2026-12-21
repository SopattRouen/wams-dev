<!--
  Branch + zones picker for the invoice dialogs (generate, print).
  v-model:branch-id  the branch (null = all; hidden for a user tied to one
                     branch, or when a branch is picked in the navbar)
  v-model:zone-ids   the zones (empty = all zones of the branch); a zone of
                     another branch drops out when the branch changes
  zones              /zone/options rows (id, branch_id, title)
  The API takes them as branch_id and zone_ids[] (sub-zones included).
-->
<template>
  <VRow>
    <VCol v-if="!branchLocked && !currentBranch" cols="12">
      <BranchSelect
        :model-value="branchId"
        :label="t.t('dialogs.generate_invoice.branch', 'Branch (all when empty)')"
        @update:model-value="emit('update:branchId', $event)"
      />
    </VCol>
    <VCol cols="12">
      <VAutocomplete
        :model-value="zoneIds"
        :items="branchZones"
        item-title="title"
        item-value="id"
        multiple
        chips
        closable-chips
        clearable
        clear-icon="mdi-close"
        :label="t.t('dialogs.generate_invoice.zones', 'Zones (all when empty)')"
        :no-data-text="t.t('common.no_data', 'No data')"
        @update:model-value="emit('update:zoneIds', $event ?? [])"
      >
        <template #prepend-item>
          <VListItem :title="t.t('common.select_all', 'Select all')" @click="toggleAll">
            <template #prepend>
              <VCheckboxBtn :model-value="allZones" :indeterminate="zoneIds.length > 0 && !allZones" />
            </template>
          </VListItem>
          <VDivider />
        </template>
      </VAutocomplete>
    </VCol>
  </VRow>
</template>

<script setup>
import BranchSelect from "@/components/customs/branch/BranchSelect.vue";
import { useBranches } from "@/composables/useBranches";
import { useTranslateStore } from "@/stores/translate";
import { computed, watch } from "vue";

const props = defineProps({
  branchId: { type: [Number, String], default: null },
  zoneIds: { type: Array, default: () => [] },
  zones: { type: Array, default: () => [] },
});

const emit = defineEmits(["update:branchId", "update:zoneIds"]);

const t = useTranslateStore();
const { current: currentBranch, locked: branchLocked } = useBranches();

const branchZones = computed(() => (props.branchId ? props.zones.filter((z) => z.branch_id === props.branchId) : props.zones));
const allZones = computed(() => branchZones.value.length > 0 && props.zoneIds.length === branchZones.value.length);
const toggleAll = () => emit("update:zoneIds", allZones.value ? [] : branchZones.value.map((z) => z.id));

watch(
  () => props.branchId,
  () => {
    const ids = new Set(branchZones.value.map((z) => z.id));
    if (props.zoneIds.some((id) => !ids.has(id))) emit("update:zoneIds", props.zoneIds.filter((id) => ids.has(id)));
  },
);
</script>
