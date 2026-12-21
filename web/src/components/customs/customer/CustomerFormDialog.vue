<!--
  A customer together with its connections and their meters, saved in one
  request (POST/PUT /customer with `connections`, each with an optional `meter`).
  New connections start with one meter and the customer's address ("same
  location" ticked). An existing meter is edited in place, or replaced:
  the new meter is installed and the old one marked replaced.
-->
<template>
  <FormDrawer v-model="isDialogVisible" persistent width="760">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.customer.edit_title', 'Edit Customer') : t.t('dialogs.customer.create_title', 'Create Customer')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <!-- ::::::::::::::::::::::::::::::: CUSTOMER -->
          <VRow>
            <VCol cols="12" sm="4">
              <VTextField v-model="data.customer_code" :rules="[requiredValidator]" :label="t.t('dialogs.customer.code', 'Customer Code')" placeholder="873-000420" />
            </VCol>
            <VCol cols="12" sm="4">
              <VSelect v-model="data.customer_type" :items="waterOptions('customerType', data.customer_type)" :rules="[requiredValidator]" :label="t.t('dialogs.customer.type', 'Customer Type')" />
            </VCol>
            <VCol cols="12" sm="4">
              <VSelect v-model="data.status" :items="waterOptions('customerStatus')" :rules="[requiredValidator]" :label="t.t('common.status', 'Status')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.full_name" :rules="[requiredValidator]" :label="t.t('dialogs.customer.full_name', 'Full Name (Khmer)')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.full_name_en" :label="t.t('dialogs.customer.full_name_en', 'Full Name (English)')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.phone" :label="t.t('dialogs.customer.phone', 'Phone')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.national_id" :label="t.t('dialogs.customer.national_id', 'National ID')" />
            </VCol>
            <!-- Home branch (hidden for a user tied to one branch: theirs). -->
            <VCol v-if="!branchLocked" cols="12" sm="6">
              <BranchSelect v-model="data.branch_id" required />
            </VCol>
            <VCol cols="12" class="pb-0">
              <h6 class="text-h6">{{ t.t('address.title', 'Address') }}</h6>
            </VCol>
            <VCol cols="12">
              <AddressFields v-model="data" />
            </VCol>
          </VRow>

          <!-- ::::::::::::::::::::::::::::::: CONNECTIONS & METERS -->
          <template v-if="canCreateConnection || canEditConnection">
            <template v-for="(c, i) in connections" :key="c._key">
              <VDivider class="my-6" />
              <fieldset :disabled="!canWriteConnection(c)" class="plain-fieldset">
                <VRow>
                  <VCol cols="12" class="pb-0 d-flex align-center justify-space-between">
                    <h6 class="text-h6">
                      {{ t.t('dialogs.customer.connection', 'Connection') }}
                      <span v-if="connections.length > 1">{{ i + 1 }}</span>
                    </h6>
                    <VBtn v-if="!c.id" v-tooltip="t.t('common.remove', 'Remove')" icon size="small" variant="text" color="error" @click="connections.splice(i, 1)">
                      <VIcon icon="mdi-trash-can-outline" />
                    </VBtn>
                  </VCol>
                  <VCol cols="12" sm="6">
                    <VTextField v-model="c.location_code" :rules="[requiredValidator]" :label="t.t('dialogs.connection.location_code', 'Location Code')" placeholder="DIII-0232" />
                  </VCol>
                  <VCol cols="12" sm="6">
                    <VAutocomplete v-model="c.zone_id" :items="zonesFor(c)" item-title="title" item-value="id" :rules="[requiredValidator]" :label="t.t('dialogs.connection.zone', 'Zone')" />
                  </VCol>
                  <VCol cols="12" sm="6">
                    <VAutocomplete
                      v-model="c.tariff_id"
                      :items="tariffs"
                      :item-title="(x) => `${x.name} (${waterLabel('customerType', x.customer_type)})`"
                      item-value="id"
                      clearable
                      clear-icon="mdi-close"
                      :label="t.t('dialogs.connection.tariff_override', 'Tariff (override)')"
                      :hint="t.t('dialogs.connection.tariff_auto_hint', 'Empty = automatic, by customer type, branch, zone and meter size')"
                    />
                  </VCol>
                  <VCol cols="12" sm="3">
                    <AppDateTimePicker v-model="c.connection_date" :label="t.t('dialogs.connection.connection_date', 'Connection Date')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
                  </VCol>
                  <VCol cols="12" sm="3">
                    <VSelect v-model="c.status" :items="waterOptions('customerStatus')" :rules="[requiredValidator]" :label="t.t('common.status', 'Status')" />
                  </VCol>
                  <VCol cols="12" class="py-0">
                    <VCheckbox v-model="c.sameAddress" density="compact" hide-details :label="t.t('dialogs.customer.same_address', 'Same location as customer address')" />
                  </VCol>
                  <template v-if="!c.sameAddress">
                    <VCol cols="12">
                      <AddressFields :model-value="c" @update:model-value="Object.assign(c, $event)" />
                    </VCol>
                    <VCol cols="12" sm="6">
                      <VTextField v-model="c.latitude" type="number" step="any" :label="t.t('dialogs.connection.latitude', 'Latitude')" />
                    </VCol>
                    <VCol cols="12" sm="6">
                      <VTextField v-model="c.longitude" type="number" step="any" :label="t.t('dialogs.connection.longitude', 'Longitude')" />
                    </VCol>
                  </template>

                  <!-- Meter -->
                  <VCol cols="12" class="pb-0 pt-6 d-flex align-center justify-space-between flex-wrap gap-2">
                    <h6 class="text-h6">{{ t.t('dialogs.customer.meter', 'Meter') }}</h6>
                    <div class="d-flex gap-2">
                      <VBtn v-if="c.meter?.id && canCreateMeter" size="small" variant="text" prepend-icon="mdi-swap-horizontal" @click="replaceMeter(c)">
                        {{ t.t('dialogs.customer.replace_meter', 'Replace meter') }}
                      </VBtn>
                      <VBtn v-if="c.replacing" size="small" variant="text" color="secondary" @click="cancelReplace(c)">
                        {{ t.t('common.cancel', 'Cancel') }}
                      </VBtn>
                      <VBtn v-if="!c.meter && canCreateMeter" size="small" variant="text" prepend-icon="mdi-plus" @click="c.meter = blankMeter()">
                        {{ t.t('dialogs.customer.add_meter', 'Add meter') }}
                      </VBtn>
                      <VBtn v-if="c.meter && !c.meter.id && !c.replacing" v-tooltip="t.t('common.remove', 'Remove')" icon size="small" variant="text" color="error" @click="c.meter = null">
                        <VIcon icon="mdi-close" />
                      </VBtn>
                    </div>
                  </VCol>
                  <VCol v-if="c.replacing" cols="12" class="pb-0">
                    <VAlert type="info" variant="tonal" density="compact">
                      {{ t.t('dialogs.customer.replace_hint', 'The current meter will be marked replaced:') }} <strong>{{ c.replacing.meter_number }}</strong>
                    </VAlert>
                  </VCol>
                  <VCol v-if="!c.meter" cols="12">
                    <span class="text-body-2 text-medium-emphasis">{{ t.t('dialogs.customer.no_meter', 'No meter installed.') }}</span>
                  </VCol>
                  <template v-else>
                    <VCol cols="12" sm="6">
                      <VTextField v-model="c.meter.meter_number" :disabled="!canWriteMeter(c.meter)" :rules="[requiredValidator]" :label="t.t('dialogs.meter.meter_number', 'Meter Number')" />
                    </VCol>
                    <VCol cols="12" sm="6">
                      <VSelect v-model="c.meter.meter_size" :disabled="!canWriteMeter(c.meter)" :items="meterSizeOptions(c.meter.meter_size)" :rules="[requiredValidator]" :label="t.t('dialogs.meter.meter_size', 'Meter Size')" />
                    </VCol>
                    <VCol cols="12" sm="4">
                      <VTextField v-model.number="c.meter.initial_reading" :disabled="!canWriteMeter(c.meter)" type="number" min="0" suffix="m³" :rules="[requiredValidator]" :label="t.t('dialogs.meter.initial_reading', 'Initial Reading')" />
                    </VCol>
                    <VCol cols="12" sm="4">
                      <AppDateTimePicker v-model="c.meter.installed_at" :disabled="!canWriteMeter(c.meter)" :label="t.t('dialogs.meter.installed_at', 'Installed At')" floating-label :config="{ dateFormat: 'Y-m-d' }" />
                    </VCol>
                    <VCol cols="12" sm="4">
                      <VSelect v-model="c.meter.status" :disabled="!canWriteMeter(c.meter)" :items="waterOptions('meterStatus')" :rules="[requiredValidator]" :label="t.t('common.status', 'Status')" />
                    </VCol>
                  </template>
                </VRow>
              </fieldset>
            </template>

            <VDivider class="my-6" />
            <div class="d-flex align-center justify-space-between">
              <span v-if="!connections.length" class="text-body-2 text-medium-emphasis">
                {{ t.t('dialogs.customer.no_connections', 'No connection yet.') }}
              </span>
              <VBtn v-if="canCreateConnection" class="ms-auto" variant="tonal" prepend-icon="mdi-plus" @click="addConnection">
                {{ t.t('pages.customers.add_connection', 'Add Connection') }}
              </VBtn>
            </div>
          </template>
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
import AddressFields from "@/components/customs/address/AddressFields.vue";
import BranchSelect from "@/components/customs/branch/BranchSelect.vue";
import { useBranches } from "@/composables/useBranches";
import { ADDRESS_KEYS, blankAddress, pickAddress } from "@/utils/address";
import axiosInstance from "@/utils/axiosInstance";
import { hasPermission } from "@/utils/hasPermission";
import { localToday } from "@/utils/today";
import { meterSizeOptions, waterLabel, waterOptions } from "@/utils/waterOptions";
import { computed, ref, watch } from "vue";

const t = useTranslateStore();
const { trigger } = useSnackbar();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  // Open an existing customer with a new, blank connection added.
  addConnection: { type: Boolean, default: false },
  refetch: { type: Function, default: () => {} },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});
const isEdit = computed(() => !!props.itemId);

//::::::::::::::::::::::::::::::::::::: PERMISSIONS
const canCreateConnection = computed(() => hasPermission("create-connections"));
const canEditConnection = computed(() => hasPermission("edit-connections"));
const canCreateMeter = computed(() => hasPermission("create-meters"));
const canEditMeter = computed(() => hasPermission("edit-meters"));
const canWriteConnection = (c) => (c.id ? canEditConnection.value : canCreateConnection.value);
const canWriteMeter = (m) => (m.id ? canEditMeter.value : canCreateMeter.value);

//::::::::::::::::::::::::::::::::::::: STATES
const FIELDS = ["branch_id", "customer_code", "full_name", "full_name_en", "customer_type", "national_id", "phone", "status"];
const CONNECTION_FIELDS = ["location_code", "zone_id", "tariff_id", "latitude", "longitude", "connection_date", "status"];
const METER_FIELDS = ["meter_number", "meter_size", "initial_reading", "installed_at", "status"];

const { current: currentBranch, locked: branchLocked } = useBranches();

const blank = () => ({
  branch_id: currentBranch.value ?? null,
  customer_code: "", full_name: "", full_name_en: "", customer_type: "residential", national_id: "",
  phone: "", status: "active", ...blankAddress(),
});

let keySeq = 0;
const blankMeter = () => ({ id: null, meter_number: "", meter_size: "15mm", initial_reading: 0, installed_at: localToday(), status: "active" });
const blankConnection = () => ({
  _key: ++keySeq, id: null, location_code: "", zone_id: branchZones.value.length === 1 ? branchZones.value[0].id : null, tariff_id: null,
  latitude: null, longitude: null, connection_date: localToday(), status: "active", ...blankAddress(),
  sameAddress: true, meter: canCreateMeter.value ? blankMeter() : null, replacing: null,
});

const form = ref();
const data = ref(blank());

// The zones of the customer's branch (all when none picked yet); a
// connection keeps its own zone in the list even when it is elsewhere.
const branchZones = computed(() => (data.value.branch_id ? zones.value.filter((z) => z.branch_id === data.value.branch_id) : zones.value));
const zonesFor = (c) => (c.zone_id && !branchZones.value.some((z) => z.id === c.zone_id)
  ? [...branchZones.value, ...zones.value.filter((z) => z.id === c.zone_id)]
  : branchZones.value);

// Branch changed: new connections drop a zone of another branch.
watch(
  () => data.value.branch_id,
  () => {
    const ids = new Set(branchZones.value.map((z) => z.id));
    connections.value.forEach((c) => {
      if (!c.id && c.zone_id && !ids.has(c.zone_id)) c.zone_id = branchZones.value.length === 1 ? branchZones.value[0].id : null;
    });
  },
);
const connections = ref([]);
const zones = ref([]);
const tariffs = ref([]);
const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: CONNECTIONS
const addConnection = () => connections.value.push(blankConnection());

const replaceMeter = (c) => {
  c.replacing = c.meter;
  c.meter = blankMeter();
};

const cancelReplace = (c) => {
  c.meter = c.replacing;
  c.replacing = null;
};

const fromConnection = (c, customer) => ({
  _key: ++keySeq,
  id: c.id,
  ...Object.fromEntries(CONNECTION_FIELDS.map((f) => [f, c[f] ?? null])),
  ...pickAddress(c),
  // Unticked when the connection has its own place, unlike the customer's.
  sameAddress: !c.province_id || ADDRESS_KEYS.every((k) => (c[k] ?? "") === (customer[k] ?? "")),
  meter: c.active_meter ? { id: c.active_meter.id, ...Object.fromEntries(METER_FIELDS.map((f) => [f, c.active_meter[f] ?? null])) } : null,
  replacing: null,
});

// Only the rows (and meters) the user may write are sent.
const connectionsPayload = () => {
  const customerAddress = pickAddress(data.value);

  return connections.value.filter(canWriteConnection).map((c) => {
    const row = {
      id: c.id || undefined,
      ...Object.fromEntries(CONNECTION_FIELDS.map((f) => [f, c[f] === "" ? null : c[f]])),
      ...(c.sameAddress ? customerAddress : pickAddress(c)),
    };
    if (c.meter && canWriteMeter(c.meter)) {
      row.meter = { id: c.meter.id || undefined, ...Object.fromEntries(METER_FIELDS.map((f) => [f, c.meter[f] === "" ? null : c.meter[f]])) };
    }

    return row;
  });
};

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
const onOpen = async () => {
  data.value = blank();
  connections.value = [];
  form.value?.resetValidation();
  loading.value = true;
  try {
    const requests = [axiosInstance.get("/zone/options"), axiosInstance.get("/tariff/options")];
    if (isEdit.value) requests.push(axiosInstance.get(`/customer/${props.itemId}`));
    const [zoneRes, tariffRes, itemRes] = await Promise.all(requests);
    zones.value = zoneRes.data.data;
    tariffs.value = tariffRes.data.data;

    if (itemRes) {
      const x = itemRes.data.data;
      data.value = { ...Object.fromEntries(FIELDS.map((f) => [f, x[f] ?? (f === "branch_id" ? null : "")])), ...pickAddress(x) };
      connections.value = (x.connections || []).map((c) => fromConnection(c, x));
      if (props.addConnection && canCreateConnection.value) addConnection();
    } else if (canCreateConnection.value) {
      // A new customer starts with one connection and its meter.
      addConnection();
    }
  } catch (error) {
    console.error("Error loading customer:", error);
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
    const payload = { ...data.value, connections: connectionsPayload() };
    if (isEdit.value) await axiosInstance.put(`/customer/${props.itemId}`, payload);
    else await axiosInstance.post("/customer", payload);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving customer:", error);
  } finally {
    pending.value = false;
  }
};
</script>

<style scoped>
.plain-fieldset {
  border: 0;
  margin: 0;
  padding: 0;
  min-inline-size: 0;
}
</style>
