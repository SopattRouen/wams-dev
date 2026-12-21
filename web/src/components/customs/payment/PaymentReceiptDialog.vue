<template>
  <VDialog v-model="isDialogVisible" max-width="760" scrollable>
    <DialogCloseBtn @click="isDialogVisible = false" />
    <VCard :loading="loading">
      <!-- 👉 The paper receipt, exactly as printed -->
      <VCardText v-if="payment" class="paper-preview">
        <div class="paper-page paper-a5">
          <ReceiptPrintSheet ref="sheetRef" :payment="payment" :company="company" />
        </div>
      </VCardText>

      <VDivider />

      <VCardText class="d-flex justify-end gap-3 flex-wrap pa-5">
        <VBtn color="secondary" variant="tonal" @click="isDialogVisible = false">{{ t.t('common.close', 'Close') }}</VBtn>
        <VBtn prepend-icon="mdi-printer-outline" :disabled="!payment" @click="print">{{ t.t('common.print', 'Print') }}</VBtn>
      </VCardText>
    </VCard>
  </VDialog>
</template>

<script setup>
import ReceiptPrintSheet from "@/components/customs/payment/ReceiptPrintSheet.vue";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";
import { printElement } from "@/utils/printElement";
import { computed, nextTick, ref, watch } from "vue";

const t = useTranslateStore();

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemId: { type: [Number, String], default: null },
  // Open the print window as soon as the receipt is loaded.
  autoPrint: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);

const isDialogVisible = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const payment = ref(null);
const company = ref(null);
const loading = ref(false);
const sheetRef = ref();

const load = async () => {
  payment.value = null;
  loading.value = true;
  try {
    const res = await axiosInstance.get(`/payment/${props.itemId}`);
    payment.value = res.data.data;
    company.value = res.data.company;
    if (props.autoPrint) {
      await nextTick();
      print();
    }
  } catch (error) {
    console.error("Error loading payment:", error);
  } finally {
    loading.value = false;
  }
};

watch(isDialogVisible, (value, old) => {
  if (value && !old && props.itemId) load();
});

// A5: half a sheet is enough for a receipt.
const print = () => printElement(sheetRef.value, payment.value?.receipt_number, { pageSize: "A5", margin: "8mm" });
</script>
