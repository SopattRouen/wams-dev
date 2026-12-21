import axiosInstance from "@/utils/axiosInstance";
import { ref } from "vue";

// Shared branch options for the navbar switcher and the branch selects.
//  - locked: the user belongs to their branches only (no "all branches").
//  - switchable: the user can change the working branch (admins, or a user
//    of several branches between theirs).
//  - current: the branch the API is working in (null = all branches).
const branches = ref([]);
const current = ref(null);
const locked = ref(false);
const switchable = ref(false);
const loaded = ref(false);
let pending = null;

const STORAGE_KEY = "branch_id";

const load = async (force = false) => {
  if (loaded.value && !force) return;
  if (pending) return pending;
  pending = axiosInstance
    .get("/branch/options")
    .then((res) => {
      branches.value = res.data.data ?? [];
      current.value = res.data.current ?? null;
      locked.value = !!res.data.locked;
      switchable.value = res.data.switchable ?? !locked.value;
      loaded.value = true;
      // A stored pick for a branch that no longer exists (or isn't theirs): forget it.
      const stored = Number(localStorage.getItem(STORAGE_KEY)) || null;
      if (stored && stored !== current.value) {
        localStorage.removeItem(STORAGE_KEY);
      }
    })
    .catch((error) => console.error("Error loading branches:", error))
    .finally(() => {
      pending = null;
    });

  return pending;
};

// Switch the working branch (admins, or between a user's own branches) and reload so every page refetches.
const switchTo = (id) => {
  if (id) localStorage.setItem(STORAGE_KEY, String(id));
  else localStorage.removeItem(STORAGE_KEY);
  window.location.reload();
};

export const useBranches = () => ({ branches, current, locked, switchable, loaded, load, switchTo });
