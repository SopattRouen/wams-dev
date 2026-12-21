<template>
  <VDialog v-model="isDialogVisible" persistent class="v-dialog-xl">
    <DialogCloseBtn
      @click="isDialogVisible = !isDialogVisible"
      v-if="!pending"
    />
    <VCard :title="t.t('dialogs.activity_detail.title', 'Detail')" :loading="loading">
      <VCardText>
        <pre>{{ formattedData }}</pre>
      </VCardText>
    </VCard>
  </VDialog>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useTranslateStore } from "@/stores/translate";

const t = useTranslateStore();

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  refetch: {
    type: Function,
    default: () => {},
  },
  initId: {
    type: Number,
    default: 0,
  },
  initData: {
    type: [Object, String, Array],
    default: null,
  },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: value => emit("update:modelValue", value),
});

watch(isDialogVisible, (n, o) => {
  if (n && !o) setup();
});

const loading = ref(false);
const pending = ref(false);

const tryParse = value => {
  if (typeof value !== "string") return value;
  try {
    return JSON.parse(value);
  } catch {
    return value;
  }
};

const deepNormalize = value => {
  value = tryParse(value);

  if (Array.isArray(value)) {
    return value.map(deepNormalize);
  }

  if (value !== null && typeof value === "object") {
    const hidden = ["password", "access_token", "refresh_token", "token"];
    return Object.fromEntries(
      Object.entries(value)
        .filter(([k]) => !hidden.includes(k))
        .map(([k, v]) => [k, deepNormalize(v)])
    );
  }

  return value;
};

const formattedData = computed(() => {
  if (!props.initData) return "";
  return JSON.stringify(deepNormalize(props.initData), null, 2);
});

const setup = async () => {
  loading.value = true;
  try {
  } finally {
    loading.value = false;
  }
};
</script>
