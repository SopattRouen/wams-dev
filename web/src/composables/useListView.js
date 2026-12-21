import { ref, watch } from "vue";
import { useRoute } from "vue-router";

// "table" or "grid" for the current list page, remembered per page.
// Cards (grid) unless this page was switched to the table.
export function useListView() {
  const key = `list_view:${useRoute().path}`;
  const view = ref(localStorage.getItem(key) === "table" ? "table" : "grid");

  watch(view, (v) => localStorage.setItem(key, v));

  return view;
}
