import { deepMerge } from '@antfu/utils'
import { createVuetify } from 'vuetify'
import { VBtn } from 'vuetify/components/VBtn'
import defaults from './defaults'
import { icons } from './icons'
import khLocale from './locale/kh'
import { km } from 'vuetify/locale'
import { KhmerDateAdapter } from './khmerDateAdapter'
import { staticPrimaryColor, staticPrimaryDarkenColor, themes } from './theme'
import { themeConfig } from '@themeConfig'

// Styles
import '@core/scss/template/libs/vuetify/index.scss'
import 'vuetify/styles'

export default function (app) {
  const cookieThemeValues = {
    defaultTheme: resolveVuetifyTheme(themeConfig.app.theme),
    themes: {
      light: {
        colors: {
          'primary': staticPrimaryColor,
          'primary-darken-1': staticPrimaryDarkenColor,
        },
      },
      dark: {
        colors: {
          'primary': staticPrimaryColor,
          'primary-darken-1': staticPrimaryDarkenColor,
        },
      },
    },
  }

  const optionTheme = deepMerge({ themes }, cookieThemeValues)

  const vuetify = createVuetify({
    aliases: {
      IconBtn: VBtn,
    },
    defaults,
    icons,
    theme: optionTheme,
    // Vuetify's own built-in UI strings (noDataText, pagination labels, etc.)
    // — separate from this app's t.t()/TranslationSeeder (data/translations) system. 'kh'
    // matches the locale code useTranslateStore already uses (see
    // src/stores/translate.js); SwitchLanguage.vue keeps this in sync
    // whenever the user switches language. Unlisted strings fall back to
    // Vuetify's English default via `fallback: 'en'`.
    locale: {
      locale: localStorage.getItem('lang') || 'kh',
      fallback: 'en',
      // VDatePicker's own strings from Vuetify's Khmer pack — also under
      // 'km', the locale DateField's picker runs in.
      messages: { kh: { datePicker: km.datePicker, ...khLocale }, km },
    },
    // Dates (VDatePicker month / weekday names) are formatted with Intl,
    // which only knows Khmer as 'km' — 'kh' would fall back to English.
    // KhmerDateAdapter spells out Khmer month / weekday names for browsers
    // without Khmer Intl data.
    date: {
      adapter: KhmerDateAdapter,
      locale: { kh: 'km', en: 'en' },
    },
  })

  app.use(vuetify)
}
