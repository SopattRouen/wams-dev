<script setup>
const themes = [
  {
    name: 'light',
    icon: 'mdi-weather-sunny',
  },
  {
    name: 'dark',
    icon: 'mdi-weather-night',
  },
  {
    name: 'system',
    icon: 'mdi-monitor-dashboard',
  },
]
</script>

<template>
  <ThemeSwitcher :themes="themes" />
</template>
