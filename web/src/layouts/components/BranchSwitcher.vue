<template>
  <!-- Hidden until there is more than one branch to choose from. -->
  <VBtn
    v-if="loaded && (locked || branches.length > 1)"
    variant="text"
    :color="current ? 'primary' : 'secondary'"
    rounded="lg"
    :ripple="switchable"
    class="branch-switcher"
    :class="{ 'pe-none': !switchable }"
  >
    <VIcon icon="mdi-domain" start />
    <span class="text-truncate">{{ currentTitle }}</span>
    <VIcon v-if="switchable" icon="mdi-chevron-down" end />

    <!-- A user of several branches switches between theirs (no "All"). -->
    <VMenu v-if="switchable" activator="parent" location="bottom end" offset="8px">
      <VList class="pa-1 rounded-lg" min-width="220">
        <VListSubheader>{{ t.t('branch_switcher.title', 'Working branch') }}</VListSubheader>
        <VListItem
          v-if="!locked"
          :active="!current"
          active-color="primary"
          rounded="lg"
          prepend-icon="mdi-city-variant-outline"
          :title="t.t('branch_switcher.all', 'All branches')"
          @click="pick(null)"
        />
        <VListItem
          v-for="b in branches"
          :key="b.id"
          :active="current === b.id"
          active-color="primary"
          rounded="lg"
          prepend-icon="mdi-domain"
          :title="b.name_kh"
          :subtitle="b.code"
          @click="pick(b.id)"
        />
      </VList>
    </VMenu>
  </VBtn>
</template>

<script setup>
import { useBranches } from "@/composables/useBranches";
import { useTranslateStore } from "@/stores/translate";
import { computed, onMounted } from "vue";

const t = useTranslateStore();
const { branches, current, locked, switchable, loaded, load, switchTo } = useBranches();

const currentTitle = computed(() => {
  const b = branches.value.find((x) => x.id === current.value);
  return b ? b.name_kh : t.t("branch_switcher.all", "All branches");
});

const pick = (id) => {
  if (id === current.value) return;
  switchTo(id);
};

onMounted(() => load());
</script>

<style scoped>
.branch-switcher {
  max-inline-size: 220px;
}
</style>
