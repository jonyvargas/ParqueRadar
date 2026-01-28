import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useParqueStore = defineStore('parque', {
  state: () => ({
    parques: [],
    currentParque: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasParques: (state) => state.parques.length > 0,
  },

  actions: {
    async fetchParques(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/parques', { params })
        this.parques = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar parques:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar parques',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParquesByDestino(destinoId) {
      this.loading = true
      try {
        const response = await api.get(`/parques/destino/${destinoId}`)
        this.parques = response.data.parques
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar parques do destino:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar parques do destino',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParque(id) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${id}`)
        this.currentParque = response.data
        return { success: true, parque: response.data }
      } catch (error) {
        console.error('Erro ao buscar parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar parque',
        }
      } finally {
        this.loading = false
      }
    },

    async createParque(parqueData) {
      this.loading = true
      try {
        const response = await api.post('/parques', parqueData)
        this.parques.unshift(response.data.parque)
        return { success: true, parque: response.data.parque }
      } catch (error) {
        console.error('Erro ao criar parque:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar parque',
        }
      } finally {
        this.loading = false
      }
    },

    async updateParque(id, parqueData) {
      this.loading = true
      try {
        const response = await api.put(`/parques/${id}`, parqueData)
        const index = this.parques.findIndex((p) => p.id === id)
        if (index !== -1) {
          this.parques[index] = response.data.parque
        }
        if (this.currentParque?.id === id) {
          this.currentParque = response.data.parque
        }
        return { success: true, parque: response.data.parque }
      } catch (error) {
        console.error('Erro ao atualizar parque:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar parque',
        }
      } finally {
        this.loading = false
      }
    },

    async deleteParque(id) {
      this.loading = true
      try {
        await api.delete(`/parques/${id}`)
        this.parques = this.parques.filter((p) => p.id !== id)
        if (this.currentParque?.id === id) {
          this.currentParque = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar parque',
        }
      } finally {
        this.loading = false
      }
    },

    async syncFromDestino(destinoId) {
      this.loading = true
      try {
        const response = await api.post(`/parques/destino/${destinoId}/sync`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao sincronizar parques:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao sincronizar parques',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParqueInfo(parkId) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${parkId}/info`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar informações do parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar informações do parque',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParqueDetails(parkId) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${parkId}/details`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar detalhes do parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar detalhes do parque',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParqueLive(parkId) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${parkId}/live`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar tempos do parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar tempos do parque',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParqueSchedule(parkId) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${parkId}/schedule`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar agendamentos do parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar agendamentos do parque',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParqueScheduleFiltered(parkId, year, month) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${parkId}/schedule/${year}/${month}`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar agendamentos filtrados do parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar agendamentos filtrados do parque',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParqueScheduleUpcoming(parkId) {
      this.loading = true
      try {
        const response = await api.get(`/parques/${parkId}/schedule/upcoming`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar próximos agendamentos do parque:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar próximos agendamentos do parque',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchEntityLive(entityId) {
      this.loading = true
      try {
        const response = await api.get(`/entity/${entityId}/live`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar dados ao vivo da entidade:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            'Erro ao buscar dados ao vivo da entidade',
        }
      } finally {
        this.loading = false
      }
    },

    clearCurrentParque() {
      this.currentParque = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useParqueStore, import.meta.hot))
}
