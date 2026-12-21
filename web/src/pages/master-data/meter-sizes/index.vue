<template>
  <LookupListPage
    group="meter_size"
    perm="meter-sizes"
    :create-title="t.t('pages.meter_sizes.add', 'Add Meter Size')"
    :edit-title="t.t('pages.meter_sizes.edit', 'Edit Meter Size')"
  />
</template>

<script setup>
import LookupListPage from "@/components/customs/lookup/LookupListPage.vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
</script>
