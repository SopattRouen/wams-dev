import axiosInstance from "@/utils/axiosInstance";
import { ref, watch } from "vue";

// Server-paginated list shared by the list pages (same API shape as /user):
// GET {url}?page=&per_page=&...filters → { data, meta: { total } }.
//
//   const { items, total, page, perPage, loading, fetch } =
//     useServerTable("/customer", () => ({ keyword: search.value, status: status.value }), [search, status]);
//
// Changing any of the watched filters goes back to page 1 and refetches
// (debounced, so typing in the search box doesn't fire on every key).
export function useServerTable(url, buildFilters = () => ({}), watchSources = [], { debounce = 400 } = {}) {
  const items = ref([]);
  const total = ref(0);
  const meta = ref({});
  const page = ref(1);
  const perPage = ref(10);
  const loading = ref(false);

  const filterParams = () => {
    const params = new URLSearchParams();
    Object.entries(buildFilters() || {}).forEach(([key, value]) => {
      // A list goes as key[]=a&key[]=b (Laravel reads it as an array); empty = no filter.
      if (Array.isArray(value)) value.forEach((v) => params.append(`${key}[]`, v));
      else if (value !== null && value !== undefined && value !== "") params.append(key, value);
    });
    return params;
  };

  const fetch = async () => {
    loading.value = true;
    try {
      const params = filterParams();
      params.append("page", page.value);
      params.append("per_page", perPage.value);
      const res = await axiosInstance.get(`${url}?${params.toString()}`);
      items.value = res.data.data;
      total.value = res.data.meta?.total ?? res.data.data.length;
      meta.value = res.data.meta ?? {};
    } catch (error) {
      console.error(`Error fetching ${url}:`, error);
    } finally {
      loading.value = false;
    }
  };

  const onPage = (value) => {
    page.value = value;
    fetch();
  };

  const onPerPage = (value) => {
    perPage.value = value;
    page.value = 1;
    fetch();
  };

  let timer;
  if (watchSources.length) {
    watch(watchSources, () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        page.value = 1;
        fetch();
      }, debounce);
    });
  }

  return { items, total, meta, page, perPage, loading, fetch, onPage, onPerPage, filterParams };
}

// Save the { data: base64, filename } an /export/excel endpoint returns.
export const downloadBase64Excel = (data, filename = "export.xlsx") => {
  const bin = atob(data);
  const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
  const url = URL.createObjectURL(
    new Blob([bytes], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" }),
  );
  const a = document.createElement("a");
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
};
