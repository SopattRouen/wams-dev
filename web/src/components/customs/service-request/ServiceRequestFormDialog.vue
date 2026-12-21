<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.service_request.edit_title', 'Edit Service Request') : t.t('dialogs.service_request.create_title', 'New Service Request')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12">
              <VSelect v-model="data.request_type" :items="waterOptions('requestType', data.request_type)" :rules="[requiredValidator]" :label="t.t('dialogs.service_request.type', 'Request Type')" />
            </VCol>
            <VCol cols="12">
              <RemoteSelect
                v-model="data.customer_id"
                url="/customer/options"
                :label="t.t('dialogs.service_request.customer', 'Customer')"
                @update:model-value="data.connection_id = null"
              />
            </VCol>
            <VCol cols="12">
              <RemoteSelect
                v-model="data.connection_id"
                url="/connection/options"
                :params="{ customer_id: data.customer_id }"
                :label="t.t('dialogs.service_request.connection', 'Connection')"
              />
            </VCol>
            <VCol cols="12">
              <VAutocomplete
                v-model="data.assigned_to"
                :items="staff"
                :item-title="(x) => `${x.employee_code} - ${x.full_name}`"
                item-value="id"
                clearable
                clear-icon="mdi-close"
                :label="t.t('dialogs.service_request.assigned_to', 'Assigned To')"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="data.description" rows="3" auto-grow :label="t.t('common.description', 'Description')" />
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
import RemoteSelect from "@/components/customs/water/RemoteSelect.vue";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { waterOptions } from "@/utils/waterOptions";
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
const FIELDS = ["customer_id", "connection_id", "request_type", "description", "assigned_to"];
const blank = () => ({ customer_id: null, connection_id: null, request_type: null, description: "", assigned_to: null });
const form = ref();
const data = ref(blank());
const staff = ref([]);
const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  // New request: the first type of the Master-data list.
  data.value = { ...blank(), request_type: waterOptions("requestType")[0]?.value ?? null };
  form.value?.resetValidation();
  loading.value = true;
  try {
    const requests = [axiosInstance.get("/employee/options")];
    if (isEdit.value) requests.push(axiosInstance.get(`/service-request/${props.itemId}`));
    const [staffRes, itemRes] = await Promise.all(requests);
    staff.value = staffRes.data.data;
    if (itemRes) {
      const x = itemRes.data.data;
      data.value = Object.fromEntries(FIELDS.map((f) => [f, x[f] ?? null]));
    }
  } catch (error) {
    console.error("Error loading service request:", error);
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
    if (isEdit.value) await axiosInstance.put(`/service-request/${props.itemId}`, data.value);
    else await axiosInstance.post("/service-request", data.value);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving service request:", error);
  } finally {
    pending.value = false;
  }
};
</script>
