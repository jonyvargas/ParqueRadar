import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useDestinoStore = defineStore('destino', {
  state: () => ({
    destinos: [],
    currentDestino: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasDestinos: (state) => state.destinos.length > 0,
  },

  actions: {
    async fetchDestinos(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/destinos', { params })
        this.destinos = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar destinos:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar destinos',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchDestino(id) {
      this.loading = true
      try {
        const response = await api.get(`/destinos/${id}`)
        this.currentDestino = response.data
        return { success: true, destino: response.data }
      } catch (error) {
        console.error('Erro ao buscar destino:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar destino',
        }
      } finally {
        this.loading = false
      }
    },

    async createDestino(destinoData) {
      this.loading = true
      try {
        const formData = new FormData()
        Object.keys(destinoData).forEach((key) => {
          if (key === 'parks' && Array.isArray(destinoData[key])) {
            formData.append(key, JSON.stringify(destinoData[key]))
          } else if (key === 'ativo') {
            // Garantir que ativo seja enviado como string "1" ou "0" para FormData
            formData.append(key, destinoData[key] ? '1' : '0')
          } else if (destinoData[key] !== null && destinoData[key] !== undefined) {
            formData.append(key, destinoData[key])
          }
        })

        const response = await api.post('/destinos', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        this.destinos.unshift(response.data.destino)
        return { success: true, destino: response.data.destino }
      } catch (error) {
        console.error('Erro ao criar destino:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar destino',
        }
      } finally {
        this.loading = false
      }
    },

    async updateDestino(id, destinoData) {
      this.loading = true
      try {
        const formData = new FormData()
        Object.keys(destinoData).forEach((key) => {
          if (key === 'parks' && Array.isArray(destinoData[key])) {
            formData.append(key, JSON.stringify(destinoData[key]))
          } else if (destinoData[key] !== null && destinoData[key] !== undefined) {
            formData.append(key, destinoData[key])
          }
        })
        // Laravel precisa de _method para PUT com FormData
        formData.append('_method', 'PUT')

        const response = await api.post(`/destinos/${id}`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        const index = this.destinos.findIndex((d) => d.id === id)
        if (index !== -1) {
          this.destinos[index] = response.data.destino
        }
        if (this.currentDestino?.id === id) {
          this.currentDestino = response.data.destino
        }
        return { success: true, destino: response.data.destino }
      } catch (error) {
        console.error('Erro ao atualizar destino:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar destino',
        }
      } finally {
        this.loading = false
      }
    },

    async deleteDestino(id) {
      this.loading = true
      try {
        await api.delete(`/destinos/${id}`)
        this.destinos = this.destinos.filter((d) => d.id !== id)
        if (this.currentDestino?.id === id) {
          this.currentDestino = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar destino:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar destino',
        }
      } finally {
        this.loading = false
      }
    },

    async refreshFromApi(id) {
      this.loading = true
      try {
        const response = await api.post(`/destinos/${id}/refresh`)
        const index = this.destinos.findIndex((d) => d.id === id)
        if (index !== -1) {
          this.destinos[index] = response.data.destino
        }
        if (this.currentDestino?.id === id) {
          this.currentDestino = response.data.destino
        }
        return { success: true, destino: response.data.destino }
      } catch (error) {
        console.error('Erro ao atualizar da API:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao atualizar da API',
        }
      } finally {
        this.loading = false
      }
    },

    async syncFromApi() {
      this.loading = true
      try {
        console.log('Chamando API /destinos/sync')
        const response = await api.post('/destinos/sync')
        console.log('Resposta da API:', response.data)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao sincronizar da API:', error)
        console.error('Detalhes do erro:', {
          message: error.message,
          response: error.response?.data,
          status: error.response?.status,
        })
        return {
          success: false,
          message: error.response?.data?.message || error.message || 'Erro ao sincronizar da API',
        }
      } finally {
        this.loading = false
      }
    },

    clearCurrentDestino() {
      this.currentDestino = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useDestinoStore, import.meta.hot))
}
