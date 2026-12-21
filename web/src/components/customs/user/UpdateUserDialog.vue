<template>
  <FormDrawer v-model="isDialogVisible" persistent class="v-dialog-sm">
    <DialogCloseBtn
      @click="isDialogVisible = !isDialogVisible"
      v-if="!pending"
    />
    <VCard :title="t.t('dialogs.update_user.title', 'Create new User')" :loading="loading">
      <VCardText>
        <VForm ref="form" lazy-validation>
          <v-row>
            <v-col cols="6">
              <v-text-field
                :rules="[requiredValidator]"
                :label="t.t('dialogs.update_user.full_name', 'Full Name')"
                v-model="name"
              ></v-text-field>
            </v-col>
            <v-col cols="6">
              <v-text-field
                :label="t.t('dialogs.update_user.job_title', 'Title')"
                v-model="title"
              ></v-text-field>
            </v-col>
            <v-col cols="12">
              <v-text-field
                :label="t.t('dialogs.update_user.phone_number', 'Phone Number')"
                v-model="phoneNumber"
              ></v-text-field>
            </v-col>
            <v-col cols="12">
              <v-text-field
                :label="t.t('dialogs.update_user.username', 'Username')"
                :rules="[requiredValidator]"
                v-model="email"
              ></v-text-field>
            </v-col>
            <v-col cols="12">
              <VAutocomplete
                :disabled="loading"
                :label="t.t('dialogs.update_user.role', 'Role')"
                :items="roles"
                :rules="[]"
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
            <v-col v-if="linkedEmployee" cols="12">
              <VAlert type="info" icon="mdi-card-account-details-outline">
                {{ t.t('dialogs.update_user.linked_staff', 'Linked to staff record') }} <strong>{{ linkedEmployee.employee_code }}</strong>
                ({{ waterLabel('employeeRole', linkedEmployee.role) }}).
                {{ t.t('dialogs.update_user.linked_staff_hint', 'Name, username, phone, branch and password stay the same on both.') }}
              </VAlert>
            </v-col>
            <v-col cols="12">
              <BranchSelect
                multiple
                :required="!!linkedEmployee"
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
          <template v-else> {{ t.t('common.update', 'Update') }} </template>
        </VBtn>
      </VCardText>
    </VCard>
  </FormDrawer>
</template>

<script setup>
import { waterLabel } from "@/utils/waterOptions";
import { emailValidator, requiredValidator } from "@/@core/utils/validators";
import axiosInstance from "@/utils/axiosInstance";
import { computed, ref, watch } from "vue";
import { useTranslateStore } from "@/stores/translate";
import { useBranches } from "@/composables/useBranches";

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
  userId: {
    type: Number,
    default: 0,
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
const role = ref(null);
const branchIds = ref([]);
const { branches, locked: branchLocked, load: loadBranches } = useBranches();
const linkedEmployee = ref(null);

const roles = ref([]);

const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const setup = async () => {
  loading.value = true;
  try {
    const [res, resUser] = await Promise.all([
      axiosInstance.get("/setting/setup?select=role"),
      axiosInstance.get(`/user/${props.userId}`),
    ]);
    name.value = resUser.data.data.name;
    title.value = resUser.data.data.title;
    phoneNumber.value = resUser.data.data.phone_number;
    email.value = resUser.data.data.email;
    role.value = resUser.data.data.roles;
    // Only the branches this admin can pick (the API keeps the others).
    await loadBranches();
    const ids = resUser.data.data.branch_ids ?? [];
    branchIds.value = branchLocked.value ? ids.filter((id) => branches.value.some((b) => b.id === id)) : ids;
    linkedEmployee.value = resUser.data.data.employee ?? null;
    roles.value = res.data.data.roles;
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
  role.value = null;
  branchIds.value = [];
  linkedEmployee.value = null;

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
        role_id: role.value,
        branch_ids: branchIds.value,
      };

      await axiosInstance.put(`/user/${props.userId}`, userData);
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
