<template>
  <div class="auth-page-wrapper d-flex align-center justify-center">
    <!-- Background Decor Shapes -->
    <div class="auth-bg-shape auth-bg-shape-top d-none d-sm-block" />
    <div class="auth-bg-shape auth-bg-shape-bottom d-none d-sm-block" />

    <!-- Language Switch (top-right) -->
    <div class="language-switch-corner">
      <SwitchLanguage />
    </div>

    <div class="position-relative w-100 auth-card-container px-4">
      <VCard
        elevation="12"
        class="auth-card border rounded-sm overflow-hidden pa-4 pa-sm-6"
      >
        <!-- ── Brand / Logo Header ── -->
        <div class="text-center pt-1 pb-3">
          <RouterLink
            to="/"
            class="d-inline-flex align-center justify-center mb-3 text-decoration-none"
          >
            <img src="/logo.svg" alt="WAMS" class="brand-logo-img" />
          </RouterLink>

          <!-- Dynamic Header Text Based on State -->
          <template v-if="currentView === 'login' && !showVerification">
            <h4 class="text-h5 font-weight-bold text-high-emphasis mb-1">
              {{ t.t("pages.login.welcome_to", "Welcome to") }}
              {{ themeConfig.app.title }}
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              {{
                t.t(
                  "pages.login.please_signin",
                  "Please sign in to access your portal",
                )
              }}
            </p>
          </template>

          <template v-else-if="currentView === 'register' && !showVerification">
            <h4 class="text-h5 font-weight-bold text-high-emphasis mb-1">
              {{ t.t("pages.login.register_heading", "Create New Account") }}
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              {{
                t.t(
                  "pages.login.register_subtitle",
                  "Join the member portal in a few simple steps",
                )
              }}
            </p>
          </template>

          <template
            v-else-if="currentView === 'forgot-password' && !showVerification"
          >
            <h4 class="text-h5 font-weight-bold text-high-emphasis mb-1">
              {{ t.t("pages.forgot_password.heading", "Reset Password") }}
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              {{
                t.t(
                  "pages.forgot_password.subtitle",
                  "Enter your email to receive a recovery code",
                )
              }}
            </p>
          </template>

          <template v-else-if="showVerification || currentView === 'verify'">
            <h4 class="text-h5 font-weight-bold text-high-emphasis mb-1">
              {{
                t.t(
                  "pages.verify.two_step_verification",
                  "Two-Step Verification",
                )
              }}
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              {{
                t.t(
                  "pages.verify.code_sent_message",
                  "Enter the 6-digit code sent to your registered contact",
                )
              }}
            </p>
          </template>
        </div>

        <!-- ══════════════════════ VIEW 1: LOGIN ══════════════════════ -->
        <VCardText
          v-if="currentView === 'login' && !showVerification"
          class="pa-0"
        >
          <VForm @submit.prevent="handleLogin">
            <VRow dense class="gy-3">
              <VCol cols="12">
                <VTextField
                  v-model="form.login"
                  autofocus
                  :label="
                    t.t('pages.login.username_label', 'Username or Email')
                  "
                  prepend-inner-icon="mdi-account-outline"
                  variant="outlined"
                  hide-details="auto"
                />
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="form.password"
                  :label="t.t('pages.login.password_label', 'Password')"
                  placeholder="············"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  autocomplete="current-password"
                  prepend-inner-icon="mdi-lock-outline"
                  variant="outlined"
                  :append-inner-icon="
                    isPasswordVisible ? 'mdi-eye-off-outline' : 'mdi-eye-outline'
                  "
                  hide-details="auto"
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                />

                <div class="d-flex justify-end mt-1">
                  <VBtn
                    variant="text"
                    size="small"
                    color="primary"
                    class="px-1 text-caption font-weight-medium"
                    @click="switchToForgotPassword"
                  >
                    {{
                      t.t(
                        "pages.login.forgot_password_link",
                        "Forgot password?",
                      )
                    }}
                  </VBtn>
                </div>
              </VCol>

              <VCol cols="12" class="mt-1">
                <VBtn
                  block
                  type="submit"
                  color="primary"
                  variant="elevated"
                  :loading="isLoading"
                  :disabled="!isLoginFormValid"
                >
                  {{ t.t("pages.login.login_button", "Sign In") }}
                </VBtn>
              </VCol>

              <VCol cols="12" class="text-center mt-2">
                <span class="text-body-2 text-medium-emphasis">
                  {{ t.t("pages.login.new_here", "Don’t have an account?") }}
                </span>
                <span
                  class="text-body-2 text-primary font-weight-bold cursor-pointer ms-1"
                  role="button"
                  tabindex="0"
                  @click="switchToRegister"
                  @keydown.enter="switchToRegister"
                >
                  {{
                    t.t("pages.login.create_account_link", "Create an account")
                  }}
                </span>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>

        <!-- ══════════════════════ VIEW 2: REGISTER ══════════════════════ -->
        <VCardText
          v-else-if="currentView === 'register' && !showVerification"
          class="pa-0"
        >
          <VForm @submit.prevent="handleRegister">
            <VRow dense class="gy-2">
              <VCol cols="12">
                <VTextField
                  v-model="registerForm.name"
                  :rules="[requiredValidator]"
                  autofocus
                  :label="t.t('common.name', 'Full Name')"
                  prepend-inner-icon="mdi-account-outline"
                  variant="outlined"
                  hide-details="auto"
                />
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="registerForm.email"
                  :label="t.t('pages.login.email_label', 'Email Address')"
                  type="email"
                  prepend-inner-icon="mdi-email-outline"
                  variant="outlined"
                  :loading="emailCheck.status === 'checking'"
                  :error="emailCheck.status === 'taken'"
                  :error-messages="
                    emailCheck.status === 'taken' ? emailCheck.message : ''
                  "
                  :success="emailCheck.status === 'available'"
                  :success-messages="
                    emailCheck.status === 'available' ? emailCheck.message : ''
                  "
                  hide-details="auto"
                />
              </VCol>

              <VCol cols="12">
                <VBtn
                  block
                  variant="tonal"
                  color="primary"
                  prepend-icon="mdi-email-fast-outline"
                  :disabled="!canSendRegisterOtp"
                  :loading="isSendingRegisterOtp"
                  @click="handleSendRegisterOtp"
                >
                  {{
                    registerOtpCooldown.seconds.value > 0
                      ? `${t.t("pages.login.resend_otp_button", "Resend OTP")} (${registerOtpCooldown.seconds.value}s)`
                      : registerOtpSent
                        ? t.t("pages.login.resend_otp_button", "Resend OTP")
                        : t.t("pages.login.get_otp_button", "Get OTP")
                  }}
                </VBtn>
              </VCol>

              <template v-if="registerOtpSent">
                <VCol cols="12">
                  <div class="pa-2 bg-surface-subtle border rounded-lg">
                    <span
                      class="text-caption font-weight-bold text-medium-emphasis d-block mb-1 text-center"
                    >
                      {{
                        t.t(
                          "pages.login.otp_code_label",
                          "Enter 6-Digit Email Verification Code",
                        )
                      }}
                    </span>
                    <VOtpInput
                      v-model="registerForm.otp"
                      type="number"
                      length="6"
                      class="pa-0 justify-center"
                    />
                  </div>
                </VCol>

                <VCol cols="12">
                  <VTextField
                    v-model="registerForm.password"
                    :label="t.t('pages.login.password_label', 'Password')"
                    placeholder="············"
                    :rules="[requiredValidator]"
                    :type="isPasswordVisible ? 'text' : 'password'"
                    autocomplete="new-password"
                    prepend-inner-icon="mdi-lock-outline"
                    variant="outlined"
                    :append-inner-icon="
                      isPasswordVisible ? 'mdi-eye-off-outline' : 'mdi-eye-outline'
                    "
                    hide-details="auto"
                    @click:append-inner="isPasswordVisible = !isPasswordVisible"
                  />

                  <div v-if="registerForm.password" class="mt-1">
                    <VProgressLinear
                      :model-value="registerPasswordStrength.percent"
                      :color="registerPasswordStrength.color"
                      height="4"
                      rounded
                    />

                    <!-- Password strength summary -->
                    <div class="d-flex align-center ga-1 mt-1">
                      <VIcon
                        :icon="registerPasswordStrength.icon"
                        :color="registerPasswordStrength.color"
                        size="16"
                      />
                      <span
                        class="text-caption font-weight-medium"
                        :style="{ color: registerPasswordStrength.hex }"
                      >
                        {{ t.t('pages.login.password_strength', 'Password strength') }}:
                        {{ registerPasswordStrength.label }}
                      </span>
                    </div>

                    <!-- Password recommendation checklist -->
                    <div
                      v-for="rule in registerPasswordRules"
                      :key="rule.key"
                      class="d-flex align-center ga-1 mt-1"
                    >
                      <VIcon
                        :icon="rule.passed ? 'mdi-check' : 'mdi-close'"
                        :color="rule.passed ? 'success' : 'error'"
                        size="16"
                      />
                      <span
                        class="text-caption"
                        :class="rule.passed ? 'text-success' : 'text-medium-emphasis'"
                      >
                        {{ rule.label }}
                      </span>
                    </div>
                  </div>
                </VCol>

                <VCol cols="12" class="mt-1">
                  <VBtn
                    block
                    type="submit"
                    color="primary"
                    variant="elevated"
                    :loading="isRegisterLoading"
                    :disabled="!isRegisterFormValid"
                  >
                    {{ t.t("pages.login.signup_button", "Create Account") }}
                  </VBtn>
                </VCol>
              </template>

              <VCol cols="12" class="text-center mt-2">
                <span class="text-body-2 text-medium-emphasis">
                  {{
                    t.t(
                      "pages.login.already_have_account",
                      "Already registered?",
                    )
                  }}
                </span>
                <span
                  class="text-body-2 text-primary font-weight-bold cursor-pointer ms-1"
                  role="button"
                  tabindex="0"
                  @click="switchToLogin"
                  @keydown.enter="switchToLogin"
                >
                  {{ t.t("pages.login.signin_instead", "Sign in") }}
                </span>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>

        <!-- ══════════════════════ VIEW 3: FORGOT PASSWORD ══════════════════════ -->
        <VCardText
          v-else-if="currentView === 'forgot-password' && !showVerification"
          class="pa-0"
        >
          <VForm @submit.prevent="handleResetPassword">
            <VRow dense class="gy-3">
              <VCol cols="12">
                <VTextField
                  v-model="forgotForm.email"
                  :label="t.t('pages.login.email_label', 'Registered Email')"
                  placeholder="name@example.com"
                  type="email"
                  autofocus
                  prepend-inner-icon="mdi-email-outline"
                  variant="outlined"
                  hide-details="auto"
                />
              </VCol>

              <VCol cols="12">
                <VBtn
                  block
                  variant="tonal"
                  color="primary"
                  prepend-icon="mdi-email-fast-outline"
                  :disabled="!canSendForgotOtp"
                  :loading="isSendingForgotOtp"
                  @click="handleSendForgotOtp"
                >
                  {{
                    forgotOtpCooldown.seconds.value > 0
                      ? `${t.t("pages.login.resend_otp_button", "Resend OTP")} (${forgotOtpCooldown.seconds.value}s)`
                      : forgotOtpSent
                        ? t.t("pages.login.resend_otp_button", "Resend OTP")
                        : t.t("pages.login.get_otp_button", "Get OTP")
                  }}
                </VBtn>
              </VCol>

              <template v-if="forgotOtpSent">
                <VCol cols="12">
                  <div class="pa-3 bg-surface-subtle border rounded-lg">
                    <span
                      class="text-caption font-weight-bold text-medium-emphasis d-block mb-2 text-center"
                    >
                      {{
                        t.t(
                          "pages.login.otp_code_label",
                          "Enter 6-Digit Verification Code",
                        )
                      }}
                    </span>
                    <VOtpInput
                      v-model="forgotForm.otp"
                      type="number"
                      length="6"
                      class="pa-0 justify-center"
                    />
                  </div>
                </VCol>

                <VCol cols="12">
                  <VTextField
                    v-model="forgotForm.password"
                    :label="
                      t.t(
                        'pages.forgot_password.new_password_label',
                        'New Password',
                      )
                    "
                    placeholder="············"
                    :type="isPasswordVisible ? 'text' : 'password'"
                    autocomplete="new-password"
                    prepend-inner-icon="mdi-lock-check-outline"
                    variant="outlined"
                    :append-inner-icon="
                      isPasswordVisible ? 'mdi-eye-off-outline' : 'mdi-eye-outline'
                    "
                    hide-details="auto"
                    @click:append-inner="isPasswordVisible = !isPasswordVisible"
                  />

                  <div v-if="forgotForm.password" class="mt-1">
                    <VProgressLinear
                      :model-value="forgotPasswordStrength.percent"
                      :color="forgotPasswordStrength.color"
                      height="4"
                      rounded
                    />
                    <span
                      class="text-caption font-weight-medium"
                      :style="{ color: forgotPasswordStrength.hex }"
                    >
                      {{ forgotPasswordStrength.label }}
                    </span>
                  </div>
                </VCol>

                <VCol cols="12" class="mt-1">
                  <VBtn
                    block
                    type="submit"
                    color="primary"
                    variant="elevated"
                    :loading="isResettingPassword"
                    :disabled="!isForgotFormValid"
                  >
                    {{
                      t.t("pages.forgot_password.reset_button", "Reset Password")
                    }}
                  </VBtn>
                </VCol>
              </template>

              <VCol cols="12" class="text-center mt-2">
                <span
                  class="text-body-2 text-primary font-weight-bold cursor-pointer"
                  role="button"
                  tabindex="0"
                  @click="switchToLogin"
                  @keydown.enter="switchToLogin"
                >
                  {{ t.t("pages.login.back_to_login", "Back to Sign In") }}
                </span>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>

        <!-- ══════════════════════ VIEW 4: 2FA VERIFY ══════════════════════ -->
        <VCardText
          v-else-if="showVerification || currentView === 'verify'"
          class="pa-0"
        >
          <VForm @submit.prevent="handleOtpVerification">
            <VRow dense class="gy-4">
              <VCol cols="12" class="text-center">
                <div class="pa-4 bg-surface-subtle border rounded-sm">
                  <span
                    class="text-caption font-weight-bold text-medium-emphasis d-block mb-3"
                  >
                    {{
                      t.t(
                        "pages.verify.code_hint",
                        "Type your 6-digit security code",
                      )
                    }}
                  </span>
                  <VOtpInput
                    v-model="otp"
                    :disabled="isOtpInserted"
                    type="number"
                    length="6"
                    class="pa-0 justify-center"
                    @finish="onOtpFinish"
                  />
                </div>
              </VCol>

              <VCol cols="12">
                <VBtn
                  block
                  
                  type="submit"
                  color="primary"
                  variant="elevated"
                  :loading="isOtpInserted"
                  :disabled="isOtpInserted || otp.length !== 6"
                >
                  {{ t.t("pages.verify.verify_button", "Verify Account") }}
                </VBtn>
              </VCol>

              <VCol cols="12" class="text-center">
                <VBtn
                  variant="text"
                  color="secondary"
                  size="small"
                  :disabled="isOtpInserted"
                  prepend-icon="mdi-arrow-left"
                  @click="goBackToLogin"
                >
                  {{ t.t("pages.login.back_to_login", "Back to Sign In") }}
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useDebounceFn } from "@vueuse/core";
import { requiredValidator } from "@/@core/utils/validators";
import SwitchLanguage from "@/layouts/components/SwitchLanguage.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useAuthStore } from "@/stores/auth";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { themeConfig } from "@themeConfig";

const router = useRouter();
const route = useRoute();
const t = useTranslateStore();
const { trigger } = useSnackbar();
const authStore = useAuthStore();

definePage({
  meta: {
    layout: "blank",
    public: true,
  },
});

const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// Strong = letter + number + symbol; Medium = two of them; Weak = one kind only.
const PASSWORD_CHAR_TYPES = {
  letter: /[A-Za-z]/,
  number: /\d/,
  symbol: /[^A-Za-z0-9]/,
};

const countCharTypes = (password) =>
  Object.values(PASSWORD_CHAR_TYPES).filter((re) => re.test(password)).length;

const getPasswordStrength = (password) => {
  if (!password) return { score: 0, percent: 0, color: "error", hex: "", label: "" };

  const types = countCharTypes(password);

  if (password.length < 6 || types < 2) {
    return {
      score: 1,
      percent: password.length < 6 ? 20 : 35,
      color: "error",
      hex: "rgb(var(--v-theme-error))",
      label: t.t("pages.login.password_strength_weak", "Weak password"),
    };
  }

  if (types === 2) {
    return {
      score: 2,
      percent: 65,
      color: "warning",
      hex: "rgb(var(--v-theme-warning))",
      label: t.t("pages.login.password_strength_medium", "Medium strength password"),
    };
  }

  return {
    score: 3,
    percent: 100,
    color: "success",
    hex: "rgb(var(--v-theme-success))",
    label: t.t("pages.login.password_strength_strong", "Strong password"),
  };
};

const useOtpCooldown = () => {
  const seconds = ref(0);
  let timer = null;
  const start = (duration = 60) => {
    seconds.value = duration;
    clearInterval(timer);
    timer = setInterval(() => {
      seconds.value -= 1;
      if (seconds.value <= 0) clearInterval(timer);
    }, 1000);
  };
  onBeforeUnmount(() => clearInterval(timer));
  return { seconds, start };
};

// LOGIN STATE
const form = ref({ login: "", password: "" });
const isPasswordVisible = ref(false);
const isLoading = ref(false);
const showVerification = ref(false);
const otp = ref("");
const isOtpInserted = ref(false);
const twoFactorKey = ref("");

const currentView = computed(() => route.query.view || "login");

const switchToRegister = () => router.push({ query: { view: "register" } });
const switchToLogin = () => router.push({ query: { view: "login" } });
const switchToForgotPassword = () =>
  router.push({ query: { view: "forgot-password" } });

const postAuthRedirect = (user) => {
  window.location.href = "/";
};

const handleLogin = async () => {
  isLoading.value = true;
  try {
    const resLogin = await axiosInstance.post("/auth/login", {
      login: form.value.login,
      password: form.value.password,
    });
    const { access_token, verify, two_factor_key } = resLogin.data;

    window.localStorage.setItem("token", access_token);

    const resMe = await axiosInstance.get("/auth/me");
    authStore.setAuth(resMe.data);

    if (verify === true) {
      showVerification.value = true;
      twoFactorKey.value = two_factor_key;
      router.push({ query: { view: "verify" } });
    } else {
      postAuthRedirect(resMe.data.user);
    }
  } catch {
    trigger(
      t.t("pages.login.invalid_credentials", "Incorrect username or password"),
      "error",
    );
  } finally {
    isLoading.value = false;
  }
};

const isLoginFormValid = computed(() =>
  Boolean(form.value.login && form.value.password),
);

// 2FA VERIFY
const handleOtpVerification = async () => {
  isOtpInserted.value = true;
  try {
    const resVerify = await axiosInstance.post("/auth/2fa/verify", {
      two_factor_key: twoFactorKey.value,
      otp: otp.value,
    });
    window.localStorage.setItem("token", resVerify.data.access_token);
    const resMe = await axiosInstance.get("/auth/me");
    authStore.setAuth(resMe.data);
    postAuthRedirect(resMe.data.user);
  } catch {
    trigger(
      t.t("pages.verify.invalid_code", "Invalid or expired code"),
      "error",
    );
    isOtpInserted.value = false;
  }
};

const onOtpFinish = () => handleOtpVerification();

const goBackToLogin = () => {
  showVerification.value = false;
  otp.value = "";
  isOtpInserted.value = false;
  switchToLogin();
};

watch(
  () => route.query.view,
  (newView) => {
    showVerification.value = newView === "verify";
  },
);

// REGISTER STATE
const registerForm = ref({ name: "", email: "", otp: "", password: "" });
const isRegisterLoading = ref(false);
const isSendingRegisterOtp = ref(false);
const registerOtpSent = ref(false);
const emailCheck = ref({ status: "idle", message: "" });
const registerOtpCooldown = useOtpCooldown();

const checkEmailAvailability = async () => {
  const email = registerForm.value.email;
  if (!emailRegex.test(email)) {
    emailCheck.value = { status: "idle", message: "" };
    return;
  }
  emailCheck.value = { status: "checking", message: "" };
  try {
    const res = await axiosInstance.post("/auth/register/check-email", {
      email,
    });
    emailCheck.value = res.data.available
      ? {
          status: "available",
          message: t.t("pages.login.email_available", "Email is available"),
        }
      : {
          status: "taken",
          message: t.t(
            "pages.login.email_taken",
            "This email is already registered",
          ),
        };
  } catch {
    emailCheck.value = { status: "idle", message: "" };
  }
};

const debouncedCheckEmail = useDebounceFn(checkEmailAvailability, 500);

watch(
  () => registerForm.value.email,
  () => {
    registerOtpSent.value = false;
    registerForm.value.otp = "";
    emailCheck.value = { status: "idle", message: "" };
    debouncedCheckEmail();
  },
);

const canSendRegisterOtp = computed(
  () =>
    emailCheck.value.status === "available" &&
    registerOtpCooldown.seconds.value === 0 &&
    !isSendingRegisterOtp.value,
);

const handleSendRegisterOtp = async () => {
  isSendingRegisterOtp.value = true;
  try {
    await axiosInstance.post("/auth/register/send-otp", {
      email: registerForm.value.email,
    });
    registerOtpSent.value = true;
    trigger(
      t.t(
        "pages.login.otp_sent_message",
        "A verification code has been sent to your email.",
      ),
    );
    registerOtpCooldown.start(60);
  } catch (error) {
    trigger(
      error.response?.data?.errors?.email?.[0] ||
        error.response?.data?.error ||
        t.t("pages.login.otp_send_failed", "Failed to send verification code"),
      "error",
    );
  } finally {
    isSendingRegisterOtp.value = false;
  }
};

const registerPasswordRules = computed(() => {
  const pw = registerForm.value.password;
  const name = registerForm.value.name;
  const email = registerForm.value.email;

  // Check if password contains the user's name or email (case-insensitive)
  const containsNameOrEmail =
    (name.trim().length >= 3 && pw.toLowerCase().includes(name.trim().toLowerCase())) ||
    (email.trim().length >= 3 && pw.toLowerCase().includes(email.split("@")[0].trim().toLowerCase()));

  return [
    {
      key: "no-name-email",
      passed: !containsNameOrEmail,
      label: t.t(
        "pages.login.password_rule_no_name_email",
        "Cannot contain your name or email address",
      ),
    },
    {
      key: "min-length",
      passed: pw.length >= 6,
      label: t.t("pages.login.password_rule_min_length", "At least 6 characters"),
    },
    {
      key: "letter",
      passed: PASSWORD_CHAR_TYPES.letter.test(pw),
      label: t.t("pages.login.password_rule_letter", "Contains a letter"),
    },
    {
      key: "number",
      passed: PASSWORD_CHAR_TYPES.number.test(pw),
      label: t.t("pages.login.password_rule_number", "Contains a number"),
    },
    {
      key: "symbol",
      passed: PASSWORD_CHAR_TYPES.symbol.test(pw),
      label: t.t("pages.login.password_rule_symbol", "Contains a symbol (e.g. ! @ # $)"),
    },
  ];
});

const registerPasswordStrength = computed(() => {
  const pw = registerForm.value.password;
  if (!pw) {
    return {
      score: 0,
      percent: 0,
      color: "error",
      hex: "",
      label: "",
      icon: "mdi-close",
    };
  }

  const rules = registerPasswordRules.value;
  const passedCount = rules.filter((r) => r.passed).length;
  const totalRules = rules.length;

  const minLengthPassed = rules.find((r) => r.key === "min-length")?.passed;
  const noNameEmailPassed = rules.find((r) => r.key === "no-name-email")?.passed;

  // Too short, contains name/email, or only one kind of character -> Weak
  if (!minLengthPassed || !noNameEmailPassed || countCharTypes(pw) < 2) {
    return {
      score: 1,
      percent: 30,
      color: "error",
      hex: "rgb(var(--v-theme-error))",
      label: t.t("pages.login.password_strength_weak", "Weak password"),
      icon: "mdi-close",
    };
  }

  // All visible recommendation rules met -> Strong!
  if (passedCount === totalRules) {
    return {
      score: 3,
      percent: 100,
      color: "success",
      hex: "rgb(var(--v-theme-success))",
      label: t.t("pages.login.password_strength_strong", "Strong password"),
      icon: "mdi-check",
    };
  }

  // Two of letter / number / symbol -> Medium
  return {
    score: 2,
    percent: 65,
    color: "warning",
    hex: "rgb(var(--v-theme-warning))",
    label: t.t("pages.login.password_strength_medium", "Medium strength password"),
    icon: "mdi-alert-circle-outline",
  };
});

const isRegisterFormValid = computed(() => {
  return (
    registerForm.value.name.trim().length >= 3 &&
    emailCheck.value.status === "available" &&
    registerOtpSent.value &&
    registerForm.value.otp.length === 6 &&
    registerForm.value.password.length >= 6
  );
});

const handleRegister = async () => {
  isRegisterLoading.value = true;
  try {
    const res = await axiosInstance.post("/auth/register", {
      name: registerForm.value.name,
      email: registerForm.value.email,
      password: registerForm.value.password,
      otp_code: registerForm.value.otp,
    });

    window.localStorage.setItem("token", res.data.access_token);
    const resMe = await axiosInstance.get("/auth/me");
    authStore.setAuth(resMe.data);
    postAuthRedirect(resMe.data.user);
  } catch (error) {
    trigger(
      error.response?.data?.errors?.otp_code?.[0] ||
        error.response?.data?.errors?.email?.[0] ||
        error.response?.data?.error ||
        t.t("pages.login.register_failed", "Failed to create account"),
      "error",
    );
  } finally {
    isRegisterLoading.value = false;
  }
};

// FORGOT PASSWORD STATE
const forgotForm = ref({ email: "", otp: "", password: "" });
const isSendingForgotOtp = ref(false);
const isResettingPassword = ref(false);
const forgotOtpSent = ref(false);
const forgotOtpCooldown = useOtpCooldown();

watch(
  () => forgotForm.value.email,
  () => {
    forgotOtpSent.value = false;
    forgotForm.value.otp = "";
  },
);

const canSendForgotOtp = computed(
  () =>
    emailRegex.test(forgotForm.value.email) &&
    forgotOtpCooldown.seconds.value === 0 &&
    !isSendingForgotOtp.value,
);

const handleSendForgotOtp = async () => {
  isSendingForgotOtp.value = true;
  try {
    await axiosInstance.post("/auth/forgot-password/send-otp", {
      email: forgotForm.value.email,
    });
    forgotOtpSent.value = true;
    trigger(
      t.t(
        "pages.login.otp_sent_message",
        "A verification code has been sent to your email.",
      ),
    );
    forgotOtpCooldown.start(60);
  } catch (error) {
    trigger(
      error.response?.data?.errors?.email?.[0] ||
        error.response?.data?.error ||
        t.t("pages.login.otp_send_failed", "Failed to send verification code"),
      "error",
    );
  } finally {
    isSendingForgotOtp.value = false;
  }
};

const forgotPasswordStrength = computed(() =>
  getPasswordStrength(forgotForm.value.password),
);

const isForgotFormValid = computed(
  () =>
    forgotOtpSent.value &&
    forgotForm.value.otp.length === 6 &&
    forgotForm.value.password.length >= 6,
);

const handleResetPassword = async () => {
  isResettingPassword.value = true;
  try {
    await axiosInstance.post("/auth/forgot-password/reset", {
      email: forgotForm.value.email,
      otp_code: forgotForm.value.otp,
      password: forgotForm.value.password,
    });
    trigger(
      t.t(
        "pages.forgot_password.success_message",
        "Password reset successful. Please sign in.",
      ),
    );
    forgotForm.value = { email: "", otp: "", password: "" };
    forgotOtpSent.value = false;
    switchToLogin();
  } catch (error) {
    trigger(
      error.response?.data?.errors?.otp_code?.[0] ||
        error.response?.data?.errors?.email?.[0] ||
        error.response?.data?.error ||
        t.t("pages.forgot_password.reset_failed", "Failed to reset password"),
      "error",
    );
  } finally {
    isResettingPassword.value = false;
  }
};
</script>

<style scoped>
.auth-page-wrapper {
  background-color: rgb(var(--v-theme-background));
  position: fixed;
  inset: 0;
  height: 100vh;
  height: 100dvh;
  width: 100vw;
  overflow: hidden;
  box-sizing: border-box;
}

.auth-card-container {
  max-width: 440px;
  z-index: 1;
}

.auth-card {
  background-color: rgb(var(--v-theme-surface));
  backdrop-filter: blur(16px);
}

.brand-logo-img {
  inline-size: 72px;
  block-size: 72px;
}

.language-switch-corner {
  position: absolute;
  inset-block-start: 16px;
  inset-inline-end: 16px;
  z-index: 2;
}

.bg-surface-subtle {
  background-color: rgba(var(--v-theme-on-surface), 0.02);
}

/* Background Shapes */
.auth-bg-shape {
  position: absolute;
  width: 420px;
  height: 420px;
  border-radius: 50%;
  filter: blur(90px);
  opacity: 0.12;
  pointer-events: none;
}

.auth-bg-shape-top {
  top: -120px;
  left: -120px;
  background: radial-gradient(circle, rgb(var(--v-theme-primary)), transparent);
}

.auth-bg-shape-bottom {
  bottom: -120px;
  right: -120px;
  background: radial-gradient(
    circle,
    rgb(var(--v-theme-secondary)),
    transparent
  );
}
</style>
