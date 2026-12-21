<template>
  <!-- ═══════════════════════════════════════════ WELCOME BANNER ═══════════════════════════════════════════ -->
  <VCard class="mb-4 position-relative overflow-hidden">
    <div
      class="position-absolute"
      style="
        inset: 0;
      "
    />
    <VCardText
      class="position-relative d-flex align-center justify-space-between flex-wrap gap-4 pa-6"
    >
      <div class="d-flex align-center gap-4">
        <VAvatar size="64" color="primary" variant="tonal" rounded="lg">
          <VIcon icon="mdi-water-outline" size="34" />
        </VAvatar>
        <div>
          <div class="text-h5 font-weight-bold">
            {{ greeting }}, {{ userName }}
          </div>
          <div class="text-xs text-medium-emphasis mt-1">{{ todayLabel }}</div>
        </div>
      </div>

      <div class="d-flex align-center gap-2 flex-wrap">
        <VChip
          v-if="activeDepartmentName"
          color="primary"
          variant="tonal"
          prepend-icon="mdi-office-building-outline"
        >
          {{ activeDepartmentName }}
        </VChip>
      </div>
    </VCardText>
  </VCard>

  <!-- ═══════════════════════════════════════════ QUICK ACCESS ═══════════════════════════════════════════ -->
  <div class="d-flex align-center justify-space-between mb-2">
    <div class="text-xs font-bold uppercase tracking-widest text-medium-emphasis">{{ t.t('pages.home.quick_access', 'Quick Access') }}</div>

    <VMenu v-model="customizeOpen" :close-on-content-click="false" location="bottom end">
      <template #activator="{ props: menuProps }">
        <VBtn size="small" variant="tonal" color="secondary" v-bind="menuProps">
          <VIcon start icon="mdi-tune" size="14" />{{ t.t('pages.home.customize', 'Customize') }}
        </VBtn>
      </template>
      <VCard min-width="320" max-width="360" elevation="8">
        <VCardText class="pa-3">
          <div class="text-xs font-semibold mb-3 text-medium-emphasis uppercase tracking-wide">
            {{ t.t('pages.home.customize_hint', 'Show / Hide · Drag to Reorder · Color') }}
          </div>
          <div class="d-flex flex-column gap-1" style="max-height: 360px; overflow-y: auto">
            <div
              v-for="item in allShortcutsWithMeta"
              :key="item.key"
              class="d-flex align-center gap-2 pa-2 rounded cursor-grab select-none"
              draggable="true"
              @dragstart="onDragStart(item.key)"
              @dragover.prevent="onDragOver(item.key)"
              @dragend="onDragEnd"
            >
              <VIcon icon="mdi-drag-vertical" size="14" color="disabled" class="shrink-0" />
              <VIcon
                :icon="item.hidden ? 'mdi-checkbox-blank-outline' : 'mdi-checkbox-marked-outline'"
                :color="item.hidden ? 'default' : 'success'"
                size="18"
                class="shrink-0 cursor-pointer"
                @click.stop="toggleHidden(item.key)"
              />
              <VIcon :icon="item.icon" size="16" :color="item.color" class="shrink-0" />
              <span class="text-sm flex-1 text-truncate">{{ t.t(item.label) }}</span>
              <VMenu :close-on-content-click="false" location="bottom end">
                <template #activator="{ props: colorProps }">
                  <div
                    v-bind="colorProps"
                    class="rounded-circle cursor-pointer shrink-0"
                    style="width: 16px; height: 16px"
                    :style="{ background: `rgb(var(--v-theme-${item.color}))` }"
                  />
                </template>
                <VCard class="pa-2 d-flex gap-2" elevation="8">
                  <div
                    v-for="c in COLOR_OPTIONS"
                    :key="c"
                    class="rounded-circle cursor-pointer"
                    style="width: 20px; height: 20px"
                    :style="{ background: `rgb(var(--v-theme-${c}))` }"
                    @click="setColor(item.key, c)"
                  />
                </VCard>
              </VMenu>
            </div>
          </div>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-2">
          <VBtn size="small" variant="text" @click="resetCustomization">{{ t.t('common.reset', 'Reset') }}</VBtn>
        </VCardActions>
      </VCard>
    </VMenu>
  </div>

  <VRow dense>
    <VCol
      v-for="item in visibleShortcuts"
      :key="item.key"
      cols="6"
      sm="4"
      md="3"
      lg="2"
    >
      <VCard
        class="h-100 cursor-pointer shortcut-card"
        @click="router.push(item.to)"
      >
        <VCardText
          class="d-flex flex-column align-center text-center pa-4 gap-2"
        >
          <VAvatar :color="item.hasCustomColor ? item.color : undefined" :variant="item.hasCustomColor ? 'flat' : undefined" size="42">
            <VIcon :icon="item.icon" size="22" :color="item.hasCustomColor ? 'white' : undefined" :class="{ 'wams-icon-grey': !item.hasCustomColor }" />
          </VAvatar>
          <span class="text-sm font-weight-medium">{{ t.t(item.label) }}</span>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>

  <div
    v-if="visibleShortcuts.length === 0"
    class="text-sm text-medium-emphasis text-center py-10"
  >
    {{ t.t('pages.home.no_shortcuts', 'No shortcuts available yet — ask your administrator to grant module permissions.') }}
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import { useTranslateStore } from "@/stores/translate";

const router = useRouter();
const authStore = useAuthStore();
const t = useTranslateStore()

const userName = computed(() => authStore.user?.name ?? t.t('pages.home.guest_fallback', 'there'));

const greeting = computed(() => {
  const hour = new Date().getHours();
  if (hour < 12) return t.t('pages.home.greeting_morning', 'Good morning');
  if (hour < 18) return t.t('pages.home.greeting_afternoon', 'Good afternoon');
  return t.t('pages.home.greeting_evening', 'Good evening');
});

const todayLabel = computed(() =>
  new Date().toLocaleDateString(undefined, {
    weekday: "long",
    year: "numeric",
    month: "long",
    day: "numeric",
  }),
);

const departments = computed(() => authStore.user?.departments ?? []);
const activeDepartmentName = computed(
  () =>
    departments.value.find((d) => d.id === authStore.user?.active_department_id)
      ?.name ?? null,
);

// Quick Access is derived straight from the server-driven sidebar nav (authStore.navigator)
// instead of a hand-maintained list — it stays in sync automatically with whatever
// modules/permissions the backend actually exposes for this user. Order/visibility/color
// are then personal, per-browser overrides layered on top and persisted to localStorage.
const DEFAULT_COLORS = ["secondary"];
const COLOR_OPTIONS = ["primary", "secondary", "success", "info", "warning", "error"];

const QA_ORDER_KEY = "home-quick-access-order";
const QA_HIDDEN_KEY = "home-quick-access-hidden";
const QA_COLORS_KEY = "home-quick-access-colors";

const loadOrder = () => {
  try {
    const saved = localStorage.getItem(QA_ORDER_KEY);
    if (saved) return JSON.parse(saved);
  } catch {}
  return [];
};
const loadHidden = () => {
  try {
    const saved = localStorage.getItem(QA_HIDDEN_KEY);
    if (saved) return new Set(JSON.parse(saved));
  } catch {}
  return new Set();
};
const loadColors = () => {
  try {
    const saved = localStorage.getItem(QA_COLORS_KEY);
    if (saved) return JSON.parse(saved);
  } catch {}
  return {};
};

const qaOrder = ref(loadOrder());
const qaHidden = ref(loadHidden());
const qaColors = ref(loadColors());

const saveOrder = () => localStorage.setItem(QA_ORDER_KEY, JSON.stringify(qaOrder.value));
const saveHidden = () => localStorage.setItem(QA_HIDDEN_KEY, JSON.stringify([...qaHidden.value]));
const saveColors = () => localStorage.setItem(QA_COLORS_KEY, JSON.stringify(qaColors.value));

// Raw items straight from the nav tree, keyed by route name (stable across reloads/permission changes).
const rawShortcutItems = computed(() => {
  const items = [];

  for (const entry of authStore.navigator ?? []) {
    if (entry.heading) continue;

    if (entry.children?.length) {
      for (const child of entry.children) {
        const to = typeof child.to === "string" ? { name: child.to } : child.to;
        items.push({ key: to?.name ?? child.title, label: child.title, to, icon: child.shortcutIcon ?? child.icon?.icon ?? entry.icon?.icon ?? "mdi-circle-outline" });
      }
    } else if (entry.to) {
      const to = typeof entry.to === "string" ? { name: entry.to } : entry.to;
      items.push({ key: to?.name ?? entry.title, label: entry.title, to, icon: entry.icon?.icon ?? "mdi-circle-outline" });
    }
  }

  return items;
});

// Apply the saved order — known keys first (in saved order), then any new nav
// items not seen before get appended at the end.
const orderedShortcutItems = computed(() => {
  const byKey = new Map(rawShortcutItems.value.map((item) => [item.key, item]));
  const ordered = [];

  for (const key of qaOrder.value) {
    if (byKey.has(key)) {
      ordered.push(byKey.get(key));
      byKey.delete(key);
    }
  }
  ordered.push(...byKey.values());

  return ordered;
});

const allShortcutsWithMeta = computed(() =>
  orderedShortcutItems.value.map((item, index) => ({
    ...item,
    color: qaColors.value[item.key] ?? DEFAULT_COLORS[index % DEFAULT_COLORS.length],
    hasCustomColor: Boolean(qaColors.value[item.key]),
    hidden: qaHidden.value.has(item.key),
  })),
);

const visibleShortcuts = computed(() => allShortcutsWithMeta.value.filter((item) => !item.hidden));

// ─── Customize menu: drag reorder + hide/show + per-card color ─────────────────
const customizeOpen = ref(false);
const dragKey = ref(null);

const onDragStart = (key) => {
  dragKey.value = key;
};
const onDragOver = (overKey) => {
  if (!dragKey.value || dragKey.value === overKey) return;
  const keys = allShortcutsWithMeta.value.map((item) => item.key);
  const from = keys.indexOf(dragKey.value);
  const to = keys.indexOf(overKey);
  if (from === -1 || to === -1) return;
  keys.splice(from, 1);
  keys.splice(to, 0, dragKey.value);
  qaOrder.value = keys;
  saveOrder();
};
const onDragEnd = () => {
  dragKey.value = null;
};

const toggleHidden = (key) => {
  if (qaHidden.value.has(key)) qaHidden.value.delete(key);
  else qaHidden.value.add(key);
  qaHidden.value = new Set(qaHidden.value);
  saveHidden();
};

const setColor = (key, color) => {
  qaColors.value = { ...qaColors.value, [key]: color };
  saveColors();
};

const resetCustomization = () => {
  qaOrder.value = [];
  qaHidden.value = new Set();
  qaColors.value = {};
  saveOrder();
  saveHidden();
  saveColors();
};
</script>

<style scoped>
.shortcut-card {
  transition: transform 0.15s ease;
}
.shortcut-card:hover {
  transform: translateY(-2px);
}
</style>
