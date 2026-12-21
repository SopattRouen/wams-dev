import { computed } from "vue";
import { useSystemConfigStore } from "@/stores/config";
import { useTranslateStore } from "@/stores/translate";

const KHMER_FONTS = ["Siemreap", "Noto Sans Khmer", "Hanuman", "Suwannaphum", "Nokora"];

// The Khmer font chosen in the system config (Siemreap by default).
const useKhmerFontName = () => {
  const config = useSystemConfigStore();

  return computed(() => {
    const fonts = config?.config?.font?.fonts || [];
    const name = fonts.find((f) => f.id === config?.config?.font?.active)?.name;
    return KHMER_FONTS.includes(name) ? name : "Siemreap";
  });
};

// A font-family for text that mixes Latin and Khmer with real bold weights:
// Latin letters from Google Sans, Khmer ones from the chosen Khmer font
// (whose own Latin letters have no bold and render condensed).
export function useMixedFontFamily() {
  const khmerFont = useKhmerFontName();

  return computed(() => `"Google Sans", "${khmerFont.value}", sans-serif`);
}

// The font class App.vue puts on <VApp>: the Khmer font chosen in the system
// config while the UI is in Khmer, Google Sans otherwise. Menus and dialogs
// render outside <VApp> (Vuetify's overlay container), so a custom popup
// adds this class itself to match the rest of the app.
export default function useAppFontClass() {
  const translate = useTranslateStore();
  const khmerFont = useKhmerFontName();

  const khmerFontClass = computed(() => {
    switch (khmerFont.value) {
      case "Noto Sans Khmer":
        return "font-noto-sans-khmer";
      case "Hanuman":
        return "font-hanuman";
      case "Suwannaphum":
        return "font-suwannaphum";
      case "Nokora":
        return "font-nokora";
      default:
        return "font-siemreap";
    }
  });

  return computed(() => (translate.locale == "kh" ? khmerFontClass.value : "font-default"));
}
