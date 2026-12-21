<script setup>
import { useGenerateImageVariant } from '@core/composable/useGenerateImageVariant'
import misc404 from '@images/pages/404.png'
import miscMaskDark from '@images/pages/misc-mask-dark.png'
import miscMaskLight from '@images/pages/misc-mask-light.png'
import { useTranslateStore } from '@/stores/translate'
import { useRouter } from 'vue-router'

const router = useRouter()
const t = useTranslateStore()

const authThemeMask = useGenerateImageVariant(miscMaskLight, miscMaskDark)

definePage({
  alias: '/pages/misc/not-found/:error(.*)',
  meta: {
    layout: 'blank',
    public: true,
  },
})
</script>

<template>
  <div class="misc-wrapper">
    <ErrorHeader
      status-code="404"
      :title="t.t('pages.error.not_found_title', 'Page Not Found ⚠️')"
      :description="t.t('pages.error.not_found_description', 'We couldn\'t find the page you are looking for.')"
    />

    <VBtn
      @click="router.push('/')"
      class="mb-11"
    >
      {{ t.t('pages.error.back_to_home', 'Back to Home') }}
    </VBtn>

    <!-- 👉 Image -->
    <div class="misc-avatar w-100 text-center">
      <VImg
        :src="misc404"
        :alt="t.t('pages.error.not_found_title', 'Page Not Found ⚠️')"
        :max-height="$vuetify.display.smAndDown ? 350 : 500"
        class="mx-auto"
      />
    </div>

    <img
      class="misc-footer-img d-none d-md-block"
      :src="authThemeMask"
      alt="misc-footer-img"
      height="320"
    >
  </div>
</template>

<style lang="scss">
@use "@core/scss/template/pages/misc.scss";
</style>
