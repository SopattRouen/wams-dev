<template>
  <VAutocomplete
    v-model="model"
    :items="items"
    :loading="loading"
    :label="label"
    :rules="rules"
    :disabled="disabled"
    :item-title="itemTitle"
    item-value="id"
    no-filter
    clearable
    clear-icon="mdi-close"
    :no-data-text="t.t('common.no_data', 'No data')"
    @update:search="onSearch"
    @update:model-value="onSelect"
  />
</template>

<script setup>
// Search-as-you-type select backed by an /options endpoint
// (e.g. /customer/options?keyword=…). Extra filters go in `params`
// (e.g. { customer_id: 5 }); the list reloads when they change.
import axiosInstance from "@/utils/axiosInstance";
import { useTranslateStore } from "@/stores/translate";
import { computed, onMounted, ref, watch } from "vue";

const t = useTranslateStore();

const props = defineProps({
  modelValue: { type: [Number, String], default: null },
  url: { type: String, required: true },
  label: { type: String, default: "" },
  params: { type: Object, default: () => ({}) },
  rules: { type: Array, default: () => [] },
  disabled: { type: Boolean, default: false },
  itemTitle: { type: String, default: "title" },
});

const emit = defineEmits(["update:modelValue", "selected"]);

const model = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value ?? null),
});

const items = ref([]);
const loading = ref(false);
let timer;

const load = async (keyword = "") => {
  loading.value = true;
  try {
    const params = new URLSearchParams();
    Object.entries(props.params).forEach(([k, v]) => {
      if (v !== null && v !== undefined && v !== "") params.append(k, v);
    });
    if (keyword) params.append("keyword", keyword);
    if (props.modelValue) params.append("id", props.modelValue);
    const res = await axiosInstance.get(`${props.url}?${params.toString()}`);
    items.value = res.data.data;
  } catch (error) {
    console.error(`Error loading ${props.url}:`, error);
  } finally {
    loading.value = false;
  }
};

const onSearch = (keyword) => {
  // Vuetify sets the search text to the selected title — don't search for it.
  const selected = items.value.find((i) => i.id === props.modelValue);
  if (selected && selected[props.itemTitle] === keyword) return;
  clearTimeout(timer);
  timer = setTimeout(() => load(keyword || ""), 350);
};

const onSelect = (id) => {
  emit("selected", items.value.find((i) => i.id === id) ?? null);
};

watch(() => JSON.stringify(props.params), () => load());
watch(() => props.modelValue, (value) => {
  if (value && !items.value.some((i) => i.id === value)) load();
});

onMounted(() => load());
</script>
