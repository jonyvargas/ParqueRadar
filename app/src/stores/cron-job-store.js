import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useCronJobStore = defineStore('cronJob', {
  state: () => ({
    status: null,
    tasks: [],
    history: [],
    loading: false,
    autoRefresh: false,
    refreshInterval: null,
  }),

  actions: {
    async fetchStatus() {
      this.loading = true
      try {
        const response = await api.get('/cron-job/status')
        this.status = response.data
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar status do cron job:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar status',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchTasks() {
      this.loading = true
      try {
        const response = await api.get('/cron-job/tasks')
        this.tasks = response.data.tasks || []
        return { success: true, tasks: this.tasks }
      } catch (error) {
        console.error('Erro ao buscar tarefas:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar tarefas',
        }
      } finally {
        this.loading = false
      }
    },

    async start() {
      this.loading = true
      try {
        const response = await api.post('/cron-job/start')
        await this.fetchStatus()
        await this.fetchTasks()
        return { success: true, message: response.data.message }
      } catch (error) {
        console.error('Erro ao iniciar cron job:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao iniciar cron job',
        }
      } finally {
        this.loading = false
      }
    },

    async stop() {
      this.loading = true
      try {
        const response = await api.post('/cron-job/stop')
        await this.fetchStatus()
        await this.fetchTasks()
        return { success: true, message: response.data.message }
      } catch (error) {
        console.error('Erro ao parar cron job:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao parar cron job',
        }
      } finally {
        this.loading = false
      }
    },

    async enable() {
      this.loading = true
      try {
        const response = await api.post('/cron-job/enable')
        await this.fetchStatus()
        await this.fetchTasks()
        return { success: true, message: response.data.message }
      } catch (error) {
        console.error('Erro ao habilitar cron job:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao habilitar cron job',
        }
      } finally {
        this.loading = false
      }
    },

    async forceRun() {
      this.loading = true
      try {
        const response = await api.post('/cron-job/force-run')
        await this.fetchHistory()
        return { success: true, message: response.data.message, output: response.data.output }
      } catch (error) {
        console.error('Erro ao forçar execução:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao forçar execução',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchHistory(limit = 50) {
      this.loading = true
      try {
        const response = await api.get('/cron-job/history', {
          params: { limit },
        })
        this.history = response.data.history || []
        return { success: true, history: this.history }
      } catch (error) {
        console.error('Erro ao buscar histórico:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar histórico',
        }
      } finally {
        this.loading = false
      }
    },

    startAutoRefresh(interval = 10000) {
      if (this.refreshInterval) {
        clearInterval(this.refreshInterval)
      }
      this.autoRefresh = true
      this.refreshInterval = setInterval(() => {
        this.fetchStatus()
        this.fetchTasks()
      }, interval)
    },

    stopAutoRefresh() {
      if (this.refreshInterval) {
        clearInterval(this.refreshInterval)
        this.refreshInterval = null
      }
      this.autoRefresh = false
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useCronJobStore, import.meta.hot))
}
