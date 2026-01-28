import { defineStore } from 'pinia'
import { useAuthStore } from './auth-store'
import { api } from 'boot/axios'

export const useAutoExecucaoStore = defineStore('autoExecucao', {
  state: () => ({
    ativo: false,
    intervalo: 60, // Padrão: 60 segundos
    countdown: 0,
    countdownInterval: null,
    notifyCallback: null, // Callback para notificações
    worker: null,
    executando: false,
    progresso: {
      atual: 0,
      total: 0,
      percentual: 0,
      monitoramento: null,
      sucessos: 0,
      falhas: 0,
    },
  }),

  getters: {
    formatCountdown: (state) => {
      if (state.countdown <= 0) return '00:00'
      const minutos = Math.floor(state.countdown / 60)
      const segs = state.countdown % 60
      return `${String(minutos).padStart(2, '0')}:${String(segs).padStart(2, '0')}`
    },
    formatProgresso: (state) => {
      if (!state.executando || state.progresso.total === 0) return ''
      return `${state.progresso.percentual}%`
    },
  },

  actions: {
    setNotifyCallback(callback) {
      this.notifyCallback = callback
    },

    iniciarCountdown() {
      // Se já existe um intervalo rodando, não criar outro
      if (this.countdownInterval) {
        return
      }

      this.countdown = this.intervalo

      this.countdownInterval = setInterval(() => {
        this.countdown--

        if (this.countdown <= 0) {
          // Reiniciar contagem imediatamente para continuar rodando
          this.countdown = this.intervalo
          
          // Executar todos os monitoramentos (sem parar o countdown)
          this.executarTodosAutomaticamente()
        }
      }, 1000)
    },

    pararCountdown() {
      if (this.countdownInterval) {
        clearInterval(this.countdownInterval)
        this.countdownInterval = null
      }
      this.countdown = 0
    },

    async executarTodosAutomaticamente() {
      // Se já estiver executando, não executar novamente
      if (this.executando) {
        return
      }

      this.executando = true
      this.progresso = {
        atual: 0,
        total: 0,
        percentual: 0,
        monitoramento: null,
        sucessos: 0,
        falhas: 0,
      }

      try {
        // Criar worker se não existir
        if (!this.worker) {
          this.worker = new Worker(new URL('../workers/monitoramento-worker.js', import.meta.url), {
            type: 'module',
          })

          // Configurar handlers do worker
          this.worker.onmessage = (e) => {
            const { type, progress, result, error } = e.data

            if (type === 'progress') {
              this.progresso = progress
            } else if (type === 'complete') {
              this.executando = false
              this.progresso = {
                atual: 0,
                total: 0,
                percentual: 0,
                monitoramento: null,
                sucessos: 0,
                falhas: 0,
              }

              if (result.success) {
                const data = result.data

                // Notificação discreta via callback
                if (this.notifyCallback) {
                  this.notifyCallback({
                    type: 'positive',
                    message: `Execução automática: ${data.total_monitoramentos} monitoramentos, ${data.sucessos} sucessos, ${data.falhas} falhas.`,
                    timeout: 3000,
                    position: 'top',
                  })
                }
              }

              // Não precisa reiniciar o countdown, ele já está rodando
              // Apenas garantir que continue se o auto estiver ativo
              if (this.ativo && !this.countdownInterval) {
                this.iniciarCountdown()
              }
            } else if (type === 'error') {
              this.executando = false
              this.progresso = {
                atual: 0,
                total: 0,
                percentual: 0,
                monitoramento: null,
                sucessos: 0,
                falhas: 0,
              }

              if (this.notifyCallback) {
                this.notifyCallback({
                  type: 'negative',
                  message: error.message || 'Erro na execução automática',
                  timeout: 3000,
                })
              }

              // Não precisa reiniciar o countdown, ele já está rodando
              // Apenas garantir que continue se o auto estiver ativo
              if (this.ativo && !this.countdownInterval) {
                this.iniciarCountdown()
              }
            }
          }

          this.worker.onerror = (error) => {
            console.error('Erro no worker:', error)
            this.executando = false
            this.progresso = {
              atual: 0,
              total: 0,
              percentual: 0,
              monitoramento: null,
              sucessos: 0,
              falhas: 0,
            }

            if (this.notifyCallback) {
              this.notifyCallback({
                type: 'negative',
                message: 'Erro ao executar monitoramentos em background',
                timeout: 3000,
              })
            }

            // Não precisa reiniciar o countdown, ele já está rodando
            // Apenas garantir que continue se o auto estiver ativo
            if (this.ativo && !this.countdownInterval) {
              this.iniciarCountdown()
            }
          }
        }

        // Obter token e URL base
        const authStore = useAuthStore()
        const token = authStore.token || localStorage.getItem('auth_token')
        const apiBaseURL = api.defaults.baseURL

        // Iniciar execução no worker
        this.worker.postMessage({
          action: 'runAllMonitoramentos',
          data: {
            apiBaseURL,
            token,
          },
        })
      } catch (error) {
        console.error('Erro ao iniciar worker:', error)
        this.executando = false
        this.progresso = {
          atual: 0,
          total: 0,
          percentual: 0,
          monitoramento: null,
          sucessos: 0,
          falhas: 0,
        }

        if (this.notifyCallback) {
          this.notifyCallback({
            type: 'negative',
            message: 'Erro ao iniciar execução em background',
            timeout: 3000,
          })
        }

        // Não precisa reiniciar o countdown, ele já está rodando
        // Apenas garantir que continue se o auto estiver ativo
        if (this.ativo && !this.countdownInterval) {
          this.iniciarCountdown()
        }
      }
    },

    toggleAutoExecutar(valor) {
      this.ativo = valor
      if (valor) {
        this.iniciarCountdown()
      } else {
        this.pararCountdown()
      }
    },

    updateIntervalo(novoIntervalo) {
      if (novoIntervalo < 10) {
        this.intervalo = 10
      } else if (novoIntervalo > 3600) {
        this.intervalo = 3600
      } else {
        this.intervalo = novoIntervalo
      }

      // Se estiver ativo, atualizar o intervalo mas manter o countdown rodando
      // Apenas ajustar o valor se o countdown estiver zerado ou próximo
      if (this.ativo && this.countdownInterval) {
        // Se o countdown estiver muito baixo ou zerado, reiniciar com novo valor
        if (this.countdown <= 0 || this.countdown > novoIntervalo) {
          this.countdown = this.intervalo
        }
      } else if (this.ativo) {
        // Se não estiver rodando, iniciar
        this.iniciarCountdown()
      }
    },

    limpar() {
      this.pararCountdown()
      this.ativo = false
      this.countdown = 0
      
      // Terminar worker se estiver executando
      if (this.worker) {
        this.worker.terminate()
        this.worker = null
      }
      
      this.executando = false
      this.progresso = {
        atual: 0,
        total: 0,
        percentual: 0,
        monitoramento: null,
        sucessos: 0,
        falhas: 0,
      }
    },
  },
})
