import { useAuthStore } from "@/stores/auth";

export const hasPermission = (permission) => {
  const authStore = useAuthStore();
  
  if (authStore.user?.is_root === true) {
    return true;
  }
  
  return authStore.permissions.includes(permission);
};