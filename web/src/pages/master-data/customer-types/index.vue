<template>
  <LookupListPage
    group="customer_type"
    perm="customer-types"
    :create-title="t.t('pages.customer_types.add', 'Add Customer Type')"
    :edit-title="t.t('pages.customer_types.edit', 'Edit Customer Type')"
  />
</template>

<script setup>
import LookupListPage from "@/components/customs/lookup/LookupListPage.vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
</script>
