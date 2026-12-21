<template>
  <VCard>
    <ConfirmDialog ref="dialogRef" />
    <VCardText>
      <VTabs
        v-model="activeTab"
        color="primary"
        align-tabs="start"
        class="mb-6"
      >
        <VTab value="profile">
          <VIcon icon="mdi-account-outline" class="mr-2" size="20" />
          {{ t.t('pages.account.tab_profile', 'Profile') }}
        </VTab>
        <VTab value="password">
          <VIcon icon="mdi-key-outline" class="mr-2" size="20" />
          {{ t.t('pages.account.change_password', 'Change Password') }}
        </VTab>
        <VTab value="2fa">
          <VIcon icon="mdi-shield-check-outline" class="mr-2" size="20" />
          {{
            t.t('pages.account.tab_2fa', 'Two-Factor Authentication')
          }}
        </VTab>
      </VTabs>
      <VWindow v-model="activeTab">
        <VWindowItem value="profile">
          <VCard flat>
            <VCardTitle class="pb-4">
              {{ t.t('pages.account.profile_information', 'Profile Information') }}
            </VCardTitle>
            <VCardText>
              <VForm ref="profileForm" @submit.prevent="updateProfile">
                <VRow>
                  <VCol cols="12" class="text-center mb-6">
                    <div class="d-flex flex-column align-center">
                      <div
                        style="
                          width: 120px;
                          height: 120px;
                          border-radius: 50%;
                          overflow: hidden;
                          display: flex;
                          align-items: center;
                          justify-content: center;
                          background-color: #f5f5f5;
                        "
                      >
                        <img
                          v-if="profileData.avatar"
                          :src="
                            profileData.avatar.startsWith('data:')
                              ? profileData.avatar
                              : fileHref(profileData.avatar)
                          "
                          style="width: 100%; height: 100%; object-fit: cover"
                        />
                        <VIcon v-else icon="mdi-account-outline" size="60" />
                      </div>

                      <div class="d-flex gap-3 mt-4">
                        <VBtn
                          prepend-icon="mdi-upload"
                          size="small"
                          variant="outlined"
                          color="primary"
                          @click="uploadAvatar"
                        >
                          {{
                            t.t('pages.account.upload_avatar', 'Upload Avatar')
                          }}
                        </VBtn>
                        <VBtn
                          v-if="profileData.avatar"
                          prepend-icon="mdi-trash-can-outline"
                          size="small"
                          variant="outlined"
                          color="error"
                          @click="removeAvatar"
                        >
                          {{ t.t('pages.account.remove_avatar', 'Remove') }}
                        </VBtn>
                      </div>
                    </div>
                  </VCol>

                  <VCol cols="12" md="6">
                    <VTextField
                      v-model="profileData.name"
                      :label="t.t('pages.account.full_name', 'Full Name')"
                      prepend-inner-icon="mdi-account-outline"
                      :rules="[rules.required]"
                      variant="outlined"
                    />
                  </VCol>

                  <VCol cols="12" md="6">
                    <VTextField
                      v-model="profileData.phone"
                      :label="t.t('pages.account.phone_number', 'Phone Number')"
                      prepend-inner-icon="mdi-phone-outline"
                      :rules="[rules.required, rules.phone]"
                      variant="outlined"
                    />
                  </VCol>

                  <VCol cols="12">
                    <VTextField
                      v-model="profileData.email"
                      :label="t.t('pages.account.username', 'Username')"
                      prepend-inner-icon="mdi-email-outline"
                      :rules="[rules.required]"
                      variant="outlined"
                      type="email"
                      readonly
                    />
                  </VCol>

                  <VCol cols="12" class="pt-6">
                    <div class="d-flex justify-end gap-3">
                      <VBtn
                        variant="outlined"
                        color="secondary"
                        @click="resetProfile"
                      >
                        {{ t.t('common.reset', 'Reset') }}
                      </VBtn>
                      <!-- <VBtn
                        color="error"
                        :loading="profileLoading"
                        @click="handleDeleteAccount"
                      >
                        {{ t.t('pages.account.delete_account', 'Delete Account') }}
                      </VBtn> -->
                      <VBtn
                        type="submit"
                        color="primary"
                        :loading="profileLoading"
                      >
                        {{
                          t.t('pages.account.update_profile', 'Update Profile')
                        }}
                      </VBtn>
                    </div>
                  </VCol>
                </VRow>
              </VForm>
            </VCardText>
          </VCard>
        </VWindowItem>

        <VWindowItem value="password">
          <VCard flat>
            <VCardTitle class="pb-4">
              {{ t.t('pages.account.change_password', 'Change Password') }}
            </VCardTitle>
            <VCardText>
              <VForm ref="passwordForm" @submit.prevent="changePassword">
                <VRow>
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

                  <VCol cols="12" md="6">
                    <VTextField
                      v-model="passwordData.newPassword"
                      :label="
                        t.t('pages.account.new_password', 'New Password')
                      "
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

                  <VCol cols="12" md="6">
                    <VTextField
                      v-model="passwordData.confirmPassword"
                      :label="
                        t.t('pages.account.confirm_new_password', 'Confirm New Password')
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

                  <VCol cols="12" class="pt-6">
                    <div class="d-flex justify-end gap-3">
                      <VBtn
                        variant="outlined"
                        color="secondary"
                        @click="resetPassword"
                      >
                        {{ t.t('common.reset', 'Reset') }}
                      </VBtn>
                      <VBtn
                        type="submit"
                        color="primary"
                        :loading="passwordLoading"
                      >
                        {{
                          t.t('pages.account.change_password', 'Change Password')
                        }}
                      </VBtn>
                    </div>
                  </VCol>
                </VRow>
              </VForm>
            </VCardText>
          </VCard>
        </VWindowItem>

        <VWindowItem value="2fa">
          <VCard flat>
            <VCardTitle class="pb-4">
              {{
                t.t('pages.account.tab_2fa', 'Two-Factor Authentication')
              }}
            </VCardTitle>
            <VCardText>
              <VRow>
                <VCol cols="12">
                  <VCard variant="outlined" class="pa-6">
                    <div class="d-flex align-center justify-between mb-4">
                      <div class="d-flex align-center">
                        <VAvatar
                          size="48"
                          :color="
                            twoFactorData.isEnabled ? 'success' : 'warning'
                          "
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
                              t.t('pages.account.tab_2fa', 'Two-Factor Authentication')
                            }}
                          </h6>
                          <p class="text-medium-emphasis mb-0">
                            {{
                              twoFactorData.isEnabled
                                ? t.t('pages.account.enabled', 'Enabled')
                                : t.t('pages.account.disabled', 'Disabled')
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
                        @click="
                          twoFactorData.isEnabled ? disable2FA() : enable2FA()
                        "
                        :loading="twoFactorLoading"
                      >
                        {{
                          twoFactorData.isEnabled
                            ? t.t('pages.account.disable_2fa', 'Disable 2FA')
                            : t.t('pages.account.enable_2fa', 'Enable 2FA')
                        }}
                      </VBtn>
                    </div>

                    <VDivider class="mb-4" />

                    <div class="text-medium-emphasis mb-4">
                      {{
                        t.t(
                          'pages.account.2fa_description',
                          'Two-factor authentication adds an extra layer of security to your account. When enabled, you must enter a verification code from your authenticator app in addition to your password.',
                        )
                      }}
                    </div>

                    <div v-if="twoFactorData.isEnabled" class="mb-4">
                      <NoticeAlert color="success" class="mb-4">
                        <div class="notice-alert__title">
                          {{
                            t.t('pages.account.2fa_active_title', '2FA is Active')
                          }}
                        </div>
                        {{
                          t.t(
                            'pages.account.2fa_active_desc',
                            'Two-factor authentication is currently enabled for your account.',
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
                            t.t('pages.account.regenerate_codes', 'Regenerate Codes')
                          }}
                        </VBtn>
                      </div>
                    </div>

                    <div v-else>
                      <NoticeAlert color="warning" class="mb-4">
                        <div class="notice-alert__title">
                          {{
                            t.t('pages.account.2fa_disabled_title', '2FA is Disabled')
                          }}
                        </div>
                        {{
                          t.t(
                            'pages.account.2fa_disabled_desc',
                            'Your account is not protected by two-factor authentication. Enable it now to improve your account security.',
                          )
                        }}
                      </NoticeAlert>

                      <div class="mb-4">
                        <strong>
                          {{
                            t.t('pages.account.2fa_steps_title', 'Steps to enable 2FA:')
                          }}
                        </strong>
                        <ol class="mt-2 ml-4">
                          <li>
                            {{
                              t.t(
                                'pages.account.2fa_step1',
                                'Install an authenticator app (Google Authenticator, Authy, etc.)',
                              )
                            }}
                          </li>
                          <li>
                            {{
                              t.t(
                                'pages.account.2fa_step2',
                                'Click "Enable 2FA" button',
                              )
                            }}
                          </li>
                          <li>
                            {{
                              t.t(
                                'pages.account.2fa_step3',
                                'Scan the QR code with your authenticator app',
                              )
                            }}
                          </li>
                          <li>
                            {{
                              t.t(
                                'pages.account.2fa_step4',
                                'Enter the verification code to complete setup',
                              )
                            }}
                          </li>
                        </ol>
                      </div>
                    </div>
                  </VCard>
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VWindowItem>
      </VWindow>
    </VCardText>
  </VCard>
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
      />

      <VBtn color="success" class="my-3" @click="verifySetup">
        {{ t.t('pages.account.verify_code', 'Verify Code') }}
      </VBtn>
    </VCard>
  </VDialog>
</template>
<script setup>
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useAuthStore } from "@/stores/auth";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import QRCodeVue from "qrcode.vue";
import { reactive, ref } from "vue";
import { VAvatar } from "vuetify/components";

const t = useTranslateStore();

// Tab management
const dialogRef = ref();
const activeTab = ref("profile");

// Loading states
const profileLoading = ref(false);
const passwordLoading = ref(false);
const twoFactorLoading = ref(false);

// Form refs
const profileForm = ref(null);
const passwordForm = ref(null);
const dialogEnable = ref(false);
const qrCode2fa = ref(null);
const otpCode = ref("");

// Profile data
const auth = useAuthStore();

const profileData = reactive({
  name: auth?.user?.name,
  phone: auth?.user?.phone_number,
  email: auth?.user?.email,
  // The profile photo (user_information.profile_url) is what's shown and
  // what an upload replaces — users.avatar only as the fallback.
  avatar: auth?.user?.information?.profile_url || auth?.user?.avatar,
});

// Password data
const passwordData = reactive({
  currentPassword: "",
  newPassword: "",
  confirmPassword: "",
});

// 2FA data
const twoFactorData = reactive({
  isEnabled: auth.user.enable_2fa,
});

// Password visibility toggles
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

// Validation rules
const rules = {
  required: (value) =>
    !!value || t.t("pages.account.validation_required", "This field is required"),
  email: (value) => {
    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return (
      pattern.test(value) ||
      t.t("pages.account.validation_email", "Please enter a valid email address")
    );
  },
  phone: (value) => {
    const pattern = /^[+]?[\d\s\-\(\)]+$/;
    return (
      pattern.test(value) ||
      t.t("pages.account.validation_phone", "Please enter a valid phone number")
    );
  },
  minLength: (value) =>
    value.length >= 6 ||
    t.t("pages.account.validation_min_length", "Password must be at least 6 characters"),
  passwordMatch: (value) =>
    value === passwordData.newPassword ||
    t.t("pages.account.validation_password_match", "Passwords do not match"),
};
// Marks the fields with a * (src/plugins/requiredMark.js).
rules.required.isRequired = true;

// Profile methods
const pending = ref(false);
const avatarFile = ref(null);
const { trigger } = useSnackbar();
const handleDeleteAccount = async () => {
  const confirm = await dialogRef.value.show({
    title: t.t("pages.account.delete_account_confirm_title", "Delete Your Account"),
    message: t.t(
      "pages.account.delete_account_confirm_message",
      "Are you sure you want to delete your account?",
    ),
    type: "danger",
  });
  if (!confirm) {
    return;
  } else {
    try {
      pending.value = true;
      await axiosInstance.delete(`/auth/delete/account`);
      trigger();
      getData();
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};
const updateProfile = async () => {
  const { valid } = await profileForm.value.validate();
  if (!valid) return;

  profileLoading.value = true;

  try {
    const formData = new FormData();
    formData.append("name", profileData.name);
    formData.append("phone_number", profileData.phone);

    // Append avatar only if a new file was selected
    if (avatarFile.value) {
      formData.append("avatar", avatarFile.value);
    }

    await axiosInstance.post(`/auth/update-profile`, formData, {
      headers: {
        "Content-Type": "multipart/form-data",
      },
    });
    avatarFile.value = null;
    // Reload the signed-in user so the header shows the new photo.
    const resMe = await axiosInstance.get("/auth/me");
    auth.setAuth(resMe.data);
    profileData.avatar = auth.user?.information?.profile_url || auth.user?.avatar;
    trigger(t.t("pages.account.saved_successfully", "Saved successfully"), "success");
  } catch (error) {
    console.error("Error updating profile:", error);
  } finally {
    profileLoading.value = false;
  }
};

const resetProfile = () => {
  profileData.name = auth?.user?.name;
  profileData.phone = auth?.user?.phone_number;
  profileData.email = auth?.user?.email;
  profileForm.value?.resetValidation();
};

const uploadAvatar = () => {
  const input = document.createElement("input");
  input.type = "file";
  input.accept = "image/*";
  input.onchange = (event) => {
    const file = event.target.files[0];
    if (file) {
      avatarFile.value = file; // store file for upload

      const reader = new FileReader();
      reader.onload = (e) => {
        profileData.avatar = e.target.result; // base64 for preview
      };
      reader.readAsDataURL(file);
    }
  };
  input.click();
};

const removeAvatar = () => {
  profileData.avatar = null;
};

// Password methods
const changePassword = async () => {
  const { valid } = await passwordForm.value.validate();
  if (!valid) return;

  passwordLoading.value = true;
  try {
    await axiosInstance.put(`/auth/change-password`, {
      current_password: passwordData?.currentPassword,
      new_password: passwordData?.newPassword,
      new_password_confirmation: passwordData?.confirmPassword,
    });
    resetPassword();
    trigger(t.t("pages.account.saved_successfully", "Saved successfully"), "success");
  } catch (error) {
    console.error("Error changing password:", error);
  } finally {
    passwordLoading.value = false;
  }
};

const resetPassword = () => {
  passwordData.currentPassword = "";
  passwordData.newPassword = "";
  passwordData.confirmPassword = "";
  passwordForm.value?.resetValidation();
};

// 2FA methods
const disable2FA = async () => {
  twoFactorLoading.value = true;
  try {
    // Simulate API call
    await axiosInstance.delete(`/auth/2fa/disable-2fa`);
    twoFactorData.isEnabled = !twoFactorData.isEnabled;
    trigger(t.t("pages.account.saved_successfully", "Saved successfully"), "success");
  } catch (error) {
    console.error("Error toggling 2FA:", error);
  } finally {
    twoFactorLoading.value = false;
  }
};

const enable2FA = async () => {
  twoFactorLoading.value = true;
  try {
    const res = await axiosInstance.post(`/auth/2fa/setup`);
    qrCode2fa.value = res.data.otpauth_url;
    dialogEnable.value = true;
  } catch (error) {
    console.error("Error toggling 2FA:", error);
  } finally {
    twoFactorLoading.value = false;
  }
};

const verifySetup = async () => {
  if (!otpCode.value) {
    return;
  }
  twoFactorLoading.value = true;
  try {
    await axiosInstance.post(`/auth/2fa/verify-setup`, {
      otp: otpCode.value,
    });
    qrCode2fa.value = null;
    dialogEnable.value = false;
    twoFactorData.isEnabled = true;
    trigger(t.t("pages.account.saved_successfully", "Saved successfully"), "success");
  } catch (error) {
    console.error("Error toggling 2FA:", error);
  } finally {
    twoFactorLoading.value = false;
  }
};
</script>
