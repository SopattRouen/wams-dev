<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.payment_channel.edit_title', 'Edit Payment Channel') : t.t('dialogs.payment_channel.create_title', 'Create Payment Channel')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="4">
              <VTextField v-model="data.code" :rules="[requiredValidator]" :label="t.t('dialogs.payment_channel.code', 'Code')" placeholder="CASH, ACLEDA…" />
            </VCol>
            <VCol cols="12" sm="8">
              <VTextField v-model="data.name" :rules="[requiredValidator]" :label="t.t('common.name', 'Name')" />
            </VCol>
            <VCol cols="12" sm="4">
              <VTextField v-model.number="data.sort_order" type="number" min="0" :label="t.t('dialogs.payment_channel.sort_order', 'Order')" />
            </VCol>
            <VCol cols="12" sm="8" class="d-flex align-center gap-4">
              <VSwitch v-model="data.show_on_invoice" color="primary" hide-details :label="t.t('dialogs.payment_channel.show_on_invoice', 'Show on invoice')" />
              <VSwitch v-model="data.is_active" color="success" hide-details :label="t.t('common.active', 'Active')" />
            </VCol>
            <VCol cols="12" class="d-flex align-center gap-4">
              <VAvatar size="56" rounded="lg" color="secondary" variant="tonal">
                <VImg v-if="logoPreview" :src="logoPreview" />
                <VIcon v-else icon="mdi-image-outline" />
              </VAvatar>
              <VFileInput
                v-model="logoFile"
                accept="image/*"
                prepend-icon=""
                prepend-inner-icon="mdi-upload"
                :label="t.t('dialogs.payment_channel.logo', 'Logo')"
                @update:model-value="removeLogo = false"
              />
              <VBtn v-tooltip="t.t('common.delete', 'Delete')" v-if="logoPreview" icon variant="text" color="error" @click="clearLogo">
                <VIcon icon="mdi-trash-can-outline" />
              </VBtn>
            </VCol>
          </VRow>
        </VForm>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn color="secondary" variant="tonal" :disabled="pending" @click="isDialogVisible = false">
          {{ t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn :loading="pending" @click="handleSave">
          {{ isEdit ? t.t('common.update', 'Update') : t.t('common.create', 'Create') }}
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { fileHref } from "@/utils/fileHref";
import { toFormData } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});
const isEdit = computed(() => !!props.itemId);

//::::::::::::::::::::::::::::::::::::: STATES
const blank = () => ({ code: "", name: "", sort_order: 0, show_on_invoice: true, is_active: true });
const form = ref();
const data = ref(blank());
const logoPath = ref(null);
const logoFile = ref(null);
const removeLogo = ref(false);
const loading = ref(false);
const pending = ref(false);

const pickedFile = computed(() => (Array.isArray(logoFile.value) ? logoFile.value[0] : logoFile.value) || null);
const logoPreview = computed(() => {
  if (pickedFile.value) return URL.createObjectURL(pickedFile.value);
  return removeLogo.value ? "" : fileHref(logoPath.value);
});

const clearLogo = () => {
  logoFile.value = null;
  removeLogo.value = true;
};

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  data.value = blank();
  logoPath.value = null;
  logoFile.value = null;
  removeLogo.value = false;
  form.value?.resetValidation();
  if (!isEdit.value) return;
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/payment-channel/${props.itemId}`);
    const x = res.data.data;
    data.value = { code: x.code, name: x.name, sort_order: x.sort_order, show_on_invoice: x.show_on_invoice, is_active: x.is_active };
    logoPath.value = x.logo_path;
  } catch (error) {
    console.error("Error loading payment channel:", error);
  } finally {
    loading.value = false;
  }
};

watch(isDialogVisible, (value, old) => {
  if (value && !old) onOpen();
});

const handleSave = async () => {
  const { valid } = await form.value.validate();
  if (!valid) return;
  pending.value = true;
  try {
    const fd = toFormData({ ...data.value, remove_logo: removeLogo.value });
    if (pickedFile.value) fd.append("logo", pickedFile.value);
    const url = isEdit.value ? `/payment-channel/${props.itemId}` : "/payment-channel";
    await axiosInstance.post(url, fd, { headers: { "Content-Type": "multipart/form-data" } });
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving payment channel:", error);
  } finally {
    pending.value = false;
  }
};
</script>
