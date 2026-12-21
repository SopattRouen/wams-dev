<script setup>
import navItems from "@/navigation/vertical";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();
import { themeConfig } from "@themeConfig";

// Components
import NavbarThemeSwitcher from "@/layouts/components/NavbarThemeSwitcher.vue";
import UserProfile from "@/layouts/components/UserProfile.vue";

// @layouts plugin
import { VerticalNavLayout } from "@layouts";
import SwitchLanguage from "./SwitchLanguage.vue";
import BranchSwitcher from "./BranchSwitcher.vue";
import CurrentDateTime from "./CurrentDateTime.vue";
</script>

<template>
  <VerticalNavLayout :nav-items="navItems">
    <!-- 👉 navbar -->
    <template #navbar="{ toggleVerticalOverlayNavActive }">
      <div class="d-flex h-100 align-center justify-between">
        <div class="flex items-center gap-1">
          <IconBtn v-tooltip="t.t('common.menu', 'Menu')"
            id="vertical-nav-toggle-btn"
            class="d-lg-none"
            @click="toggleVerticalOverlayNavActive(true)"
          >
            <VIcon size="26" icon="mdi-menu" />
          </IconBtn>
          <CurrentDateTime />
        </div>

        <div class="flex justify-center items-center gap-2">
          <BranchSwitcher class="me-2 d-none d-sm-flex" />
          <NavbarThemeSwitcher class="me-2" />
          <SwitchLanguage class="me-2" />
          <UserProfile />
        </div>
      </div>
    </template>

    <!-- 👉 Pages -->
    <slot />
  </VerticalNavLayout>
</template>
