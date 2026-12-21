<template>
  <VBtn
    v-tooltip="store.t('common.language', 'Language')"
    icon
    variant="text"
    color="medium-emphasis"
    density="comfortable"
    rounded="lg"
  >
    <!-- Trigger Flag / Fallback Icon -->
    <div class="d-flex align-center justify-center flag-wrapper">
      <img
        v-if="currentFlag"
        :src="`${fileUrl}${currentFlag}`"
        :alt="store.locale"
        class="flag-img"
        @error="handleImgError"
      />
      <VIcon v-else icon="mdi-translate" size="22" />
    </div>

    <!-- Dropdown Menu -->
    <VMenu activator="parent" location="bottom end" offset="8px">
      <VList density="comfortable" class="pa-1 rounded-lg">
        <VListItem
          v-for="(lang, key) in store.translates"
          :key="key"
          :active="store.locale === key"
          active-color="primary"
          rounded="lg"
          class="mb-0.5"
          @click="changeLang(key)"
        >
          <template #prepend>
            <div class="d-flex align-center justify-center me-2 flag-wrapper">
              <img
                v-if="lang.flag && !brokenFlags[key]"
                :src="`${fileUrl}${lang.flag}`"
                :alt="lang.title || key"
                class="flag-img"
                @error="brokenFlags[key] = true"
              />
              <VIcon
                v-else
                icon="mdi-translate"
                size="18"
                class="text-medium-emphasis"
              />
            </div>
          </template>

          <VListItemTitle class="text-body-2 font-weight-medium">
            {{ lang.title || key }}
          </VListItemTitle>
        </VListItem>
      </VList>
    </VMenu>
  </VBtn>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import { useLocale } from "vuetify";
import { useTranslateStore } from "@/stores/translate";

const store = useTranslateStore();
const fileUrl = import.meta.env.VITE_FILE_URL || "";

// Vuetify's own built-in UI strings (noDataText, pagination labels, etc.)
// have a separate locale mechanism from this app's t.t() system — keep it
// in sync whenever the user switches language here.
const vuetifyLocale = useLocale();
watch(() => store.locale, (lang) => {
  vuetifyLocale.current.value = lang;
}, { immediate: true });

const mainImgBroken = ref(false);
const brokenFlags = reactive({});

const currentFlag = computed(() => {
  if (mainImgBroken.value) return null;
  return store.translates?.[store.locale]?.flag || null;
});

const handleImgError = () => {
  mainImgBroken.value = true;
};

const changeLang = (lang) => {
  mainImgBroken.value = false;
  store.setLang(lang);
};
</script>

<style scoped>
.flag-wrapper {
  inline-size: 24px;
  block-size: 24px;
}

.flag-img {
  inline-size: 24px;
  block-size: 16px;
  object-fit: cover;
  border-radius: 2px;
}
</style>
