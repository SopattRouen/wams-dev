<template>
  <div class="auth-wrapper d-flex align-center justify-center pa-4">
    <div class="position-relative my-sm-16">
      <!-- 👉 Auth card -->
      <VCard
        class="auth-card"
        max-width="460"
        :class="$vuetify.display.smAndUp ? 'pa-6' : 'pa-0'"
      >
        <VCardItem class="justify-center">
          <VCardTitle>
            <RouterLink to="/">
              <div class="app-logo">
                <VNodeRenderer :nodes="themeConfig.app.logo" />
                <h1 class="app-logo-title">
                  {{ themeConfig.app.title }}
                </h1>
              </div>
            </RouterLink>
          </VCardTitle>
        </VCardItem>

        <VCardText>
          <h4 class="text-h4 mb-1">{{ t.t('pages.verify.two_step_verification', 'Two Step Verification 💬') }}</h4>
          <p class="mb-1">
            {{ t.t('pages.verify.code_sent_message', 'We sent a verification code to your mobile. Enter the code from the mobile in the field below.') }}
          </p>
          <h6 class="text-h6">******1234</h6>
        </VCardText>

        <VCardText>
          <VForm @submit.prevent="() => {}">
            <VRow>
              <!-- email -->
              <VCol cols="12">
                <h6 class="text-body-1">{{ t.t('pages.verify.code_hint', 'Type your 6 digit security code') }}</h6>
                <VOtpInput
                  v-model="otp"
                  :disabled="isOtpInserted"
                  type="number"
                  class="pa-0"
                  @finish="onFinish"
                />
              </VCol>

              <!-- reset password -->
              <VCol cols="12">
                <VBtn
                  :loading="isOtpInserted"
                  :disabled="isOtpInserted"
                  block
                  type="submit"
                >
                  {{ t.t('pages.verify.verify_button', 'Verify my account') }}
                </VBtn>
              </VCol>

              <!-- back to login -->
              <VCol cols="12">
                <div class="d-flex justify-center align-center flex-wrap">
                  <span class="me-1">{{ t.t('pages.verify.no_code_received', "Didn't get the code?") }}</span>
                  <a href="#">{{ t.t('pages.verify.resend', 'Resend') }}</a>
                </div>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </div>
  </div>
</template>

<script setup>
import { VNodeRenderer } from "@layouts/components/VNodeRenderer";
import { useTranslateStore } from "@/stores/translate";
import { themeConfig } from "@themeConfig";
import { useRouter } from "vue-router";

definePage({
  meta: {
    layout: "blank",
    public: true,
  },
});

const router = useRouter();
const t = useTranslateStore();
const otp = ref("");
const isOtpInserted = ref(false);

const onFinish = () => {
  isOtpInserted.value = true;
  setTimeout(() => {
    isOtpInserted.value = false;
    router.push("/");
  }, 2000);
};
</script>

<style lang="scss">
@use "@core/scss/template/pages/page-auth";

.v-otp-input {
  .v-otp-input__content {
    padding-inline: 0;
  }
}
</style>
