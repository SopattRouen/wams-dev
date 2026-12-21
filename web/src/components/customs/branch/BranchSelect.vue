<template>
  <!-- Users tied to one branch never pick: the API fills their branch in. -->
  <!-- multiple: several branches (first = home); a user of several branches still picks among theirs. -->
  <VAutocomplete
    v-if="!locked || (multiple && branches.length > 1)"
    :model-value="modelValue"
    :items="branches"
    item-title="title"
    item-value="id"
    :multiple="multiple"
    :chips="multiple"
    :closable-chips="multiple"
    :rules="required ? [multiple ? (v) => !!v?.length || requiredValidator(null) : requiredValidator] : []"
    :clearable="!required"
    clear-icon="mdi-close"
    :label="label || t.t('common.branch', 'Branch')"
    :hint="hint"
    :persistent-hint="!!hint"
    v-bind="$attrs"
    @update:model-value="emit('update:modelValue', $event)"
  />
</template>

<script setup>
import { requiredValidator } from "@/@core/utils/validators";
import { useBranches } from "@/composables/useBranches";
import { useTranslateStore } from "@/stores/translate";
import { onMounted } from "vue";

defineOptions({ inheritAttrs: false });

defineProps({
  modelValue: { type: [Number, String, Array], default: null },
  multiple: { type: Boolean, default: false },
  required: { type: Boolean, default: false },
  label: { type: String, default: "" },
  hint: { type: String, default: "" },
});

const emit = defineEmits(["update:modelValue"]);

const t = useTranslateStore();
const { branches, locked, load } = useBranches();

onMounted(() => load());
</script>
