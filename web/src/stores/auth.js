import { defineStore } from 'pinia'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    permissions: [],
    navigator: [],
  }),

  actions: {
    setAuth(payload) {
      this.user = payload.user
      this.permissions = payload.permissions
      this.navigator = payload.navigator
    },
    // Updates a nav link's count badge in place (the sidebar holds a reference
    // to this array, so replacing it would not re-render). Hidden at 0.
    setNavBadge(routeName, count) {
      const item = this.navigator.find(entry => entry.to?.name === routeName)
      if (!item) return

      item.badgeContent = count > 0 ? (count > 99 ? '99+' : String(count)) : undefined
      item.badgeClass = 'nav-badge-pending'
    },
    clearAuth() {
      this.user = null
      this.permissions = []
      this.navigator = []
    }
  },
  // persist: true,
})
