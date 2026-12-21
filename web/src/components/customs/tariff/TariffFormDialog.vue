<template>
  <FormDrawer v-model="isDialogVisible" persistent max-width="760">
    <DialogCloseBtn v-if="!pending" @click="isDialogVisible = false" />
    <VCard
      :title="isEdit ? t.t('dialogs.tariff.edit_title', 'Edit Tariff') : t.t('dialogs.tariff.create_title', 'Create Tariff')"
      :loading="loading"
    >
      <VCardText>
        <VForm ref="form" lazy-validation>
          <VRow>
            <VCol cols="12" sm="6">
              <VTextField v-model="data.name" :rules="[requiredValidator]" :label="t.t('common.name', 'Name')" />
            </VCol>
            <VCol cols="12" sm="6">
              <VSelect
                v-model="data.customer_type"
                :items="waterOptions('customerType', data.customer_type)"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.tariff.customer_type', 'Customer Type')"
              />
            </VCol>
            <VCol cols="12" sm="4">
              <VTextField
                v-model.number="data.meter_rent"
                type="number"
                min="0"
                suffix="៛"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.tariff.meter_rent', 'Meter Rent / month')"
              />
            </VCol>
            <VCol cols="12" sm="4">
              <AppDateTimePicker
                v-model="data.effective_from"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.tariff.effective_from', 'Effective From')"
                floating-label
                :config="{ dateFormat: 'Y-m-d' }"
              />
            </VCol>
            <VCol cols="12" sm="4">
              <AppDateTimePicker v-model="data.effective_to" clearable :label="t.t('dialogs.tariff.effective_to', 'Effective To')" clear-icon="mdi-close" floating-label :config="{ dateFormat: 'Y-m-d' }" />
            </VCol>
          </VRow>

          <!-- 👉 Where it applies (each empty = all) -->
          <div class="mt-6 mb-2">
            <h6 class="text-h6">{{ t.t('dialogs.tariff.applies_to', 'Applies To') }}</h6>
            <small class="text-medium-emphasis">
              {{ t.t('dialogs.tariff.applies_hint', 'Leave empty to apply everywhere. Invoices use the most specific matching tariff: zone, then branch, then meter size.') }}
            </small>
          </div>
          <VRow>
            <VCol cols="12" sm="6">
              <BranchSelect
                v-model="data.branch_id"
                :hint="t.t('dialogs.tariff.branch_hint', 'Empty = all branches')"
                @update:model-value="onBranchChange"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VAutocomplete
                v-model="data.zone_ids"
                :items="zoneOptions"
                item-title="title"
                item-value="id"
                multiple
                chips
                closable-chips
                clearable
                clear-icon="mdi-close"
                :label="t.t('dialogs.tariff.zones', 'Zones')"
                :hint="t.t('dialogs.tariff.zones_hint', 'Empty = all zones. A main zone covers its sub-zones')"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VSelect
                v-model="data.meter_sizes"
                :items="meterSizeOptions(data.meter_sizes)"
                multiple
                chips
                closable-chips
                clearable
                clear-icon="mdi-close"
                :label="t.t('dialogs.tariff.meter_sizes', 'Meter Sizes')"
                :hint="t.t('dialogs.tariff.meter_sizes_hint', 'Empty = all sizes. Pick or type a size, e.g. 15mm')"
                persistent-hint
              />
            </VCol>
          </VRow>

          <!-- 👉 Price blocks -->
          <div class="d-flex align-center justify-space-between mt-6 mb-2">
            <div>
              <h6 class="text-h6">{{ t.t('dialogs.tariff.blocks', 'Price Blocks') }}</h6>
              <small class="text-medium-emphasis">
                {{ t.t('dialogs.tariff.blocks_hint', 'Each block starts where the previous one ends; leave the last "To" empty for no limit.') }}
              </small>
            </div>
            <VBtn variant="tonal" prepend-icon="mdi-plus" @click="addBlock">
              {{ t.t('dialogs.tariff.add_block', 'Add Block') }}
            </VBtn>
          </div>

          <VRow v-for="(block, i) in data.blocks" :key="i" dense class="align-center">
            <VCol cols="4" sm="3">
              <VTextField
                v-model.number="block.from_m3"
                type="number"
                min="0"
                suffix="m³"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.tariff.from_m3', 'From')"
              />
            </VCol>
            <VCol cols="4" sm="3">
              <VTextField
                v-model="block.to_m3"
                type="number"
                min="0"
                suffix="m³"
                :placeholder="'∞'"
                :label="t.t('dialogs.tariff.to_m3', 'To')"
              />
            </VCol>
            <VCol cols="3" sm="5">
              <VTextField
                v-model.number="block.rate"
                type="number"
                min="0"
                suffix="៛/m³"
                :rules="[requiredValidator]"
                :label="t.t('dialogs.tariff.rate', 'Rate')"
              />
            </VCol>
            <VCol cols="1" class="text-center">
              <VBtn v-tooltip="t.t('common.delete', 'Delete')" icon variant="text" color="error" :disabled="data.blocks.length === 1" @click="data.blocks.splice(i, 1)">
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
import { localToday } from "@/utils/today";
import { requiredValidator } from "@/@core/utils/validators";
import useSnackbar from "@/composables/useSnackbar";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { meterSizeOptions, waterOptions } from "@/utils/waterOptions";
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
const blank = () => ({
  name: "",
  customer_type: "residential",
  meter_rent: 0,
  effective_from: localToday(),
  effective_to: null,
  branch_id: null,
  zone_ids: [],
  meter_sizes: [],
  blocks: [{ from_m3: 0, to_m3: null, rate: 0 }],
});
const zones = ref([]);

// Only the zones of the chosen branch.
const zoneOptions = computed(() => zones.value.filter((z) => !data.value.branch_id || z.branch_id === data.value.branch_id));

const onBranchChange = () => {
  const allowed = new Set(zoneOptions.value.map((z) => z.id));
  data.value.zone_ids = data.value.zone_ids.filter((id) => allowed.has(id));
};
const form = ref();
const data = ref(blank());
const loading = ref(false);
const pending = ref(false);

//::::::::::::::::::::::::::::::::::::: FUNCTIONS
// A new block starts where the last one ends.
const addBlock = () => {
  const last = data.value.blocks[data.value.blocks.length - 1];
  if (last && (last.to_m3 === null || last.to_m3 === "")) last.to_m3 = (Number(last.from_m3) || 0) + 10;
  data.value.blocks.push({ from_m3: last ? Number(last.to_m3) : 0, to_m3: null, rate: last?.rate ?? 0 });
};

const onOpen = async () => {
  data.value = blank();
  form.value?.resetValidation();
  loading.value = true;
  try {
    const [zoneRes, res] = await Promise.all([
      axiosInstance.get("/zone/options"),
      isEdit.value ? axiosInstance.get(`/tariff/${props.itemId}`) : Promise.resolve(null),
    ]);
    zones.value = zoneRes.data.data;
    if (!res) return;
    const x = res.data.data;
    data.value = {
      name: x.name,
      customer_type: x.customer_type,
      meter_rent: x.meter_rent,
      effective_from: x.effective_from,
      effective_to: x.effective_to,
      branch_id: x.branch_id,
      zone_ids: x.zone_ids ?? [],
      meter_sizes: x.meter_sizes ?? [],
      blocks: x.blocks.map((b) => ({ from_m3: b.from_m3, to_m3: b.to_m3, rate: b.rate })),
    };
  } catch (error) {
    console.error("Error loading tariff:", error);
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
    const payload = {
      ...data.value,
      blocks: data.value.blocks.map((b) => ({
        from_m3: Number(b.from_m3),
        to_m3: b.to_m3 === null || b.to_m3 === "" ? null : Number(b.to_m3),
        rate: Number(b.rate),
      })),
    };
    if (isEdit.value) await axiosInstance.put(`/tariff/${props.itemId}`, payload);
    else await axiosInstance.post("/tariff", payload);
    trigger(t.t("common.saved", "Saved successfully"));
    isDialogVisible.value = false;
    await props.refetch();
  } catch (error) {
    console.error("Error saving tariff:", error);
  } finally {
    pending.value = false;
  }
};
</script>
