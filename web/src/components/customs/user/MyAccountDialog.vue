<template>
  <VDialog v-model="isOpen" max-width="720" persistent>
    <DialogCloseBtn @click="close" v-if="!anyLoading" />
    <VCard :title="t.t('component.user_profile.my_account', 'My Account')">
      <VCardText>
        <VTabs
          v-model="activeTab"
          color="primary"
          align-tabs="start"
          class="mb-6"
        >
          <VTab value="profile">
            <VIcon icon="mdi-account-outline" class="mr-2" size="20" />
            {{ t.t("pages.account.tab_profile", "Profile") }}
          </VTab>
          <VTab value="password">
            <VIcon icon="mdi-key-outline" class="mr-2" size="20" />
            {{ t.t("pages.account.change_password", "Change Password") }}
          </VTab>
          <VTab value="2fa">
            <VIcon icon="mdi-shield-check-outline" class="mr-2" size="20" />
            {{ t.t("pages.account.tab_2fa", "Two-Factor Authentication") }}
          </VTab>
        </VTabs>

        <VWindow v-model="activeTab">
          <!-- ── Profile ── -->
          <VWindowItem value="profile">
            <!-- Read-only: account information can't be changed here. -->
            <VRow>
              <VCol cols="12" class="text-center mb-2">
                <div class="d-flex flex-column align-center">
                  <VAvatar size="90" variant="tonal">
                    <VImg
                      v-if="profileData.avatar"
                      :src="fileHref(profileData.avatar)"
                      cover
                    />
                    <VIcon v-else icon="mdi-account-outline" size="42" />
                  </VAvatar>
                </div>
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="profileData.name"
                  :label="t.t('pages.account.full_name', 'Full Name')"
                  prepend-inner-icon="mdi-account-outline"
                  variant="outlined"
                  readonly
                />
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="profileData.phone"
                  :label="t.t('pages.account.phone_number', 'Phone Number')"
                  prepend-inner-icon="mdi-phone-outline"
                  variant="outlined"
                  readonly
                />
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="profileData.email"
                  :label="t.t('pages.account.username', 'Username')"
                  prepend-inner-icon="mdi-email-outline"
                  variant="outlined"
                  readonly
                />
              </VCol>

              <VCol cols="12" class="d-flex justify-end gap-3">
                <VBtn
                  color="secondary"
                  variant="tonal"
                  @click="close"
                  :disabled="anyLoading"
                >
                  {{ t.t("common.close", "Close") }}
                </VBtn>
              </VCol>
            </VRow>
          </VWindowItem>

          <!-- ── Change Password ── -->
          <VWindowItem value="password">
            <VForm ref="passwordForm" @submit.prevent="handleChangePassword">
              <VRow class="mt-2">
                <VCol cols="12">
                  <VTextField
                    v-model="passwordData.currentPassword"
                    :label="
                      t.t('pages.account.current_password', 'Current Password')
                    "
                    prepend-inner-icon="mdi-lock-outline"
                    :type="showCurrentPassword ? 'text' : 'password'"
                    :append-inner-icon="
                      showCurrentPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'
                    "
                    @click:append-inner="
                      showCurrentPassword = !showCurrentPassword
                    "
                    :rules="[rules.required]"
                    variant="outlined"
                  />
                </VCol>

                <VCol cols="12">
                  <VTextField
                    v-model="passwordData.newPassword"
                    :label="t.t('pages.account.new_password', 'New Password')"
                    prepend-inner-icon="mdi-lock-outline"
                    :type="showNewPassword ? 'text' : 'password'"
                    :append-inner-icon="
                      showNewPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'
                    "
                    @click:append-inner="showNewPassword = !showNewPassword"
                    :rules="[rules.required, rules.minLength]"
                    variant="outlined"
                  />
                </VCol>

                <VCol cols="12">
                  <VTextField
                    v-model="passwordData.confirmPassword"
                    :label="
                      t.t(
                        'pages.account.confirm_new_password',
                        'Confirm New Password',
                      )
                    "
                    prepend-inner-icon="mdi-lock-outline"
                    :type="showConfirmPassword ? 'text' : 'password'"
                    :append-inner-icon="
                      showConfirmPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'
                    "
                    @click:append-inner="
                      showConfirmPassword = !showConfirmPassword
                    "
                    :rules="[rules.required, rules.passwordMatch]"
                    variant="outlined"
                  />
                </VCol>

                <VCol cols="12" class="d-flex justify-end gap-3">
                  <VBtn
                    color="secondary"
                    variant="tonal"
                    @click="close"
                    :disabled="anyLoading"
                  >
                    {{ t.t("common.cancel", "Cancel") }}
                  </VBtn>
                  <VBtn type="submit" :loading="passwordLoading">
                    {{
                      t.t("pages.account.change_password", "Change Password")
                    }}
                  </VBtn>
                </VCol>
              </VRow>
            </VForm>
          </VWindowItem>

          <!-- ── 2FA ── -->
          <VWindowItem value="2fa">
            <VCard variant="outlined" class="pa-6">
              <div class="d-flex align-center justify-space-between mb-4">
                <div class="d-flex align-center">
                  <VAvatar
                    size="48"
                    :color="twoFactorData.isEnabled ? 'success' : 'warning'"
                    class="mr-4"
                  >
                    <VIcon
                      :icon="
                        twoFactorData.isEnabled
                          ? 'mdi-shield-check-outline'
                          : 'mdi-shield-off-outline'
                      "
                      size="24"
                    />
                  </VAvatar>
                  <div>
                    <h6 class="mb-1">
                      {{
                        t.t(
                          "pages.account.tab_2fa",
                          "Two-Factor Authentication",
                        )
                      }}
                    </h6>
                    <p class="text-medium-emphasis mb-0">
                      {{
                        twoFactorData.isEnabled
                          ? t.t("pages.account.enabled", "Enabled")
                          : t.t("pages.account.disabled", "Disabled")
                      }}
                    </p>
                  </div>
                </div>
                <VBtn
                  :color="twoFactorData.isEnabled ? 'error' : 'success'"
                  :variant="twoFactorData.isEnabled ? 'outlined' : 'flat'"
                  :prepend-icon="
                    twoFactorData.isEnabled
                      ? 'mdi-shield-off-outline'
                      : 'mdi-shield-check-outline'
                  "
                  @click="twoFactorData.isEnabled ? disable2FA() : enable2FA()"
                  :loading="twoFactorLoading"
                >
                  {{
                    twoFactorData.isEnabled
                      ? t.t("pages.account.disable_2fa", "Disable 2FA")
                      : t.t("pages.account.enable_2fa", "Enable 2FA")
                  }}
                </VBtn>
              </div>

              <VDivider class="mb-4" />

              <div class="text-medium-emphasis mb-4">
                {{
                  t.t(
                    "pages.account.2fa_description",
                    "Two-factor authentication adds an extra layer of security to your account. When enabled, you must enter a verification code from your authenticator app in addition to your password.",
                  )
                }}
              </div>

              <div v-if="twoFactorData.isEnabled" class="mb-2">
                <NoticeAlert color="success" class="mb-4">
                  <div class="notice-alert__title">{{
                    t.t("pages.account.2fa_active_title", "2FA is Active")
                  }}</div>
                  {{
                    t.t(
                      "pages.account.2fa_active_desc",
                      "Two-factor authentication is currently enabled for your account.",
                    )
                  }}
                </NoticeAlert>

                <div class="d-flex gap-3">
                  <VBtn
                    prepend-icon="mdi-refresh"
                    variant="outlined"
                    color="secondary"
                    @click="enable2FA"
                  >
                    {{
                      t.t("pages.account.regenerate_codes", "Regenerate Codes")
                    }}
                  </VBtn>
                </div>
              </div>

              <div v-else>
                <NoticeAlert color="warning" class="mb-4">
                  <div class="notice-alert__title">{{
                    t.t("pages.account.2fa_disabled_title", "2FA is Disabled")
                  }}</div>
                  {{
                    t.t(
                      "pages.account.2fa_disabled_desc",
                      "Your account is not protected by two-factor authentication. Enable it now to improve your account security.",
                    )
                  }}
                </NoticeAlert>

                <div class="mb-2">
                  <strong>{{
                    t.t("pages.account.2fa_steps_title", "Steps to enable 2FA:")
                  }}</strong>
                  <ol class="mt-2 ml-4">
                    <li>
                      {{
                        t.t(
                          "pages.account.2fa_step1",
                          "Install an authenticator app (Google Authenticator, Authy, etc.)",
                        )
                      }}
                    </li>
                    <li>
                      {{
                        t.t(
                          "pages.account.2fa_step2",
                          'Click "Enable 2FA" button',
                        )
                      }}
                    </li>
                    <li>
                      {{
                        t.t(
                          "pages.account.2fa_step3",
                          "Scan the QR code with your authenticator app",
                        )
                      }}
                    </li>
                    <li>
                      {{
                        t.t(
                          "pages.account.2fa_step4",
                          "Enter the verification code to complete setup",
                        )
                      }}
                    </li>
                  </ol>
                </div>
              </div>
            </VCard>
          </VWindowItem>
        </VWindow>
      </VCardText>
    </VCard>

    <!-- 2FA QR Setup -->
    <VDialog v-model="dialogEnable" width="500" persistent>
      <DialogCloseBtn @click="dialogEnable = false" />
      <VCard :title="t.t('pages.account.qr_code', 'QR Code')" class="px-3">
        <VCardText>
          <div
            style="
              display: flex;
              justify-content: center;
              align-items: center;
              padding: 16px;
            "
          >
            <QRCodeVue :value="qrCode2fa" :size="200" />
          </div>
        </VCardText>

        <VTextField
          v-model="otpCode"
          :label="t.t('pages.account.otp_code', 'OTP Code')"
          prepend-inner-icon="mdi-lock-outline"
          variant="outlined"
          class="px-6"
        />

        <VBtn
          color="success"
          class="mx-6 my-3"
          @click="verifySetup"
          :loading="twoFactorLoading"
        >
          {{ t.t("pages.account.verify_code", "Verify Code") }}
        </VBtn>
      </VCard>
    </VDialog>
  </VDialog>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import QRCodeVue from "qrcode.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useAuthStore } from "@/stores/auth";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const auth = useAuthStore();

const props = defineProps({ modelValue: { type: Boolean, default: false } });
const emit = defineEmits(["update:modelValue"]);

const isOpen = computed({
  get: () => props.modelValue,
  set: (val) => emit("update:modelValue", val),
});

const activeTab = ref("profile");

// ── Profile ──
// Shown read-only — account information can't be changed from here.
const profileData = reactive({ name: "", phone: "", email: "", avatar: null });

const rules = {
  required: (value) =>
    !!value ||
    t.t("pages.account.validation_required", "This field is required"),
  minLength: (value) =>
    value.length >= 6 ||
    t.t(
      "pages.account.validation_min_length",
      "Password must be at least 6 characters",
    ),
  passwordMatch: (value) =>
    value === passwordData.newPassword ||
    t.t("pages.account.validation_password_match", "Passwords do not match"),
};
// Marks the fields with a * (src/plugins/requiredMark.js).
rules.required.isRequired = true;

// ── Password ──
const passwordForm = ref();
const passwordLoading = ref(false);
const passwordData = reactive({
  currentPassword: "",
  newPassword: "",
  confirmPassword: "",
});
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

// ── 2FA ──
const twoFactorLoading = ref(false);
const twoFactorData = reactive({ isEnabled: false });
const dialogEnable = ref(false);
const qrCode2fa = ref(null);
const otpCode = ref("");

const anyLoading = computed(
  () => passwordLoading.value || twoFactorLoading.value,
);

const resetForm = () => {
  activeTab.value = "profile";

  profileData.name = auth.user?.name || "";
  profileData.phone = auth.user?.phone_number || "";
  profileData.email = auth.user?.email || "";
  // Shows the profile photo (user_information.profile_url — a member's
  // portrait) first, like the header; the account avatar otherwise.
  profileData.avatar = auth.user?.information?.profile_url || auth.user?.avatar || null;

  passwordData.currentPassword = "";
  passwordData.newPassword = "";
  passwordData.confirmPassword = "";
  passwordForm.value?.resetValidation();

  twoFactorData.isEnabled = !!auth.user?.enable_2fa;
};

watch(
  () => props.modelValue,
  (open) => {
    if (open) resetForm();
  },
);

const close = () => {
  isOpen.value = false;
};

const refreshAuth = async () => {
  const resMe = await axiosInstance.get("/auth/me");
  auth.setAuth(resMe.data);
};

// ── Password actions ──
const handleChangePassword = async () => {
  const { valid } = await passwordForm.value.validate();
  if (!valid) return;

  passwordLoading.value = true;
  try {
    await axiosInstance.put("/auth/change-password", {
      current_password: passwordData.currentPassword,
      new_password: passwordData.newPassword,
      new_password_confirmation: passwordData.confirmPassword,
    });
    passwordData.currentPassword = "";
    passwordData.newPassword = "";
    passwordData.confirmPassword = "";
    passwordForm.value?.resetValidation();

    trigger(
      t.t("pages.account.saved_successfully", "Saved successfully"),
      "success",
    );
  } catch (error) {
    const fallback = t.t(
      "pages.account.update_failed",
      "Failed to update profile",
    );
    trigger(error.response?.data?.error || fallback, "error");
  } finally {
    passwordLoading.value = false;
  }
};

// ── 2FA actions ──
const disable2FA = async () => {
  twoFactorLoading.value = true;
  try {
    await axiosInstance.delete("/auth/2fa/disable-2fa");
    twoFactorData.isEnabled = false;
    await refreshAuth();
    trigger(
      t.t("pages.account.saved_successfully", "Saved successfully"),
      "success",
    );
  } catch (error) {
    trigger(
      error.response?.data?.error ||
        t.t("pages.account.update_failed", "Failed to update profile"),
      "error",
    );
  } finally {
    twoFactorLoading.value = false;
  }
};

const enable2FA = async () => {
  twoFactorLoading.value = true;
  try {
    const res = await axiosInstance.post("/auth/2fa/setup");
    qrCode2fa.value = res.data.otpauth_url;
    otpCode.value = "";
    dialogEnable.value = true;
  } catch (error) {
    trigger(
      error.response?.data?.error ||
        t.t("pages.account.update_failed", "Failed to update profile"),
      "error",
    );
  } finally {
    twoFactorLoading.value = false;
  }
};

const verifySetup = async () => {
  if (!otpCode.value) return;

  twoFactorLoading.value = true;
  try {
    await axiosInstance.post("/auth/2fa/verify-setup", { otp: otpCode.value });
    qrCode2fa.value = null;
    dialogEnable.value = false;
    // Don't refetch /auth/me here: verify-setup deletes all session rows for
    // this user server-side (forces re-login everywhere), including the one
    // backing the current request — an immediate /auth/me would 401.
    twoFactorData.isEnabled = true;
    auth.user.enable_2fa = true;
    trigger(
      t.t("pages.account.saved_successfully", "Saved successfully"),
      "success",
    );
  } catch (error) {
    trigger(
      error.response?.data?.error ||
        t.t("pages.account.update_failed", "Failed to update profile"),
      "error",
    );
  } finally {
    twoFactorLoading.value = false;
  }
};
</script>
