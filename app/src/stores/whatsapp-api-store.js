import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useWhatsAppApiStore = defineStore('whatsappApi', {
  state: () => ({
    whatsappApi: null,
    loading: false,
  }),

  actions: {
    async fetchWhatsAppApi() {
      this.loading = true
      try {
        const response = await api.get('/whatsapp-api')
        this.whatsappApi = response.data
        return { success: true, whatsappApi: response.data }
      } catch (error) {
        console.error('Erro ao buscar API WhatsApp:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar API WhatsApp',
        }
      } finally {
        this.loading = false
      }
    },

    async createWhatsAppApi(apiData) {
      this.loading = true
      try {
        const response = await api.post('/whatsapp-api', apiData)
        this.whatsappApi = response.data.whatsapp_api
        return { success: true, whatsappApi: response.data.whatsapp_api }
      } catch (error) {
        console.error('Erro ao criar API WhatsApp:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar API WhatsApp',
        }
      } finally {
        this.loading = false
      }
    },

    async updateWhatsAppApi(id, apiData) {
      this.loading = true
      try {
        const response = await api.put(`/whatsapp-api/${id}`, apiData)
        this.whatsappApi = response.data.whatsapp_api
        return { success: true, whatsappApi: response.data.whatsapp_api }
      } catch (error) {
        console.error('Erro ao atualizar API WhatsApp:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar API WhatsApp',
        }
      } finally {
        this.loading = false
      }
    },

    async testMessage(celularDestino, mensagem) {
      this.loading = true
      try {
        const response = await api.post('/whatsapp-api/test', {
          celular_destino: celularDestino,
          mensagem: mensagem,
        })
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao testar mensagem:', error)
        return {
          success: false,
          message:
            error.response?.data?.message || 'Erro ao enviar mensagem de teste',
          error: error.response?.data,
        }
      } finally {
        this.loading = false
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useWhatsAppApiStore, import.meta.hot))
}
