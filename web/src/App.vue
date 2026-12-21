<script setup>
import ScrollToTop from "@core/components/ScrollToTop.vue";
import initCore from "@core/initCore";
import { initConfigStore, useConfigStore } from "@core/stores/config";
import { hexToRgb } from "@core/utils/colorConverter";
import { useTheme } from "vuetify";
import axiosInstance from "./utils/axiosInstance";

import Loading from "./components/customs/Loading.vue";
import { useAuthStore } from "./stores/auth";
import { useSystemConfigStore } from "./stores/config";

import useSnackbar from "@/composables/useSnackbar";
import useAppFontClass from "@/composables/useAppFontClass";
import { useTranslateStore } from "./stores/translate";
const { show, message, color } = useSnackbar();
const ENVIRONMENT = import.meta.env.VITE_ENVIRONMENT ?? "PRODUCTION";

const { global } = useTheme();

// ℹ️ Sync current theme with initial loader theme
initCore();
initConfigStore();

const configStore = useConfigStore();

//:::::::::::::::::::::::::::::::::::::::::::::::: FETCH PERMISSION

const authStore = useAuthStore();
const translate = useTranslateStore();
const config = useSystemConfigStore();
const loading = ref(false);

const fontClass = useAppFontClass();

// onMounted(async () => {
//   loading.value = true;
//   try {
//     const resTranslate = await axiosInstance.get("/setting/get-translate");
//     translate.setTranslates(resTranslate?.data?.data ?? {});
//     const res = await axiosInstance.get("/auth/me");
//     await config.getConfig();
//     authStore.setAuth(res.data);
//   } catch (error) {
//     console.error(error);
//   } finally {
//     loading.value = false;
//   }
// });

onMounted(async () => {
  loading.value = true;
  try {
    // ── Skip auth check if running as iframe with token in URL ──
    const urlParams = new URLSearchParams(window.location.search);
    const urlToken = urlParams.get("token");

    if (urlToken) {
      // Save token to localStorage immediately
      localStorage.setItem("token", urlToken);

      // Clean token from URL
      const clean = new URL(window.location.href);
      clean.searchParams.delete("token");
      history.replaceState(null, "", clean.toString());

      // Skip /auth/me — let the page handle itself
      loading.value = false;
      return;
    }
    // ── End iframe check ────────────────────────────────────────

    const resTranslate = await axiosInstance.get("/setting/get-translate");
    translate.setTranslates(resTranslate?.data?.data ?? {});
    // Before /auth/me: the login page (signed out) needs the current app
    // name too, or a stale cached one is shown forever.
    await config.getPublicConfig();
    const res = await axiosInstance.get("/auth/me");
    await config.getConfig();
    authStore.setAuth(res.data);
  } catch (error) {
    console.error(error);
  } finally {
    loading.value = false;
  }
});

//:::::::::::::::::::::::::::::::::::::::::::::::: FETCH PERMISSION
</script>

<template>
  <VLocaleProvider :rtl="configStore.isAppRTL">
    <!-- ℹ️ This is required to set the background color of active nav link based on currently active global theme's primary -->
    <VApp
      :style="`--v-global-theme-primary: ${hexToRgb(
        global.current.value.colors.primary,
      )}`"
      :class="fontClass"
      v-if="!loading"
    >
      <VSnackbar
        v-model="show"
        :color="color"
        timeout="3000"
        location="bottom right"
      >
        {{ message }}
      </VSnackbar>
      <RouterView />

      <!-- Watermark -->
      <div
        class="watermark-overlay"
        aria-hidden="true"
        v-if="ENVIRONMENT != 'PRODUCTION'"
      >
        <div class="watermark-content">
          <span v-for="n in 1000" :key="n">{{ translate.t('pages.app.watermark_testing', 'TESTING') }}</span>
        </div>
      </div>

      <ScrollToTop />
    </VApp>
    <Loading v-else />
  </VLocaleProvider>
</template>
<style>
.watermark-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  pointer-events: none;
  overflow: hidden;
}

.watermark-content {
  width: 100%;
  height: 100%;
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  align-content: flex-start;
  gap: 60px 40px;
  padding: 40px;
  transform: rotate(-35deg) scale(1.5);
  transform-origin: center center;
}

.watermark-content span {
  font-size: 22px;
  font-weight: 700;
  color: rgba(255, 0, 0, 0.07);
  letter-spacing: 3px;
  text-transform: uppercase;
  white-space: nowrap;
  user-select: none;
}
</style>
