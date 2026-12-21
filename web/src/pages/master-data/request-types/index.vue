<template>
  <LookupListPage
    group="request_type"
    perm="request-types"
    icon="mdi-wrench-outline"
    :create-title="t.t('pages.request_types.add', 'Add Request Type')"
    :edit-title="t.t('pages.request_types.edit', 'Edit Request Type')"
  />
</template>

<script setup>
import LookupListPage from "@/components/customs/lookup/LookupListPage.vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
</script>
