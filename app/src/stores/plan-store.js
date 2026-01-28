import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const usePlanStore = defineStore('plan', {
  state: () => ({
    planos: [],
    currentPlan: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasPlanos: (state) => state.planos.length > 0,
  },

  actions: {
    async fetchPlanos(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/admin/planos', { params })
        this.planos = response.data.data
        return {
          success: true,
          data: response.data,
        }
      } catch (error) {
        console.error('Erro ao buscar planos:', error)
        return {
          success: false,
          message:
            error.response?.data?.message || 'Erro ao buscar planos',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchPlan(id) {
      this.loading = true
      try {
        const response = await api.get(`/admin/planos/${id}`)
        this.currentPlan = response.data.data
        return {
          success: true,
          plan: response.data.data,
        }
      } catch (error) {
        console.error('Erro ao buscar plano:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar plano',
        }
      } finally {
        this.loading = false
      }
    },

    async createPlan(data) {
      this.loading = true
      try {
        const response = await api.post('/admin/planos', data)
        this.planos.unshift(response.data.data)
        return {
          success: true,
          plan: response.data.data,
        }
      } catch (error) {
        console.error('Erro ao criar plano:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar plano',
        }
      } finally {
        this.loading = false
      }
    },

    async updatePlan(id, data) {
      this.loading = true
      try {
        const response = await api.put(`/admin/planos/${id}`, data)
        const index = this.planos.findIndex((p) => p.id === id)
        if (index !== -1) {
          this.planos[index] = response.data.data
        }
        if (this.currentPlan?.id === id) {
          this.currentPlan = response.data.data
        }
        return {
          success: true,
          plan: response.data.data,
        }
      } catch (error) {
        console.error('Erro ao atualizar plano:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar plano',
        }
      } finally {
        this.loading = false
      }
    },

    async deletePlan(id) {
      this.loading = true
      try {
        await api.delete(`/admin/planos/${id}`)
        this.planos = this.planos.filter((p) => p.id !== id)
        if (this.currentPlan?.id === id) {
          this.currentPlan = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar plano:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar plano',
        }
      } finally {
        this.loading = false
      }
    },

    clearCurrentPlan() {
      this.currentPlan = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(usePlanStore, import.meta.hot))
}
