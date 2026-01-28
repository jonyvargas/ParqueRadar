import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const usePerfilStore = defineStore('perfil', {
  state: () => ({
    perfis: [],
    currentPerfil: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasPerfis: (state) => state.perfis.length > 0,
  },

  actions: {
    async fetchPerfis(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/admin/perfis', { params })
        this.perfis = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar perfis:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar perfis',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchPerfil(id) {
      this.loading = true
      try {
        const response = await api.get(`/admin/perfis/${id}`)
        this.currentPerfil = response.data
        return { success: true, perfil: response.data }
      } catch (error) {
        console.error('Erro ao buscar perfil:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar perfil',
        }
      } finally {
        this.loading = false
      }
    },

    async createPerfil(perfilData) {
      this.loading = true
      try {
        const response = await api.post('/admin/perfis', perfilData)
        this.perfis.unshift(response.data.perfil)
        return { success: true, perfil: response.data.perfil }
      } catch (error) {
        console.error('Erro ao criar perfil:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar perfil',
        }
      } finally {
        this.loading = false
      }
    },

    async updatePerfil(id, perfilData) {
      this.loading = true
      try {
        const response = await api.put(`/admin/perfis/${id}`, perfilData)
        const index = this.perfis.findIndex((p) => p.id === id)
        if (index !== -1) {
          this.perfis[index] = response.data.perfil
        }
        if (this.currentPerfil?.id === id) {
          this.currentPerfil = response.data.perfil
        }
        return { success: true, perfil: response.data.perfil }
      } catch (error) {
        console.error('Erro ao atualizar perfil:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar perfil',
        }
      } finally {
        this.loading = false
      }
    },

    async deletePerfil(id) {
      this.loading = true
      try {
        await api.delete(`/admin/perfis/${id}`)
        this.perfis = this.perfis.filter((p) => p.id !== id)
        if (this.currentPerfil?.id === id) {
          this.currentPerfil = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar perfil:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar perfil',
        }
      } finally {
        this.loading = false
      }
    },

    clearCurrentPerfil() {
      this.currentPerfil = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(usePerfilStore, import.meta.hot))
}
