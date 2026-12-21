<template>
  <LookupListPage
    group="reading_type"
    perm="reading-types"
    icon="mdi-clipboard-text-outline"
    :create-title="t.t('pages.reading_types.add', 'Add Reading Type')"
    :edit-title="t.t('pages.reading_types.edit', 'Edit Reading Type')"
  />
</template>

<script setup>
import LookupListPage from "@/components/customs/lookup/LookupListPage.vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
</script>
