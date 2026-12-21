<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard :title="isEdit ? editTitle : createTitle" :loading="loading">
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <template v-if="sizes">
              <VCol cols="12" sm="8">
                <VTextField v-model="data.code" :rules="[requiredValidator]" :label="t.t('dialogs.lookup.meter_size', 'Meter Size')" placeholder="15mm" />
              </VCol>
              <VCol cols="12" sm="4">
                <VTextField v-model.number="data.sort_order" type="number" min="0" :label="t.t('dialogs.lookup.sort_order', 'Order')" />
              </VCol>
            </template>
            <template v-else>
              <VCol cols="12" sm="6">
                <VTextField
                  v-model="data.code"
                  :rules="[requiredValidator]"
                  :disabled="locked"
                  :label="t.t('dialogs.lookup.code', 'Code')"
                  :placeholder="group === 'reading_type' ? 'actual' : 'residential'"
                  :hint="t.t('dialogs.lookup.code_hint', 'Saved on records; cannot change once used')"
                  persistent-hint
                />
              </VCol>
              <VCol cols="12" sm="6">
                <VTextField v-model.number="data.sort_order" type="number" min="0" :label="t.t('dialogs.lookup.sort_order', 'Order')" />
              </VCol>
              <VCol cols="12" sm="6">
                <VTextField v-model="data.name_kh" :rules="[requiredValidator]" :label="t.t('dialogs.lookup.name_kh', 'Name (Khmer)')" />
              </VCol>
              <VCol cols="12" sm="6">
                <VTextField v-model="data.name_en" :label="t.t('dialogs.lookup.name_en', 'Name (English)')" />
              </VCol>
              <VCol cols="12">
                <VSelect v-model="data.color" :items="colorOptions" :label="t.t('dialogs.lookup.color', 'Colour')">
                  <template #selection="{ item }">
                    <VChip :color="item.value">{{ data.name_kh || item.title }}</VChip>
                  </template>
                  <template #item="{ props: itemProps, item }">
                    <VListItem v-bind="itemProps" :title="undefined">
                      <VChip :color="item.value">{{ data.name_kh || item.title }}</VChip>
                    </VListItem>
                  </template>
                </VSelect>
              </VCol>
            </template>
            <VCol cols="12">
              <VSwitch v-model="data.is_active" :disabled="locked" color="success" hide-details :label="t.t('common.active', 'Active')" />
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
import { reloadLookups } from "@/utils/lookups";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  group: { type: String, required: true }, // customer_type | meter_size
  itemId: { type: [Number, String], default: null },
  createTitle: { type: String, default: "" },
  editTitle: { type: String, default: "" },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});
const isEdit = computed(() => !!props.itemId);
const sizes = computed(() => props.group === "meter_size");

const colorOptions = computed(() =>
  ["primary", "secondary", "success", "info", "warning", "error"].map((c) => ({ value: c, title: t.t(`dialogs.lookup.color_${c}`, c) })),
);

//::::::::::::::::::::::::::::::::::::: STATES
const blank = () => ({ code: "", name_kh: "", name_en: "", color: "primary", sort_order: 0, is_active: true });
const form = ref();
const data = ref(blank());
const loading = ref(false);
const locked = ref(false); // a code the app relies on (see Lookup::LOCKED)
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  data.value = blank();
  locked.value = false;
  form.value?.resetValidation();
  if (!isEdit.value) return;
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/lookup/${props.group}/${props.itemId}`);
    const x = res.data.data;
    locked.value = !!x.is_locked;
    data.value = { code: x.code, name_kh: x.name_kh, name_en: x.name_en || "", color: x.color || "primary", sort_order: x.sort_order, is_active: x.is_active };
  } catch (error) {
    console.error("Error loading lookup:", error);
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
    const body = { ...data.value, code: data.value.code.trim() };
    // A size is its own name.
    if (sizes.value) Object.assign(body, { name_kh: body.code, name_en: body.code, color: null });
    if (isEdit.value) await axiosInstance.put(`/lookup/${props.group}/${props.itemId}`, body);
    else await axiosInstance.post(`/lookup/${props.group}`, body);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    reloadLookups();
    await props.refetch();
  } catch (error) {
    console.error("Error saving lookup:", error);
  } finally {
    pending.value = false;
  }
};
</script>
