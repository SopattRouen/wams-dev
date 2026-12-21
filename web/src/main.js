import App from '@/App.vue';
import { registerPlugins } from '@core/utils/plugins';
import { createPinia } from 'pinia';
import { createApp } from 'vue';
import { themeConfig } from '@themeConfig';
import "./main.css";

// Styles
import '@core/scss/template/index.scss';
import '@styles/styles.scss';

// Browser tab title follows the configured app name (Settings → Config)
document.title = themeConfig.app.title

// Create vue app
const app = createApp(App)


// Register plugins
registerPlugins(app)

// Register Pinia
app.use(createPinia())

// Mount vue app
app.mount('#app')
