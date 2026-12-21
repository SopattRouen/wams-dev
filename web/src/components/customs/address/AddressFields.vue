<!--
  An address: house number and street typed, then province → district →
  commune → village picked from Cambodia's list (/address/*). Each select
  loads the places of the one above it and is cleared when that changes.
  v-model: the form's data object; only the address keys are written:
  house_no, street, province_id, district_id, commune_id, village_id.
-->
<template>
  <VRow>
    <VCol cols="12" sm="6">
      <VTextField
        :model-value="modelValue.house_no"
        :label="t.t('address.house_no', 'House No.')"
        @update:model-value="set({ house_no: $event })"
      />
    </VCol>
    <VCol cols="12" sm="6">
      <VTextField
        :model-value="modelValue.street"
        :label="t.t('address.street', 'Street')"
        @update:model-value="set({ street: $event })"
      />
    </VCol>
    <VCol v-for="level in LEVELS" :key="level.key" cols="12" sm="6">
      <VAutocomplete
        :model-value="modelValue[level.key]"
        :items="items[level.list]"
        :item-title="title"
        item-value="id"
        :loading="loading[level.list]"
        :disabled="level.parent && !modelValue[level.parent]"
        :rules="required && level.key === 'province_id' ? [requiredValidator] : []"
        clearable
        clear-icon="mdi-close"
        :label="t.t(`address.${level.list}`, level.label)"
        :no-data-text="t.t('common.no_data', 'No data')"
        @update:model-value="pick(level, $event)"
      />
    </VCol>
  </VRow>
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { computed, reactive, watch } from "vue";

const props = defineProps({
  modelValue: { type: Object, required: true },
  // Province required (the rest can stay empty).
  required: { type: Boolean, default: false },
});
// line: the address as one line, built like the API's HasAddress (live, so a
// preview can show it before saving).
const emit = defineEmits(["update:modelValue", "line"]);

const t = useTranslateStore();

const LEVELS = [
  { key: "province_id", list: "provinces", parent: null, label: "Province / Capital" },
  { key: "district_id", list: "districts", parent: "province_id", label: "District / Khan" },
  { key: "commune_id", list: "communes", parent: "district_id", label: "Commune / Sangkat" },
  { key: "village_id", list: "villages", parent: "commune_id", label: "Village" },
];

const items = reactive({ provinces: [], districts: [], communes: [], villages: [] });
const loading = reactive({});

// Khmer: as printed (ស្រុកកោះញែក); English: the English name.
const title = (x) => (t.locale === "en" ? x.name_en || x.name_kh : `${x.type}${x.name_kh}`);

const set = (changes) => emit("update:modelValue", { ...props.modelValue, ...changes });

// Picking a place clears the ones below it.
const pick = (level, id) => {
  const changes = { [level.key]: id ?? null };
  const below = LEVELS.slice(LEVELS.indexOf(level) + 1);
  below.forEach((l) => (changes[l.key] = null));
  set(changes);
};

// The places of one level (cached: the list never changes).
const cache = new Map();
const load = async (list, param, parentId) => {
  if (param && !parentId) {
    items[list] = [];
    return;
  }
  const url = param ? `/address/${list}?${param}=${parentId}` : `/address/${list}`;
  if (!cache.has(url)) cache.set(url, axiosInstance.get(url).then((r) => r.data.data || []));
  loading[list] = true;
  try {
    items[list] = await cache.get(url);
  } catch (error) {
    cache.delete(url);
    console.error("Error loading address list:", error);
  } finally {
    loading[list] = false;
  }
};

load("provinces");
watch(() => props.modelValue.province_id, (id) => load("districts", "province_id", id), { immediate: true });
watch(() => props.modelValue.district_id, (id) => load("communes", "district_id", id), { immediate: true });
watch(() => props.modelValue.commune_id, (id) => load("villages", "commune_id", id), { immediate: true });

const line = computed(() => {
  const m = props.modelValue;
  const name = (list, id) => {
    const x = id ? items[list].find((p) => p.id === id) : null;

    return x ? `${x.type}${x.name_kh}` : null;
  };

  return [
    m.house_no ? `ផ្ទះលេខ${String(m.house_no).trim()}` : null,
    m.street ? `ផ្លូវ${String(m.street).trim()}` : null,
    name("villages", m.village_id),
    name("communes", m.commune_id),
    name("districts", m.district_id),
    name("provinces", m.province_id),
  ].filter(Boolean).join(" ");
});
watch(line, (value) => emit("line", value), { immediate: true });
</script>
