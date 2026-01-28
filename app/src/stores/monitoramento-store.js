import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useMonitoramentoStore = defineStore('monitoramento', {
  state: () => ({
    monitoramentos: [],
    currentMonitoramento: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasMonitoramentos: (state) => state.monitoramentos.length > 0,
  },

  actions: {
    async fetchMonitoramentos(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/monitoramentos', { params })
        this.monitoramentos = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar monitoramentos:', error)
        return {
          success: false,
          message:
            error.response?.data?.message || 'Erro ao buscar monitoramentos',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchMonitoramento(id) {
      this.loading = true
      try {
        const response = await api.get(`/monitoramentos/${id}`)
        this.currentMonitoramento = response.data
        return { success: true, monitoramento: response.data }
      } catch (error) {
        console.error('Erro ao buscar monitoramento:', error)
        return {
          success: false,
          message:
            error.response?.data?.message || 'Erro ao buscar monitoramento',
        }
      } finally {
        this.loading = false
      }
    },

    async createMonitoramento(data) {
      this.loading = true
      try {
        const response = await api.post('/monitoramentos', data)
        this.monitoramentos.unshift(response.data.monitoramento)
        return { success: true, monitoramento: response.data.monitoramento }
      } catch (error) {
        console.error('Erro ao criar monitoramento:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar monitoramento',
        }
      } finally {
        this.loading = false
      }
    },

    async updateMonitoramento(id, data) {
      this.loading = true
      try {
        const response = await api.put(`/monitoramentos/${id}`, data)
        const index = this.monitoramentos.findIndex((m) => m.id === id)
        if (index !== -1) {
          this.monitoramentos[index] = response.data.monitoramento
        }
        if (this.currentMonitoramento?.id === id) {
          this.currentMonitoramento = response.data.monitoramento
        }
        return { success: true, monitoramento: response.data.monitoramento }
      } catch (error) {
        console.error('Erro ao atualizar monitoramento:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar monitoramento',
        }
      } finally {
        this.loading = false
      }
    },

    async deleteMonitoramento(id) {
      this.loading = true
      try {
        await api.delete(`/monitoramentos/${id}`)
        this.monitoramentos = this.monitoramentos.filter((m) => m.id !== id)
        if (this.currentMonitoramento?.id === id) {
          this.currentMonitoramento = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar monitoramento:', error)
        return {
          success: false,
          message:
            error.response?.data?.message || 'Erro ao deletar monitoramento',
        }
      } finally {
        this.loading = false
      }
    },

    async runMonitoramento(id) {
      this.loading = true
      try {
        const response = await api.post(`/monitoramentos/${id}/run`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao executar monitoramento:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            'Erro ao executar monitoramento agora',
        }
      } finally {
        this.loading = false
      }
    },

    async runAllMonitoramentos() {
      this.loading = true
      try {
        const response = await api.post('/monitoramentos/run-all')
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao executar todos os monitoramentos:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            'Erro ao executar todos os monitoramentos',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchRegistros(monitoramentoId, params = {}) {
      this.loading = true
      try {
        const response = await api.get(
          `/monitoramentos/${monitoramentoId}/registros`,
          { params }
        )
        return {
          success: true,
          data: response.data,
          pagination: {
            page: response.data.current_page,
            perPage: response.data.per_page,
            total: response.data.total,
            lastPage: response.data.last_page,
          },
        }
      } catch (error) {
        console.error('Erro ao buscar registros:', error)
        return {
          success: false,
          message:
            error.response?.data?.message || 'Erro ao buscar registros',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchCountRegistros(monitoramentoId) {
      try {
        const response = await api.get(
          `/monitoramentos/${monitoramentoId}/registros/count`
        )
        return {
          success: true,
          total: response.data.total,
        }
      } catch (error) {
        console.error('Erro ao buscar contagem de registros:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            'Erro ao buscar contagem de registros',
        }
      }
    },

    clearCurrentMonitoramento() {
      this.currentMonitoramento = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(
    acceptHMRUpdate(useMonitoramentoStore, import.meta.hot),
  )
}

