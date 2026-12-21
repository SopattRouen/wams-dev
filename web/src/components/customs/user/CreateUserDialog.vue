<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn
      @click="isDialogVisible = !isDialogVisible"
      v-if="!pending"
    />
    <VCard :title="t.t('dialogs.create_user.title', 'Create new User')" :loading="loading">
      <VCardText>
        <VForm ref="form" lazy-validation>
          <v-row>
            <v-col cols="6">
              <v-text-field
                :rules="[requiredValidator]"
                :label="t.t('dialogs.create_user.full_name', 'Full Name')"
                v-model="name"
              ></v-text-field>
            </v-col>
            <v-col cols="6">
              <v-text-field
                :label="t.t('dialogs.create_user.job_title', 'Title')"
                v-model="title"
              ></v-text-field>
            </v-col>
            <v-col cols="12">
              <v-text-field
                :rules="[requiredValidator]"
                :label="t.t('dialogs.create_user.phone_number', 'Phone Number')"
                v-model="phoneNumber"
              ></v-text-field>
            </v-col>
            <v-col cols="12">
              <v-text-field
                :label="t.t('dialogs.create_user.username', 'Username')"
                :rules="[requiredValidator, usernameValidator]"
                :hint="t.t('dialogs.create_user.username_hint', 'Used to sign in. Letters, digits and . _ - only, no spaces (e.g. sok.dara)')"
                persistent-hint
                v-model="email"
              ></v-text-field>
            </v-col>
            <v-col cols="6">
              <v-text-field
                :label="t.t('dialogs.create_user.password', 'Password')"
                :rules="[requiredValidator]"
                v-model="password"
                type="password"
              ></v-text-field>
            </v-col>
            <v-col cols="6">
              <v-text-field
                :label="t.t('dialogs.create_user.confirm_password', 'Confirm Password')"
                :rules="[requiredValidator, confirmPasswordValidator]"
                v-model="cPassword"
                type="password"
              ></v-text-field>
            </v-col>
            <v-col cols="12">
              <VAutocomplete
                :disabled="loading"
                :label="t.t('dialogs.create_user.role', 'Role')"
                :items="roles"
                :rules="isStaff ? [] : [requiredValidator]"
                :hint="isStaff ? t.t('dialogs.create_user.role_staff_hint', 'Optional: the job below already gives its role') : ''"
                persistent-hint
                item-title="name"
                item-value="id"
                clearable
                clear-icon="mdi-close"
                multiple
                chips
                closable-chips
                v-model="role"
              ></VAutocomplete>
            </v-col>
            <!-- 👉 Also a staff member (Employees): one record, one login -->
            <v-col cols="12">
              <VSwitch
                v-model="isStaff"
                color="primary"
                hide-details
                :label="t.t('dialogs.create_user.is_staff', 'Also a staff member (meter reader, cashier…)')"
              />
            </v-col>
            <template v-if="isStaff">
              <v-col cols="6">
                <v-text-field
                  v-model="staff.employee_code"
                  :rules="[requiredValidator]"
                  :label="t.t('dialogs.create_user.employee_code', 'Employee Code')"
                ></v-text-field>
              </v-col>
              <v-col cols="6">
                <VSelect
                  v-model="staff.role"
                  :items="waterOptions('employeeRole')"
                  :rules="[requiredValidator]"
                  :label="t.t('dialogs.create_user.job', 'Job')"
                />
              </v-col>
              <v-col cols="12">
                <VAutocomplete
                  v-model="staff.zone_ids"
                  :items="zones.filter((z) => !branchIds.length || branchIds.includes(z.branch_id))"
                  item-title="title"
                  item-value="id"
                  multiple
                  chips
                  closable-chips
                  clearable
                  clear-icon="mdi-close"
                  :label="t.t('dialogs.create_user.zones', 'Zones (optional)')"
                />
              </v-col>
            </template>
            <v-col cols="12">
              <BranchSelect
                multiple
                :required="isStaff"
                v-model="branchIds"
                :label="t.t('common.branches', 'Branches')"
                :hint="t.t('dialogs.user.branches_hint', 'Empty = all branches (admin). A user works only in their branches; the first is the default one')"
              />
            </v-col>
          </v-row>
        </VForm>
      </VCardText>

      <VCardText class="d-flex justify-end gap-3 flex-wrap">
        <VBtn
          color="secondary"
          variant="tonal"
          @click="isDialogVisible = false"
          :disabled="pending"
        >
          {{ t.t('common.cancel', 'Cancel') }}
        </VBtn>
        <VBtn @click="handleCreate" :disabled="pending">
          <template v-if="pending">
            <VProgressCircular indeterminate color="primary" size="20" />
          </template>
          <template v-else> {{ t.t('common.create', 'Create') }} </template>
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { waterOptions } from "@/utils/waterOptions";
import { emailValidator, requiredValidator } from "@/@core/utils/validators";
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  refetchUserList: {
    type: Function,
    default: () => {},
  },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const onDialogOpen = () => {
  resetForm();
  setup();
};

watch(isDialogVisible, (newValue, oldValue) => {
  if (newValue && !oldValue) {
    onDialogOpen();
  }
});

//::::::::::::::::::::::::::::::::::::: STATES
const form = ref();
const name = ref("");
const title = ref("");
const phoneNumber = ref("");
const email = ref("");
const password = ref("");
const cPassword = ref("");
const role = ref(null);
const branchIds = ref([]);
// A branch removed drops the staff zones in it.
watch(branchIds, (ids) => {
  if (!ids?.length) return;
  const ok = new Set(zones.value.filter((z) => ids.includes(z.branch_id)).map((z) => z.id));
  staff.value.zone_ids = staff.value.zone_ids.filter((z) => ok.has(z));
});
const isStaff = ref(false);
const staff = ref({ employee_code: "", role: "meter_reader", zone_ids: [] });
const zones = ref([]);
const usernameValidator = (v) => !v || /^[A-Za-z0-9._@-]+$/.test(v) || t.t("dialogs.create_user.username_rule", "No spaces: letters, digits and . _ - only");

const roles = ref([]);

const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: VALIDATORS
const confirmPasswordValidator = (value) => {
  if (value !== password.value) {
    return t.t('dialogs.create_user.password_mismatch', 'Passwords do not match');
  }
  return true;
};

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const setup = async () => {
  loading.value = true;
  try {
    const [roleRes, zoneRes] = await Promise.all([
      axiosInstance.get("/setting/setup?select=role"),
      axiosInstance.get("/zone/options"),
    ]);
    roles.value = roleRes.data.data.roles;
    zones.value = zoneRes.data.data;
  } catch (error) {
    console.error("Error fetching roles:", error);
  } finally {
    loading.value = false;
  }
};

const resetForm = () => {
  name.value = "";
  phoneNumber.value = "";
  email.value = "";
  password.value = "";
  cPassword.value = "";
  role.value = null;
  branchIds.value = [];
  isStaff.value = false;
  staff.value = { employee_code: "", role: "meter_reader", zone_ids: [] };

  // Reset form validation
  if (form.value) {
    form.value.resetValidation();
  }
};

const handleCreate = async () => {
  const isValid = await form.value?.validate();

  if (isValid?.valid) {
    pending.value = true;
    try {
      const userData = {
        name: name.value,
        title: title.value,
        phone_number: phoneNumber.value,
        email: email.value,
        password: password.value,
        role_id: role.value?.length ? role.value : undefined,
        branch_ids: branchIds.value,
        employee: isStaff.value ? staff.value : undefined,
      };

      await axiosInstance.post("/user", userData);
      isDialogVisible.value = false;
      if (props.refetchUserList) {
        await props.refetchUserList();
      }
    } catch (error) {
      console.error("Error creating user:", error);
    } finally {
      pending.value = false;
    }
  }
};
</script>
