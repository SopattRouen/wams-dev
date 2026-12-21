<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { useRouter } from "vue-router";
import { ensureConnected, socketStatus } from "@/utils/socket";

const SOCKET_STATES = {
  connected: { color: "success", text: "Realtime: connected" },
  connecting: { color: "warning", text: "Realtime: connecting…" },
  disconnected: { color: "error", text: "Realtime: disconnected (click to retry)" },
  disabled: { color: "secondary", text: "Realtime: off (no socket URL configured)" },
};

const socketState = computed(() => SOCKET_STATES[socketStatus.value] ?? SOCKET_STATES.disconnected);

const router = useRouter();

const currentDate = ref("");
const currentTime = ref("");
const currentHour = ref(new Date().getHours());

const updateDateTime = () => {
  const now = new Date();
  const pad = (n) => String(n).padStart(2, "0");

  currentHour.value = now.getHours();

  currentDate.value = formatDateBySelectedFormat(now, false);
  currentTime.value = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
};

const dayState = computed(() => {
  const h = currentHour.value;
  if (h >= 6 && h < 18) {
    return {
      icon: "mdi-white-balance-sunny",
      color: "warning",
      tooltip: "Daytime",
    };
  }
  return {
    icon: "mdi-weather-night",
    color: "primary",
    tooltip: "Nighttime",
  };
});

let timer = null;

onMounted(() => {
  updateDateTime();
  timer = setInterval(updateDateTime, 1000);
});

onUnmounted(() => {
  if (timer) clearInterval(timer);
});
</script>

<template>
  <div class="d-inline-flex align-center ga-2 py-1 px-2 rounded-lg header-status-widget">

    <!-- Live Status Pill -->
    <div class="d-flex align-center ga-2 px-2 py-1 rounded-pill text-caption font-weight-medium">
      <VTooltip location="bottom" :text="dayState.tooltip">
        <template #activator="{ props }">
          <VIcon
            v-bind="props"
            :icon="dayState.icon"
            :color="dayState.color"
            size="18"
            class="transition-swing"
          />
        </template>
      </VTooltip>

      <!-- Date & Monospaced Time -->
      <span class="text-medium-emphasis">{{ currentDate }}</span>
      <span class="text-primary font-weight-bold font-mono">{{ currentTime }}</span>

      <!-- Socket connection light -->
      <VTooltip location="bottom" :text="socketState.text">
        <template #activator="{ props }">
          <span
            v-bind="props"
            class="socket-light"
            :class="[`bg-${socketState.color}`, { 'socket-light--pulse': socketStatus === 'connecting' }]"
            role="status"
            :aria-label="socketState.text"
            @click="socketStatus === 'disconnected' && ensureConnected()"
          />
        </template>
      </VTooltip>
    </div>
  </div>
</template>

<style scoped>
.header-status-widget {
  backdrop-filter: blur(8px);
}

.font-mono {
  font-variant-numeric: tabular-nums;
  font-family: monospace;
}

.socket-light {
  display: inline-block;
  inline-size: 10px;
  block-size: 10px;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 0 0 2px rgba(var(--v-theme-surface), 1);
}

.socket-light--pulse {
  animation: socket-pulse 1s ease-in-out infinite;
}

@keyframes socket-pulse {
  50% { opacity: 0.35; }
}

.back-btn {
  transition: transform 0.15s ease-in-out;
}

.back-btn:hover {
  transform: translateX(-2px);
}
</style>