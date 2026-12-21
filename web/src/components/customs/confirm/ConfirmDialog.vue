<template>
  <VDialog
    v-model="dialog"
    max-width="420"
    persistent
    transition="dialog-transition"
  >
    <VCard elevation="16" class="rounded-xl overflow-hidden pa-2">
      <VCardText class="text-center pt-6 pb-4 px-4">
        <!-- ── Status Avatar Badge ── -->
        <div class="d-flex justify-center mb-4">
          <div
            class="icon-wrapper rounded-circle d-flex align-center justify-center"
            :style="{ backgroundColor: statusConfig.bgColor }"
          >
            <VAvatar
              :color="statusConfig.themeColor"
              variant="tonal"
              size="56"
            >
              <VIcon :icon="statusConfig.icon" size="28" :color="statusConfig.themeColor" />
            </VAvatar>
          </div>
        </div>

        <!-- ── Title & Message ── -->
        <h3 class="text-h6 font-weight-bold text-high-emphasis mb-2">
          {{ title }}
        </h3>

        <div
          v-if="isHtml"
          class="text-body-2 text-medium-emphasis mb-4 dialog-html-content"
          v-html="message"
        />
        <p
          v-else
          class="text-body-2 text-medium-emphasis mb-4"
        >
          {{ message }}
        </p>

        <!-- ── Prompt Input (Optional) ── -->
        <div v-if="showInput" class="mt-3 mb-2 text-left">
          <div v-if="inputLabel" class="text-body-2 font-weight-medium mb-1">{{ inputLabel }}</div>
          <VTextField
            v-model="inputValue"
            :placeholder="inputPlaceholder"
            variant="outlined"
            autofocus
            hide-details="auto"
            clearable
            clear-icon="mdi-close"
            @keydown.enter="confirm"
          />
        </div>
      </VCardText>

      <!-- ── Action Buttons ── -->
      <VCardActions class="px-4 pb-4 pt-0 gap-3">
        <VBtn
          v-if="!hideCancel"
          class="flex-1-1"
          variant="tonal"
          color="secondary"
          size="large"
          @click="cancel"
        >
          {{ cancelText || t.t('common.cancel', 'Cancel') }}
        </VBtn>

        <VBtn
          class="flex-1-1"
          variant="elevated"
          size="large"
          :color="customConfirmColor || statusConfig.btnColor"
          @click="confirm"
        >
          {{ customConfirmText || statusConfig.defaultConfirmText }}
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<script setup>
import { computed, defineExpose, ref } from "vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const dialog = ref(false);
const resolveFn = ref(null);
const title = ref("");
const message = ref("");
const type = ref("info");
const isHtml = ref(false);

const showInput = ref(false);
const inputValue = ref("");
const inputPlaceholder = ref("");

const customConfirmText = ref("");
const customConfirmColor = ref("");
const cancelText = ref("");
// A notice with one button (options.hideCancel).
const hideCancel = ref(false);
// A label above the input (options.inputLabel).
const inputLabel = ref("");

const show = (options = {}) => {
  type.value = options.type || "info";

  title.value =
    options.title ||
    (options.type === "danger"
      ? t.t('dialogs.confirm.title_delete', 'Confirm Deletion')
      : t.t('dialogs.confirm.title_default', 'Confirmation'));

  message.value =
    options.message ||
    (options.type === "danger"
      ? t.t('dialogs.confirm.message_delete', 'Are you sure you want to proceed? This action cannot be undone.')
      : t.t('dialogs.confirm.message_default', 'Please confirm that you want to continue.'));

  isHtml.value = options.html || false;

  showInput.value = options.input || false;
  inputValue.value = options.defaultValue || "";
  inputPlaceholder.value = options.inputPlaceholder || t.t('dialogs.confirm.input_placeholder', 'Enter value...');

  customConfirmText.value = options.confirmText || "";
  customConfirmColor.value = options.confirmColor || "";
  cancelText.value = options.cancelText || "";
  hideCancel.value = !!options.hideCancel;
  inputLabel.value = options.inputLabel || "";

  dialog.value = true;

  return new Promise((resolve) => {
    resolveFn.value = resolve;
  });
};

const confirm = () => {
  dialog.value = false;
  if (showInput.value) {
    resolveFn.value(inputValue.value);
  } else {
    resolveFn.value(true);
  }
};

const cancel = () => {
  dialog.value = false;
  resolveFn.value(false);
};

const statusConfig = computed(() => {
  switch (type.value) {
    case "danger":
      return {
        icon: "mdi-trash-can-outline",
        themeColor: "error",
        btnColor: "error",
        bgColor: "rgba(var(--v-theme-error), 0.08)",
        defaultConfirmText: t.t('common.delete', 'Delete'),
      };
    case "warning":
      return {
        icon: "mdi-alert-outline",
        themeColor: "warning",
        btnColor: "warning",
        bgColor: "rgba(var(--v-theme-warning), 0.08)",
        defaultConfirmText: t.t('dialogs.confirm.continue', 'Continue'),
      };
    case "success":
      return {
        icon: "mdi-check-circle-outline",
        themeColor: "success",
        btnColor: "success",
        bgColor: "rgba(var(--v-theme-success), 0.08)",
        defaultConfirmText: t.t('common.confirm', 'Confirm'),
      };
    case "info":
    default:
      return {
        icon: "mdi-information-outline",
        themeColor: "primary",
        btnColor: "primary",
        bgColor: "rgba(var(--v-theme-primary), 0.08)",
        defaultConfirmText: t.t('common.confirm', 'Confirm'),
      };
  }
});

defineExpose({ show });
</script>

<style scoped>
.icon-wrapper {
  width: 72px;
  height: 72px;
  padding: 8px;
}

.dialog-html-content {
  line-height: 1.5;
}
</style>