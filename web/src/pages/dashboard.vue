<template>
  <div>
    <BillingDashboard v-if="hasPermission('view-billing-dashboard')" />
    <VCard v-else class="pa-6 text-center text-medium-emphasis">
      {{ t.t('pages.dashboard.no_access', 'You do not have access to the dashboard.') }}
    </VCard>
  </div>
</template>

<script setup>
import BillingDashboard from "@/components/customs/dashboard/BillingDashboard.vue";
import { useTranslateStore } from "@/stores/translate";
import { hasPermission } from "@/utils/hasPermission";

const t = useTranslateStore();
</script>
