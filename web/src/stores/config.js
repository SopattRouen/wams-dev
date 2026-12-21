import axiosInstance from '@/utils/axiosInstance'
import { defineStore } from 'pinia'
import { readCachedConfig } from '@/utils/cachedConfig'

export const useSystemConfigStore = defineStore('systemconfig', {
  state: () => ({
    config: readCachedConfig(),
    isLoading: false
  }),

  actions: {
    deepEqual(obj1, obj2) {
      if (obj1 === obj2) return true
      if (obj1 == null || obj2 == null) return false
      if (typeof obj1 !== 'object' || typeof obj2 !== 'object') return false
      
      const keys1 = Object.keys(obj1)
      const keys2 = Object.keys(obj2)
      
      if (keys1.length !== keys2.length) return false
      
      for (let key of keys1) {
        if (!keys2.includes(key)) return false
        if (!this.deepEqual(obj1[key], obj2[key])) return false
      }
      
      return true
    },

    // Signed-out safe: only app_config (name / layout / skin). Merged into
    // the cached config; a change is applied with a reload, like getConfig().
    async getPublicConfig() {
      try {
        const res = await axiosInstance.get('/config/public')
        const appConfig = res.data?.data?.app_config
        if (!appConfig || typeof appConfig !== 'object') return

        const cachedConfig = readCachedConfig()
        if (this.deepEqual(cachedConfig.app_config, appConfig)) return

        this.config = { ...cachedConfig, app_config: appConfig }
        localStorage.setItem('config', JSON.stringify(this.config))
        window.location.reload()
      } catch (error) {
        console.log('Error fetching public config:', error)
      }
    },

    async getConfig() {
      this.isLoading = true
      
      try {
        const cachedConfig = readCachedConfig()
        
        const res = await axiosInstance.get('/config')
        const newConfig = res.data?.data

        // Never cache a non-object (e.g. an error page without `data`) —
        // JSON.stringify(undefined) would store the string "undefined" and
        // then crash every later read.
        if (!newConfig || typeof newConfig !== 'object' || Array.isArray(newConfig)) {
          this.config = cachedConfig
          return
        }
        
        const hasChanged = !this.deepEqual(cachedConfig, newConfig)
        
        if (hasChanged) {
          console.log('Config has changed, updating...')
          this.config = newConfig
          localStorage.setItem('config', JSON.stringify(this.config))
          window.dispatchEvent(new CustomEvent('configUpdated', { 
            detail: { 
              oldConfig: cachedConfig, 
              newConfig: newConfig 
            }
          }))
          window.location.reload()
        } else {
          console.log('Config unchanged, using cached version')
          this.config = cachedConfig
        }
        
      } catch (error) {
        console.log('Error fetching config:', error)
        const cachedConfig = readCachedConfig()
        this.config = cachedConfig
      } finally {
        this.isLoading = false
      }
    }
  }
})
