import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const usePlanejamentoStore = defineStore('planejamento', {
  state: () => ({
    // Estado temporário do planejamento antes de salvar
    tempPlanejamento: {
      nome: null, // Nome do planejamento (ex: Férias 2026, Natal, Carnaval)
      periodo: null, // {data_inicio: 'YYYY-MM-DD', data_fim: 'YYYY-MM-DD'}
      destinos: [], // Array de {id, nome}
      parques: [], // Array de {id, nome}
      diasParques: [], // Array de {parque_id, datas: ['YYYY-MM-DD']}
      datas: [], // Array de {parque_id, atracao_id, data: 'YYYY-MM-DD', periodos: ['manha', 'tarde', 'noite']}
      atracoes: [], // Array de {parque_id, entity_ids: []}
      observacoes: null,
    },
    // Planejamentos salvos
    planejamentos: [],
    loading: false,
  }),

  getters: {
    hasTempPlanejamento: (state) => state.tempPlanejamento.parques.length > 0,
  },

  actions: {
    // Limpar planejamento temporário
    clearTempPlanejamento() {
      this.tempPlanejamento = {
        nome: null,
        periodo: null,
        destinos: [],
        parques: [],
        diasParques: [],
        datas: [],
        atracoes: [],
        observacoes: null,
      }
    },

    // Definir nome
    setNome(nome) {
      this.tempPlanejamento.nome = nome
    },

    // Definir período
    setPeriodo(periodo) {
      this.tempPlanejamento.periodo = periodo
    },

    // Adicionar destinos selecionados
    setDestinos(destinos) {
      this.tempPlanejamento.destinos = destinos
    },

    // Adicionar parques selecionados
    setParques(parques) {
      this.tempPlanejamento.parques = parques
    },

    // Adicionar datas para os parques
    setDatas(datas) {
      this.tempPlanejamento.datas = datas
    },

    // Adicionar atrações preferidas
    setAtracoes(atracoes) {
      this.tempPlanejamento.atracoes = atracoes
    },

    // Salvar planejamento
    async savePlanejamento() {
      this.loading = true
      try {
        const response = await api.post('/planejamentos', {
          nome: this.tempPlanejamento.nome,
          periodo: this.tempPlanejamento.periodo,
          destinos: this.tempPlanejamento.destinos,
          parques: this.tempPlanejamento.parques,
          diasParques: this.tempPlanejamento.diasParques,
          datas: this.tempPlanejamento.datas,
          atracoes: this.tempPlanejamento.atracoes,
          observacoes: this.tempPlanejamento.observacoes,
        })

        this.planejamentos.unshift(response.data.planejamento)
        this.clearTempPlanejamento()

        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao salvar planejamento:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao salvar planejamento',
        }
      } finally {
        this.loading = false
      }
    },

    // Buscar todos os planejamentos do usuário
    async fetchPlanejamentos() {
      this.loading = true
      try {
        const response = await api.get('/planejamentos')
        this.planejamentos = response.data
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar planejamentos:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar planejamentos',
        }
      } finally {
        this.loading = false
      }
    },

    // Buscar um planejamento específico
    async fetchPlanejamento(id) {
      this.loading = true
      try {
        const response = await api.get(`/planejamentos/${id}`)
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar planejamento:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar planejamento',
        }
      } finally {
        this.loading = false
      }
    },

    // Atualizar planejamento
    async updatePlanejamento(id, data) {
      this.loading = true
      try {
        const response = await api.put(`/planejamentos/${id}`, data)
        
        const index = this.planejamentos.findIndex((p) => p.id === id)
        if (index !== -1) {
          this.planejamentos[index] = response.data.planejamento
        }

        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao atualizar planejamento:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao atualizar planejamento',
        }
      } finally {
        this.loading = false
      }
    },

    // Deletar planejamento
    async deletePlanejamento(id) {
      this.loading = true
      try {
        await api.delete(`/planejamentos/${id}`)
        this.planejamentos = this.planejamentos.filter((p) => p.id !== id)
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar planejamento:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar planejamento',
        }
      } finally {
        this.loading = false
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(usePlanejamentoStore, import.meta.hot))
}
