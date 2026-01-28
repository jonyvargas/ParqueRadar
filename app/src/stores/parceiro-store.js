import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useParceiroStore = defineStore('parceiro', {
  state: () => ({
    parceiros: [],
    currentParceiro: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasParceiros: (state) => state.parceiros.length > 0,
  },

  actions: {
    async fetchParceiros(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/parceiros', { params })
        this.parceiros = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar parceiros:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar parceiros',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchParceiro(id) {
      this.loading = true
      try {
        const response = await api.get(`/parceiros/${id}`)
        this.currentParceiro = response.data
        return { success: true, parceiro: response.data }
      } catch (error) {
        console.error('Erro ao buscar parceiro:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar parceiro',
        }
      } finally {
        this.loading = false
      }
    },

    async createParceiro(parceiroData) {
      this.loading = true
      try {
        const formData = new FormData()
        Object.keys(parceiroData).forEach((key) => {
          if (key === 'ativo') {
            formData.append(key, parceiroData[key] ? '1' : '0')
          } else if (parceiroData[key] !== null && parceiroData[key] !== undefined) {
            formData.append(key, parceiroData[key])
          }
        })

        const response = await api.post('/parceiros', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        this.parceiros.unshift(response.data.parceiro)
        return { success: true, parceiro: response.data.parceiro }
      } catch (error) {
        console.error('Erro ao criar parceiro:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao criar parceiro',
        }
      } finally {
        this.loading = false
      }
    },

    async updateParceiro(id, parceiroData) {
      this.loading = true
      try {
        const formData = new FormData()
        Object.keys(parceiroData).forEach((key) => {
          if (key === 'ativo') {
            formData.append(key, parceiroData[key] ? '1' : '0')
          } else if (parceiroData[key] !== null && parceiroData[key] !== undefined) {
            formData.append(key, parceiroData[key])
          }
        })

        // Para PUT, usar _method
        formData.append('_method', 'PUT')
        const response = await api.post(`/parceiros/${id}`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        
        const index = this.parceiros.findIndex((p) => p.id === id)
        if (index !== -1) {
          this.parceiros[index] = response.data.parceiro
        }
        if (this.currentParceiro?.id === id) {
          this.currentParceiro = response.data.parceiro
        }
        
        return { success: true, parceiro: response.data.parceiro }
      } catch (error) {
        console.error('Erro ao atualizar parceiro:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao atualizar parceiro',
        }
      } finally {
        this.loading = false
      }
    },

    async deleteParceiro(id) {
      this.loading = true
      try {
        await api.delete(`/parceiros/${id}`)
        this.parceiros = this.parceiros.filter((p) => p.id !== id)
        if (this.currentParceiro?.id === id) {
          this.currentParceiro = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar parceiro:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar parceiro',
        }
      } finally {
        this.loading = false
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useParceiroStore, import.meta.hot))
}