<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.employee.edit_title', 'Edit Employee') : t.t('dialogs.employee.create_title', 'Create Employee')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="4">
              <VTextField v-model="data.employee_code" :rules="[requiredValidator]" :label="t.t('dialogs.employee.code', 'Employee Code')" />
            </VCol>
            <VCol cols="12" sm="8">
              <VTextField v-model="data.full_name" :rules="[requiredValidator]" :label="t.t('dialogs.employee.full_name', 'Full Name')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VSelect v-model="data.role" :items="waterOptions('employeeRole')" :rules="[requiredValidator]" :label="t.t('dialogs.employee.role', 'Role')" />
            </VCol>
            <VCol cols="12" sm="6">
              <BranchSelect
                v-model="data.branch_ids"
                multiple
                required
                :label="t.t('common.branches', 'Branches')"
                :hint="t.t('dialogs.employee.branches_hint', 'Can work in several branches; the first is the default one')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VAutocomplete
                v-model="data.zone_ids"
                :items="branchZones"
                item-title="title"
                item-value="id"
                multiple
                chips
                closable-chips
                clearable
                clear-icon="mdi-close"
                :label="t.t('dialogs.employee.zones', 'Zones')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.phone" :label="t.t('dialogs.employee.phone', 'Phone')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.email" :rules="[emailValidator]" :label="t.t('dialogs.employee.email', 'Email')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="data.username"
                :rules="[requiredValidator, v => !v || /^[A-Za-z0-9._@-]+$/.test(v) || t.t('dialogs.create_user.username_rule', 'No spaces. Use letters, numbers, . _ - @')]"
                :label="t.t('dialogs.employee.username', 'Username')"
                :hint="t.t('dialogs.employee.username_hint', 'Used to log in (or phone number)')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="data.password"
                type="password"
                autocomplete="new-password"
                :rules="isEdit ? [] : [requiredValidator]"
                :label="t.t('dialogs.employee.password', 'Password')"
                :hint="isEdit ? t.t('dialogs.employee.password_hint', 'Leave empty to keep the current password') : ''"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VSwitch v-model="data.is_active" color="success" hide-details :label="t.t('common.active', 'Active')" />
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
import { emailValidator, requiredValidator } from "@/@core/utils/validators";
import { useBranches } from "@/composables/useBranches";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { waterOptions } from "@/utils/waterOptions";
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
const blank = () => ({
  employee_code: "",
  full_name: "",
  role: "meter_reader",
  phone: "",
  email: "",
  zone_ids: [],
  branch_ids: currentBranch.value ? [currentBranch.value] : [],
  username: "",
  password: "",
  is_active: true,
});
const form = ref();
const data = ref(blank());
const zones = ref([]);
// Only the zones of the employee's branches.
const branchZones = computed(() => {
  const ids = data.value.branch_ids ?? [];
  return zones.value.filter((z) => !ids.length || !z.branch_id || ids.includes(z.branch_id));
});
// A branch removed drops the zones picked in it.
watch(
  () => data.value.branch_ids,
  (ids) => {
    if (!ids?.length || !zones.value.length) return;
    const ok = new Set(branchZones.value.map((z) => z.id));
    data.value.zone_ids = (data.value.zone_ids ?? []).filter((z) => ok.has(z));
  },
);
const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  data.value = blank();
  form.value?.resetValidation();
  loading.value = true;
  try {
    const requests = [axiosInstance.get("/zone/options")];
    if (isEdit.value) requests.push(axiosInstance.get(`/employee/${props.itemId}`));
    const [zoneRes, itemRes] = await Promise.all(requests);
    zones.value = zoneRes.data.data;
    if (itemRes) {
      const x = itemRes.data.data;
      const { zones: zs, zone, branch, branch_id, ...rest } = x;
      data.value = { ...blank(), ...rest, zone_ids: (zs ?? []).map((z) => z.id), phone: x.phone ?? "", email: x.email ?? "", password: "" };
    }
  } catch (error) {
    console.error("Error loading employee:", error);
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
    // The API saves the first branch as the home one (branch_id).
    const payload = { ...data.value, email: data.value.email || null };
    if (isEdit.value) await axiosInstance.put(`/employee/${props.itemId}`, payload);
    else await axiosInstance.post("/employee", payload);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving employee:", error);
  } finally {
    pending.value = false;
  }
};
</script>
