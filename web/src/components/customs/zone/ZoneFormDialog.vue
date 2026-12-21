<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.zone.edit_title', 'Edit Zone') : t.t('dialogs.zone.create_title', 'Create Zone')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="4">
              <VTextField v-model="data.code" :rules="[requiredValidator]" :label="t.t('dialogs.zone.code', 'Code')" />
            </VCol>
            <VCol cols="12" sm="8">
              <VTextField v-model="data.name" :rules="[requiredValidator]" :label="t.t('common.name', 'Name')" />
            </VCol>
            <VCol v-if="!data.parent_id" cols="12">
              <BranchSelect v-model="data.branch_id" required />
            </VCol>
            <VCol cols="12">
              <VAutocomplete
                v-model="data.parent_id"
                :items="parentOptions"
                item-title="title"
                item-value="id"
                clearable
                clear-icon="mdi-close"
                :label="t.t('dialogs.zone.parent', 'Parent Zone')"
                :hint="t.t('dialogs.zone.parent_hint_branch', 'Leave empty for a main zone. A sub-zone is in its parent\'s branch')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="data.description" rows="2" auto-grow :label="t.t('common.description', 'Description')" />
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
import { useBranches } from "@/composables/useBranches";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();
const { current: currentBranch } = useBranches();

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
const blank = () => ({ code: "", name: "", parent_id: null, branch_id: currentBranch.value, description: "" });
const form = ref();
const data = ref(blank());
const zones = ref([]);
const loading = ref(false);
const pending = ref(false);

// A zone can't be its own parent.
const parentOptions = computed(() => zones.value.filter((z) => z.id !== props.itemId));

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  data.value = blank();
  form.value?.resetValidation();
  loading.value = true;
  try {
    const requests = [axiosInstance.get("/zone/options")];
    if (isEdit.value) requests.push(axiosInstance.get(`/zone/${props.itemId}`));
    const [zoneRes, itemRes] = await Promise.all(requests);
    zones.value = zoneRes.data.data;
    if (itemRes) {
      const z = itemRes.data.data;
      data.value = { code: z.code, name: z.name, parent_id: z.parent_id, branch_id: z.branch_id, description: z.description ?? "" };
    }
  } catch (error) {
    console.error("Error loading zone:", error);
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
    if (isEdit.value) await axiosInstance.put(`/zone/${props.itemId}`, data.value);
    else await axiosInstance.post("/zone", data.value);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving zone:", error);
  } finally {
    pending.value = false;
  }
};
</script>
