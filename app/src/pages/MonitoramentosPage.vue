<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Monitoração de Atrações</div>
        <div class="text-caption text-grey-7">
          Configure monitorias de tempo ao vivo para atrações e shows
        </div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="positive"
          icon="play_arrow"
          label="Executar Todos"
          @click="handleRunAll"
          :loading="monitoramentoStore.loading"
          unelevated
        />
        <q-btn
          color="primary"
          icon="add"
          label="Novo Monitoramento"
          @click="goToCreate"
          unelevated
        />
      </div>
    </div>

    <!-- Filtros -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-gutter-md items-end">
          <div class="col-12 col-sm-4">
            <q-input
              v-model="search"
              placeholder="Buscar por nome ou descrição..."
              outlined
              dense
              clearable
              @keyup.enter="loadMonitoramentos"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filterAtivo"
              :options="statusOptions"
              label="Situação"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadMonitoramentos"
            />
          </div>
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadMonitoramentos"
              :loading="monitoramentoStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela -->
    <q-card>
      <q-table
        :rows="monitoramentoStore.monitoramentos"
        :columns="columns"
        :loading="monitoramentoStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum monitoramento encontrado"
        loading-label="Carregando monitoramentos..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-parque="props">
          <q-td :props="props">
            <div v-if="props.row.parque">
              <div class="text-weight-medium">
                {{ props.row.parque.park_name }}
              </div>
              <div class="text-caption text-grey-7">
                {{ props.row.parque.park_slug }}
              </div>
            </div>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-entidades="props">
          <q-td :props="props">
            <q-btn
              flat
              dense
              :label="`${(props.row.entidades || []).length} entidades`"
              color="primary"
              outline
              @click="showEntidadesModal(props.row)"
              no-caps
              style="min-width: 120px"
            >
              <q-tooltip>Clique para ver as entidades</q-tooltip>
            </q-btn>
          </q-td>
        </template>

        <template v-slot:body-cell-ativo="props">
          <q-td :props="props">
            <q-badge :color="props.value ? 'positive' : 'negative'">
              {{ props.value ? 'Ativo' : 'Inativo' }}
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-periodo="props">
          <q-td :props="props">
            <div>
              <div>
                Início:
                <strong>
                  {{
                    props.row.inicio_em
                      ? new Date(props.row.inicio_em).toLocaleString('pt-BR')
                      : '-'
                  }}
                </strong>
              </div>
              <div>
                Fim:
                <strong>
                  {{
                    props.row.fim_em
                      ? new Date(props.row.fim_em).toLocaleString('pt-BR')
                      : '-'
                  }}
                </strong>
              </div>
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-ultima_execucao="props">
          <q-td :props="props">
            {{
              props.row.ultima_execucao_em
                ? new Date(props.row.ultima_execucao_em).toLocaleString(
                    'pt-BR',
                  )
                : '-'
            }}
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              dense
              round
              icon="play_arrow"
              color="info"
              @click="runNow(props.row)"
              class="q-mr-xs"
            >
              <q-tooltip>Executar agora</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="edit"
              color="primary"
              @click="editMonitoramento(props.row)"
              class="q-mr-xs"
            >
              <q-tooltip>Editar</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="delete"
              color="negative"
              @click="confirmDelete(props.row)"
            >
              <q-tooltip>Excluir</q-tooltip>
            </q-btn>
          </q-td>
        </template>

        <template v-slot:bottom>
          <div class="row full-width items-center justify-between q-pa-md">
            <div class="col-auto">
              <div class="text-body2 text-grey-7">
                Mostrando
                <strong>{{ startRecord }}</strong>
                até
                <strong>{{ endRecord }}</strong>
                de
                <strong>{{ pagination.rowsNumber }}</strong>
                {{
                  pagination.rowsNumber === 1
                    ? 'monitoramento'
                    : 'monitoramentos'
                }}
              </div>
            </div>

            <div class="col-auto row items-center q-gutter-sm">
              <div class="row items-center q-gutter-xs">
                <span class="text-body2 text-grey-7">Itens por página:</span>
                <q-select
                  v-model="pagination.rowsPerPage"
                  :options="[10, 15, 25, 50]"
                  dense
                  outlined
                  style="min-width: 80px"
                  @update:model-value="changeRowsPerPage"
                />
              </div>
              <q-separator vertical />
              <div class="row items-center q-gutter-xs">
                <q-btn
                  flat
                  dense
                  round
                  icon="first_page"
                  :disable="pagination.page === 1"
                  @click="goToFirstPage"
                />
                <q-btn
                  flat
                  dense
                  round
                  icon="chevron_left"
                  :disable="pagination.page === 1"
                  @click="goToPreviousPage"
                />
                <div class="row items-center q-gutter-xs q-px-sm">
                  <span class="text-body2">Página</span>
                  <q-input
                    v-model.number="currentPageInput"
                    type="number"
                    dense
                    outlined
                    style="width: 70px"
                    :min="1"
                    :max="totalPages"
                    @update:model-value="goToPage"
                  />
                  <span class="text-body2">de {{ totalPages }}</span>
                </div>
                <q-btn
                  flat
                  dense
                  round
                  icon="chevron_right"
                  :disable="pagination.page >= totalPages"
                  @click="goToNextPage"
                />
                <q-btn
                  flat
                  dense
                  round
                  icon="last_page"
                  :disable="pagination.page >= totalPages"
                  @click="goToLastPage"
                />
              </div>
            </div>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Modal de Entidades -->
    <q-dialog v-model="showEntidadesDialog" persistent>
      <q-card style="min-width: 800px; max-width: 90vw; max-height: 80vh">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Entidades Monitoradas</div>
          <q-space />
          <q-btn icon="close" flat round dense @click="showEntidadesDialog = false" />
        </q-card-section>

        <q-card-section class="q-pt-md">
          <div v-if="selectedMonitoramento">
            <div class="text-subtitle2 q-mb-md">
              <strong>Monitoramento:</strong> {{ selectedMonitoramento.nome }}
            </div>
            <div class="text-caption text-grey-7 q-mb-md">
              Total: {{ (selectedMonitoramento.entidades || []).length }} entidades
            </div>
            <div
              v-if="
                selectedMonitoramento.entidades &&
                selectedMonitoramento.entidades.length > 0
              "
            >
              <q-table
                :rows="selectedMonitoramento.entidades"
                :columns="entidadesColumns"
                row-key="id"
                flat
                :rows-per-page-options="[10, 25, 50, 100]"
                :pagination="{
                  rowsPerPage: 25,
                }"
                no-data-label="Nenhuma entidade encontrada"
                style="max-height: 60vh"
              >
                <template v-slot:body-cell-ativo="props">
                  <q-td :props="props">
                    <q-badge
                      :color="props.value !== false ? 'positive' : 'negative'"
                      :label="props.value !== false ? 'Ativo' : 'Inativo'"
                    />
                  </q-td>
                </template>

                <template v-slot:body-cell-entityType="props">
                  <q-td :props="props">
                    <q-badge
                      v-if="props.value"
                      color="info"
                      outline
                      :label="props.value"
                    />
                    <span v-else class="text-grey-5">-</span>
                  </q-td>
                </template>

                <template v-slot:body-cell-actions="props">
                  <q-td :props="props">
                    <q-btn
                      flat
                      dense
                      round
                      icon="history"
                      color="primary"
                      @click="showHistoricoEntidade(props.row)"
                    >
                      <q-tooltip>Ver histórico (últimos 10 registros)</q-tooltip>
                    </q-btn>
                  </q-td>
                </template>
              </q-table>
            </div>
            <div v-else class="text-center q-pa-xl">
              <q-icon name="info" size="48px" color="grey-5" />
              <div class="text-body1 text-grey-7 q-mt-md">
                Nenhuma entidade configurada para este monitoramento
              </div>
            </div>
          </div>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn
            flat
            label="Fechar"
            color="primary"
            @click="showEntidadesDialog = false"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Modal de Histórico da Entidade -->
    <q-dialog v-model="showHistoricoDialog" persistent>
      <q-card style="min-width: 900px; max-width: 90vw; max-height: 85vh">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Histórico da Entidade</div>
          <q-space />
          <q-btn icon="close" flat round dense @click="showHistoricoDialog = false" />
        </q-card-section>

        <q-card-section class="q-pt-md">
          <div v-if="historicoEntidade && selectedMonitoramento">
            <div class="text-subtitle2 q-mb-sm">
              <strong>Monitoramento:</strong> {{ selectedMonitoramento.nome }}
            </div>
            <div class="text-subtitle2 q-mb-md">
              <strong>Entidade:</strong> {{ historicoEntidade.name || historicoEntidade.id }}
            </div>
            <div class="text-caption text-grey-7 q-mb-md">
              Exibindo os últimos 10 registros
            </div>

            <div v-if="loadingHistorico" class="text-center q-pa-xl">
              <q-spinner color="primary" size="3em" />
              <div class="text-body2 text-grey-7 q-mt-md">Carregando histórico...</div>
            </div>

            <div v-else-if="historicoRegistros.length === 0" class="text-center q-pa-xl">
              <q-icon name="info" size="48px" color="grey-5" />
              <div class="text-body1 text-grey-7 q-mt-md">
                Nenhum registro encontrado para esta entidade
              </div>
            </div>

            <q-table
              v-else
              :rows="historicoRegistros"
              :columns="historicoColumns"
              row-key="id"
              flat
              :pagination="{ rowsPerPage: 10 }"
              hide-pagination
              style="max-height: 60vh"
            >
              <template v-slot:body-cell-status="props">
                <q-td :props="props">
                  <q-badge
                    v-if="props.value"
                    :color="getStatusColor(props.value)"
                    :label="props.value"
                  />
                  <span v-else class="text-grey-5">-</span>
                </q-td>
              </template>

              <template v-slot:body-cell-wait_time="props">
                <q-td :props="props">
                  <!-- Se for SHOW, mostrar showtimes -->
                  <div
                    v-if="props.row.entity_type === 'SHOW' || props.row.payload?.entityType === 'SHOW'"
                  >
                    <div v-if="formatShowtimes(props.row.payload)">
                      <q-badge color="info" outline>
                        <q-icon name="schedule" size="14px" class="q-mr-xs" />
                        {{ formatShowtimes(props.row.payload) }}
                      </q-badge>
                    </div>
                    <span v-else class="text-grey-5">-</span>
                  </div>
                  <!-- Se for ATTRACTION, mostrar tempo de espera -->
                  <div v-else>
                    <div v-if="getWaitTime(props.row.payload) !== null">
                      <q-badge color="primary" outline>
                        {{ getWaitTime(props.row.payload) }} min
                      </q-badge>
                    </div>
                    <span v-else class="text-grey-5">-</span>
                  </div>
                </q-td>
              </template>

              <template v-slot:body-cell-variacao_espera="props">
                <q-td :props="props">
                  <!-- Não mostrar variação para SHOW -->
                  <div
                    v-if="props.row.entity_type === 'SHOW' || props.row.payload?.entityType === 'SHOW'"
                  >
                    <span class="text-grey-5">-</span>
                  </div>
                  <!-- Mostrar variação para ATTRACTION -->
                  <div v-else>
                    <div
                      v-if="
                        props.row.variacao_espera !== null &&
                        props.row.variacao_espera !== undefined
                      "
                    >
                      <q-badge
                        :color="
                          props.row.variacao_espera > 0
                            ? 'negative'
                            : props.row.variacao_espera < 0
                              ? 'positive'
                              : 'grey'
                      "
                        :outline="props.row.variacao_espera === 0"
                      >
                        <q-icon
                          :name="
                            props.row.variacao_espera > 0
                              ? 'arrow_upward'
                              : props.row.variacao_espera < 0
                                ? 'arrow_downward'
                                : 'remove'
                          "
                          size="14px"
                          class="q-mr-xs"
                        />
                        {{ formatVariacao(props.row.variacao_espera) }}
                      </q-badge>
                    </div>
                    <span v-else class="text-grey-5">-</span>
                  </div>
                </q-td>
              </template>

              <template v-slot:body-cell-coletado_em="props">
                <q-td :props="props">
                  {{
                    props.value
                      ? new Date(props.value).toLocaleString('pt-BR')
                      : '-'
                  }}
                </q-td>
              </template>
            </q-table>
          </div>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn
            flat
            label="Fechar"
            color="primary"
            @click="showHistoricoDialog = false"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useMonitoramentoStore } from 'src/stores/monitoramento-store'
import { useAutoExecucaoStore } from 'src/stores/auto-execucao-store'

const router = useRouter()
const $q = useQuasar()
const monitoramentoStore = useMonitoramentoStore()
const autoExecucaoStore = useAutoExecucaoStore()

// Função global para navegar para histórico do monitoramento
const goToMonitoramentoHistorico = (monitoramentoId) => {
  router.push(`/dashboard/monitoramentos/${monitoramentoId}/edit?tab=historico`)
  $q.dialog().hide() // Fechar o diálogo atual
}

const search = ref('')
const filterAtivo = ref(null)
const currentPageInput = ref(1)
const showEntidadesDialog = ref(false)
const selectedMonitoramento = ref(null)
const showHistoricoDialog = ref(false)
const historicoEntidade = ref(null)
const historicoRegistros = ref([])
const loadingHistorico = ref(false)

const entidadesColumns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
    style: 'width: 150px',
  },
  {
    name: 'name',
    label: 'Nome',
    field: 'name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'entityType',
    label: 'Tipo',
    field: 'entityType',
    align: 'center',
    sortable: true,
    style: 'width: 150px',
  },
  {
    name: 'ativo',
    label: 'Status',
    field: 'ativo',
    align: 'center',
    sortable: true,
    style: 'width: 100px',
  },
  {
    name: 'actions',
    label: 'Ações',
    field: 'actions',
    align: 'center',
    sortable: false,
    style: 'width: 120px',
  },
]

const statusOptions = [
  { label: 'Ativo', value: true },
  { label: 'Inativo', value: false },
]

const columns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
    style: 'width: 80px',
  },
  {
    name: 'nome',
    label: 'Nome',
    field: 'nome',
    align: 'left',
    sortable: true,
  },
  {
    name: 'parque',
    label: 'Parque / Atração',
    field: 'parque',
    align: 'left',
    sortable: false,
  },
  {
    name: 'intervalo_segundos',
    label: 'Intervalo (s)',
    field: 'intervalo_segundos',
    align: 'center',
    sortable: true,
  },
  {
    name: 'entidades',
    label: 'Entidades',
    field: 'entidades',
    align: 'center',
    sortable: false,
  },
  {
    name: 'periodo',
    label: 'Período',
    field: 'periodo',
    align: 'left',
    sortable: false,
  },
  {
    name: 'ultima_execucao',
    label: 'Última Execução',
    field: 'ultima_execucao_em',
    align: 'left',
    sortable: true,
  },
  {
    name: 'ativo',
    label: 'Situação',
    field: 'ativo',
    align: 'center',
    sortable: true,
  },
  {
    name: 'actions',
    label: 'Ações',
    field: 'actions',
    align: 'center',
    sortable: false,
  },
]

const pagination = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
})

const startRecord = computed(() => {
  return (pagination.value.page - 1) * pagination.value.rowsPerPage + 1
})

const endRecord = computed(() => {
  const end = pagination.value.page * pagination.value.rowsPerPage
  return end > pagination.value.rowsNumber
    ? pagination.value.rowsNumber
    : end
})

const totalPages = computed(() => {
  return Math.ceil(
    pagination.value.rowsNumber / pagination.value.rowsPerPage,
  )
})

const loadMonitoramentos = async () => {
  const params = {
    page: pagination.value.page,
    per_page: pagination.value.rowsPerPage,
  }

  if (search.value) {
    params.search = search.value
  }

  if (filterAtivo.value !== null) {
    params.ativo = filterAtivo.value
  }

  const result = await monitoramentoStore.fetchMonitoramentos(params)
  if (result.success) {
    pagination.value.rowsNumber = monitoramentoStore.pagination.total
    pagination.value.page = monitoramentoStore.pagination.page
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar monitoramentos',
    })
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadMonitoramentos()
}

const changeRowsPerPage = () => {
  pagination.value.page = 1
  loadMonitoramentos()
}

const goToFirstPage = () => {
  pagination.value.page = 1
  currentPageInput.value = 1
  loadMonitoramentos()
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    loadMonitoramentos()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    loadMonitoramentos()
  }
}

const goToLastPage = () => {
  pagination.value.page = totalPages.value
  currentPageInput.value = totalPages.value
  loadMonitoramentos()
}

const goToPage = () => {
  const page = parseInt(currentPageInput.value)
  if (page >= 1 && page <= totalPages.value) {
    pagination.value.page = page
    loadMonitoramentos()
  } else {
    currentPageInput.value = pagination.value.page
  }
}

const goToCreate = () => {
  router.push('/dashboard/monitoramentos/create')
}

const editMonitoramento = (monitoramento) => {
  router.push(`/dashboard/monitoramentos/${monitoramento.id}/edit`)
}

const confirmDelete = (monitoramento) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o monitoramento "${monitoramento.nome}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await monitoramentoStore.deleteMonitoramento(
      monitoramento.id,
    )
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Monitoramento excluído com sucesso!',
      })
      loadMonitoramentos()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir monitoramento',
      })
    }
  })
}

const runNow = async (monitoramento) => {
  const result = await monitoramentoStore.runMonitoramento(monitoramento.id)
  if (result.success) {
    const totalSucesso =
      result.data.resultados?.filter((r) => r.success).length || 0
    $q.notify({
      type: 'positive',
      message: `Coleta executada! Entidades com sucesso: ${totalSucesso}.`,
      timeout: 5000,
    })
    loadMonitoramentos()
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao executar monitoramento',
    })
  }
}

const showEntidadesModal = (monitoramento) => {
  selectedMonitoramento.value = monitoramento
  showEntidadesDialog.value = true
}

const historicoColumns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
    style: 'width: 80px',
  },
  {
    name: 'entity_name',
    label: 'Nome da Entidade',
    field: 'entity_name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'center',
    sortable: true,
    style: 'width: 120px',
  },
  {
    name: 'wait_time',
    label: 'Tempo de Espera / Horários',
    field: 'wait_time',
    align: 'center',
    sortable: false,
    style: 'width: 200px',
  },
  {
    name: 'variacao_espera',
    label: 'Variação de Tempo',
    field: 'variacao_espera',
    align: 'center',
    sortable: false,
    style: 'width: 180px',
  },
  {
    name: 'coletado_em',
    label: 'Coletado Em',
    field: 'coletado_em',
    align: 'left',
    sortable: true,
    style: 'width: 200px',
  },
]

const getStatusColor = (status) => {
  const statusColors = {
    OPERATING: 'positive',
    DOWN: 'negative',
    CLOSED: 'warning',
    REFURBISHMENT: 'info',
    UNKNOWN: 'grey',
  }
  return statusColors[status] || 'grey'
}

const getWaitTime = (payload) => {
  if (!payload || typeof payload !== 'object') return null

  // Tentar extrair de queue.STANDBY.waitTime
  if (payload.queue?.STANDBY?.waitTime !== undefined) {
    return payload.queue.STANDBY.waitTime
  }

  // Tentar extrair de queue.SINGLE_RIDER?.waitTime
  if (payload.queue?.SINGLE_RIDER?.waitTime !== undefined) {
    return payload.queue.SINGLE_RIDER.waitTime
  }

  // Tentar extrair de queue.RETURN_TIME?.waitTime
  if (payload.queue?.RETURN_TIME?.waitTime !== undefined) {
    return payload.queue.RETURN_TIME.waitTime
  }

  // Tentar extrair de qualquer outro tipo de fila
  if (payload.queue) {
    const queueTypes = Object.keys(payload.queue)
    for (const queueType of queueTypes) {
      if (payload.queue[queueType]?.waitTime !== undefined) {
        return payload.queue[queueType].waitTime
      }
    }
  }

  return null
}

const getShowtimes = (payload) => {
  if (!payload || typeof payload !== 'object') return null

  // Extrair showtimes do payload
  if (payload.showtimes && Array.isArray(payload.showtimes) && payload.showtimes.length > 0) {
    return payload.showtimes
  }

  return null
}

const formatShowtime = (showtime) => {
  if (!showtime) return null

  const startTime = showtime.startTime
  const endTime = showtime.endTime

  if (!startTime) return null

  try {
    const startDate = new Date(startTime)
    const startTimeStr = startDate.toLocaleTimeString('pt-BR', {
      hour: '2-digit',
      minute: '2-digit',
    })

    if (endTime && endTime !== startTime) {
      const endDate = new Date(endTime)
      const endTimeStr = endDate.toLocaleTimeString('pt-BR', {
        hour: '2-digit',
        minute: '2-digit',
      })
      return `${startTimeStr} - ${endTimeStr}`
    }

    return startTimeStr
  } catch (error) {
    console.error('Erro ao formatar showtime:', error)
    return startTime
  }
}

const formatShowtimes = (payload) => {
  const showtimes = getShowtimes(payload)
  if (!showtimes || showtimes.length === 0) return null

  return showtimes
    .map((showtime) => formatShowtime(showtime))
    .filter((time) => time !== null)
    .join(', ')
}

const formatVariacao = (variacao) => {
  if (variacao === null || variacao === undefined) return '-'
  if (variacao === 0) return '0 min'
  const sinal = variacao > 0 ? '+' : ''
  return `${sinal}${variacao} min`
}

const calcularVariacaoEspera = (registros) => {
  // Ordenar do mais antigo para o mais recente para calcular corretamente
  const registrosOrdenados = [...registros].sort((a, b) => {
    const dataA = new Date(a.coletado_em || 0)
    const dataB = new Date(b.coletado_em || 0)
    return dataA - dataB
  })

  // Calcular variação de tempo de espera para cada registro (apenas para ATTRACTIONS)
  registrosOrdenados.forEach((registro, index) => {
    const entityType = registro.entity_type || registro.payload?.entityType

    // Não calcular variação para SHOWs
    if (entityType === 'SHOW') {
      registro.variacao_espera = null
      return
    }

    const waitTimeAtual = getWaitTime(registro.payload)

    // Para todos os registros exceto o primeiro, calcular variação
    if (index > 0 && waitTimeAtual !== null) {
      const registroAnterior = registrosOrdenados[index - 1]
      const waitTimeAnterior = getWaitTime(registroAnterior.payload)

      if (waitTimeAnterior !== null) {
        registro.variacao_espera = waitTimeAtual - waitTimeAnterior
      } else {
        registro.variacao_espera = null
      }
    } else {
      // Primeiro registro não tem variação
      registro.variacao_espera = null
    }
  })

  // Inverter ordem para exibir do mais recente para o mais antigo
  return registrosOrdenados.reverse()
}

const showHistoricoEntidade = async (entidade) => {
  if (!selectedMonitoramento.value) return

  historicoEntidade.value = entidade
  showHistoricoDialog.value = true
  loadingHistorico.value = true
  historicoRegistros.value = []

  try {
    const result = await monitoramentoStore.fetchRegistros(
      selectedMonitoramento.value.id,
      {
        entity_id: entidade.id,
        per_page: 10,
      }
    )

    if (result.success && result.data.data) {
      // Calcular variação de espera para os registros
      historicoRegistros.value = calcularVariacaoEspera(result.data.data)
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao carregar histórico',
      })
    }
  } catch (error) {
    console.error('Erro ao buscar histórico:', error)
    $q.notify({
      type: 'negative',
      message: 'Erro ao carregar histórico da entidade',
    })
  } finally {
    loadingHistorico.value = false
  }
}

const handleRunAll = async () => {
  $q.dialog({
    title: 'Confirmar Execução',
    message: 'Deseja executar todos os monitoramentos ativos agora? Isso pode levar alguns segundos.',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await monitoramentoStore.runAllMonitoramentos()
    if (result.success) {
      const data = result.data
      
      // Construir lista de monitoramentos executados
      let historicoHtml = '<div style="margin-top: 15px; max-height: 400px; overflow-y: auto;">'
      historicoHtml += '<div style="font-weight: bold; margin-bottom: 10px; border-bottom: 2px solid #1976d2; padding-bottom: 8px; color: #1976d2;">Histórico de Execução:</div>'
      historicoHtml += '<ul style="list-style: none; padding: 0; margin: 0;">'
      
      if (data.resultados && data.resultados.length > 0) {
        data.resultados.forEach((item) => {
          const nome = item.monitoramento_nome || `Monitoramento #${item.monitoramento_id}`
          const sucessos = item.sucessos || 0
          const falhas = item.falhas || 0
          const erro = item.erro
          
          historicoHtml += '<li style="padding: 10px 0; border-bottom: 1px solid #e0e0e0;">'
          
          if (erro) {
            historicoHtml += `<div style="display: flex; align-items: flex-start;">
              <span style="color: red; margin-right: 10px; font-size: 1.2em; font-weight: bold;">✗</span>
              <div style="flex: 1;">
                <div style="font-weight: 600; margin-bottom: 4px;">${nome}</div>
                <div style="color: red; font-size: 0.9em; background: #ffebee; padding: 4px 8px; border-radius: 4px; margin-top: 4px;">Erro: ${erro}</div>
                <div style="margin-top: 8px;">
                  <button onclick="window.goToMonitoramentoHistorico(${item.monitoramento_id})" style="background: #1976d2; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.85em; display: inline-flex; align-items: center; gap: 4px;">
                    <span>📊</span> Ver Histórico
                  </button>
                </div>
              </div>
            </div>`
          } else {
            const statusIcon = falhas === 0 ? '✓' : '⚠'
            const statusColor = falhas === 0 ? '#4caf50' : '#ff9800'
            historicoHtml += `<div style="display: flex; align-items: flex-start;">
              <span style="color: ${statusColor}; margin-right: 10px; font-size: 1.2em; font-weight: bold;">${statusIcon}</span>
              <div style="flex: 1;">
                <div style="font-weight: 600; margin-bottom: 4px;">${nome}</div>
                <div style="font-size: 0.9em; margin-top: 4px;">
                  <span style="color: #4caf50; background: #e8f5e9; padding: 2px 8px; border-radius: 12px; margin-right: 8px;">${sucessos} sucesso(s)</span>
                  ${falhas > 0 ? `<span style="color: #f44336; background: #ffebee; padding: 2px 8px; border-radius: 12px;">${falhas} falha(s)</span>` : ''}
                </div>
                <div style="margin-top: 8px;">
                  <button onclick="window.goToMonitoramentoHistorico(${item.monitoramento_id})" style="background: #1976d2; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.85em; display: inline-flex; align-items: center; gap: 4px;">
                    <span>📊</span> Ver Histórico
                  </button>
                </div>
              </div>
            </div>`
          }
          
          historicoHtml += '</li>'
        })
      } else {
        historicoHtml += '<li style="padding: 15px; text-align: center; color: #999; font-style: italic;">Nenhum monitoramento executado</li>'
      }
      
      historicoHtml += '</ul></div>'
      
      // Expor função globalmente para uso no HTML inline
      window.goToMonitoramentoHistorico = goToMonitoramentoHistorico
      
      // Mostrar diálogo automaticamente com o histórico
      $q.dialog({
        title: 'Resultado da Execução',
        message: `
          <div>
            <div style="margin-bottom: 15px; padding: 12px; background: #f5f5f5; border-radius: 4px;">
              <p style="margin: 5px 0;"><strong>Total de Monitoramentos:</strong> ${data.total_monitoramentos}</p>
              <p style="margin: 5px 0;"><strong>Total de Entidades:</strong> ${data.total_entidades}</p>
              <p style="margin: 5px 0;"><strong>Sucessos:</strong> <span style="color: #4caf50; font-weight: bold;">${data.sucessos}</span></p>
              <p style="margin: 5px 0;"><strong>Falhas:</strong> <span style="color: #f44336; font-weight: bold;">${data.falhas}</span></p>
            </div>
            ${historicoHtml}
          </div>
        `,
        html: true,
        style: 'min-width: 600px; max-width: 800px;',
      })
      
      // Também mostrar notificação rápida
      $q.notify({
        type: 'positive',
        message: `Execução concluída! ${data.total_monitoramentos} monitoramentos, ${data.sucessos} sucessos, ${data.falhas} falhas.`,
        timeout: 5000,
        position: 'top',
      })
      
      // Atualizar lista após execução
      await loadMonitoramentos()
      
      // Se execução automática estiver ativa, reiniciar contagem
      if (autoExecucaoStore.ativo) {
        autoExecucaoStore.iniciarCountdown()
      }
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao executar todos os monitoramentos',
        timeout: 5000,
      })
      
      // Se execução automática estiver ativa, reiniciar contagem mesmo em caso de erro
      if (autoExecucaoStore.ativo) {
        autoExecucaoStore.iniciarCountdown()
      }
    }
  })
}


onMounted(() => {
  loadMonitoramentos()
  // Expor função globalmente
  window.goToMonitoramentoHistorico = goToMonitoramentoHistorico
})

onUnmounted(() => {
  // Limpar função global
  if (window.goToMonitoramentoHistorico) {
    delete window.goToMonitoramentoHistorico
  }
})
</script>






