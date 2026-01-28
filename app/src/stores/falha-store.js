import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useFalhaStore = defineStore('falha', {
  state: () => ({
    falhas: [],
    loading: false,
    pagination: {
      page: 1,
      perPage: 20,
      total: 0,
      lastPage: 1,
    },
    estatisticas: {
      total: 0,
      resolvidas: 0,
      pendentes: 0,
      por_tipo: {},
    },
  }),

  getters: {
    falhasPendentes: (state) => state.falhas.filter((f) => !f.resolvida),
    falhasResolvidas: (state) => state.falhas.filter((f) => f.resolvida),
  },

  actions: {
    async fetchFalhas(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/falhas', { params })
        if (response.data.success) {
          this.falhas = response.data.data
          this.pagination = {
            page: response.data.pagination.current_page,
            perPage: response.data.pagination.per_page,
            total: response.data.pagination.total,
            lastPage: response.data.pagination.last_page,
          }
          return { success: true, data: response.data.data }
        }
        return { success: false, message: response.data.message || 'Erro ao buscar falhas' }
      } catch (error) {
        console.error('Erro ao buscar falhas:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar falhas',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchFalha(id) {
      this.loading = true
      try {
        const response = await api.get(`/falhas/${id}`)
        if (response.data.success) {
          return { success: true, data: response.data.data }
        }
        return { success: false, message: response.data.message || 'Erro ao buscar falha' }
      } catch (error) {
        console.error('Erro ao buscar falha:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar falha',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchEstatisticas() {
      try {
        const response = await api.get('/falhas/estatisticas')
        if (response.data.success) {
          this.estatisticas = response.data.data
          return { success: true, data: response.data.data }
        }
        return { success: false, message: response.data.message || 'Erro ao buscar estatísticas' }
      } catch (error) {
        console.error('Erro ao buscar estatísticas:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar estatísticas',
        }
      }
    },

    async marcarComoResolvida(id) {
      try {
        const response = await api.put(`/falhas/${id}/resolver`)
        if (response.data.success) {
          const index = this.falhas.findIndex((f) => f.id === id)
          if (index !== -1) {
            this.falhas[index] = response.data.data
          }
          return { success: true, data: response.data.data }
        }
        return { success: false, message: response.data.message }
      } catch (error) {
        console.error('Erro ao marcar falha como resolvida:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao marcar falha como resolvida',
        }
      }
    },

    async deleteFalha(id) {
      try {
        const response = await api.delete(`/falhas/${id}`)
        if (response.data.success) {
          this.falhas = this.falhas.filter((f) => f.id !== id)
          return { success: true }
        }
        return { success: false, message: response.data.message }
      } catch (error) {
        console.error('Erro ao deletar falha:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar falha',
        }
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useFalhaStore, import.meta.hot))
}
