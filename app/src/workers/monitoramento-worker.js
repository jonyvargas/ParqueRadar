// Web Worker para executar monitoramentos em thread separada
self.addEventListener('message', async function (e) {
  const { action, data } = e.data

  if (action === 'runAllMonitoramentos') {
    try {
      const apiBaseURL = data.apiBaseURL
      const token = data.token

      // Buscar lista de monitoramentos
      const monitoramentosResponse = await fetch(`${apiBaseURL}/monitoramentos`, {
        headers: {
          ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include',
      })

      if (!monitoramentosResponse.ok) {
        throw new Error('Erro ao buscar monitoramentos')
      }

      const monitoramentosData = await monitoramentosResponse.json()
      const monitoramentos = monitoramentosData.data || []
      const total = monitoramentos.length

      if (total === 0) {
        self.postMessage({
          type: 'complete',
          result: {
            success: true,
            data: {
              total_monitoramentos: 0,
              sucessos: 0,
              falhas: 0,
            },
          },
        })
        return
      }

      let sucessos = 0
      let falhas = 0

      // Executar cada monitoramento
      for (let i = 0; i < monitoramentos.length; i++) {
        const monitoramento = monitoramentos[i]
        
        try {
          // Calcular percentual
          const percentual = Math.round(((i + 1) / total) * 100)

          // Executar monitoramento individual
          const runResponse = await fetch(
            `${apiBaseURL}/monitoramentos/${monitoramento.id}/run`,
            {
              method: 'POST',
              headers: {
                ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
              },
              credentials: 'include',
            }
          )

          if (runResponse.ok) {
            sucessos++
          } else {
            falhas++
          }

          // Enviar progresso
          self.postMessage({
            type: 'progress',
            progress: {
              atual: i + 1,
              total: total,
              percentual: percentual,
              monitoramento: monitoramento.nome || monitoramento.id,
              sucessos,
              falhas,
            },
          })

          // Pequeno delay para não sobrecarregar
          await new Promise((resolve) => setTimeout(resolve, 100))
        } catch (error) {
          falhas++
          console.error(`Erro ao executar monitoramento ${monitoramento.id}:`, error)

          // Continuar com o progresso mesmo em caso de erro
          const percentual = Math.round(((i + 1) / total) * 100)
          self.postMessage({
            type: 'progress',
            progress: {
              atual: i + 1,
              total: total,
              percentual: percentual,
              monitoramento: monitoramento.nome || monitoramento.id,
              sucessos,
              falhas,
            },
          })
        }
      }

      // Enviar resultado final
      self.postMessage({
        type: 'complete',
        result: {
          success: true,
          data: {
            total_monitoramentos: total,
            sucessos,
            falhas,
          },
        },
      })
    } catch (error) {
      self.postMessage({
        type: 'error',
        error: {
          message: error.message || 'Erro ao executar monitoramentos',
        },
      })
    }
  }
})
