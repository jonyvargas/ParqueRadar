<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Falhas de Monitoramento</div>
        <div class="text-caption text-grey-7">
          Visualize e gerencie todas as falhas ocorridas durante o monitoramento
        </div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="primary"
          icon="refresh"
          label="Atualizar"
          @click="loadFalhas"
          :loading="falhaStore.loading"
          unelevated
        />
      </div>
    </div>

    <!-- Estatísticas -->
    <div class="row q-gutter-md q-mb-md">
      <q-card class="col-12 col-sm-3">
        <q-card-section>
          <div class="text-h6 text-grey-7">Total</div>
          <div class="text-h4 text-weight-bold">{{ falhaStore.estatisticas.total }}</div>
        </q-card-section>
      </q-card>
      <q-card class="col-12 col-sm-3">
        <q-card-section>
          <div class="text-h6 text-grey-7">Pendentes</div>
          <div class="text-h4 text-weight-bold text-negative">
            {{ falhaStore.estatisticas.pendentes }}
          </div>
        </q-card-section>
      </q-card>
      <q-card class="col-12 col-sm-3">
        <q-card-section>
          <div class="text-h6 text-grey-7">Resolvidas</div>
          <div class="text-h4 text-weight-bold text-positive">
            {{ falhaStore.estatisticas.resolvidas }}
          </div>
        </q-card-section>
      </q-card>
    </div>

    <!-- Filtros -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-gutter-md items-end">
          <div class="col-12 col-sm-4">
            <q-input
              v-model="search"
              placeholder="Buscar por título, mensagem ou entidade..."
              outlined
              dense
              clearable
              @keyup.enter="loadFalhas"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filterResolvida"
              :options="statusOptions"
              label="Status"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadFalhas"
            />
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filterTipo"
              :options="tipoOptions"
              label="Tipo"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadFalhas"
            />
          </div>
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadFalhas"
              :loading="falhaStore.loading"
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
        :rows="falhaStore.falhas"
        :columns="columns"
        :loading="falhaStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhuma falha encontrada"
        loading-label="Carregando falhas..."
        :rows-per-page-options="[10, 20, 50, 100]"
        binary-state-sort
        hide-pagination
        flat
        :grid="$q.screen.xs"
      >
        <template v-slot:no-data="{ message }">
          <div class="full-width row flex-center items-center q-gutter-sm q-pa-lg">
            <q-icon name="error_outline" size="2em" color="grey-5" />
            <span class="text-grey-6">{{ message }}</span>
          </div>
        </template>
        <template v-slot:body-cell-titulo="props">
          <q-td :props="props">
            <div class="text-weight-medium">{{ props.value }}</div>
            <div class="text-caption text-grey-7" style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
              {{ props.row.mensagem }}
            </div>
          </q-td>
        </template>

        <template v-slot:body-cell-monitoramento="props">
          <q-td :props="props">
            <div v-if="props.row.monitoramento" class="text-weight-medium">
              {{ props.row.monitoramento.nome }}
            </div>
            <div v-else class="text-grey-6">N/A</div>
          </q-td>
        </template>

        <template v-slot:body-cell-entity="props">
          <q-td :props="props">
            <div v-if="props.row.entity_name" class="text-weight-medium">
              {{ props.row.entity_name }}
            </div>
            <div v-else-if="props.row.entity_id" class="text-caption text-grey-7">
              {{ props.row.entity_id }}
            </div>
            <div v-else class="text-grey-6">N/A</div>
          </q-td>
        </template>

        <template v-slot:body-cell-tipo="props">
          <q-td :props="props">
            <q-badge
              :color="getTipoColor(props.value)"
              :label="props.value"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-resolvida="props">
          <q-td :props="props">
            <q-badge
              :color="props.value ? 'positive' : 'negative'"
              :label="props.value ? 'Resolvida' : 'Pendente'"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <div class="row q-gutter-xs">
              <q-btn
                v-if="!props.row.resolvida"
                flat
                dense
                round
                icon="check"
                color="positive"
                @click="marcarComoResolvida(props.row)"
              >
                <q-tooltip>Marcar como resolvida</q-tooltip>
              </q-btn>
              <q-btn
                flat
                dense
                round
                icon="visibility"
                color="primary"
                @click="verDetalhes(props.row)"
              >
                <q-tooltip>Ver detalhes</q-tooltip>
              </q-btn>
              <q-btn
                flat
                dense
                round
                icon="delete"
                color="negative"
                @click="deletarFalha(props.row)"
              >
                <q-tooltip>Excluir</q-tooltip>
              </q-btn>
            </div>
          </q-td>
        </template>
      </q-table>

      <!-- Paginação -->
      <div class="row justify-between items-center q-pa-md">
        <div class="col-auto">
          <div class="text-body2 text-grey-7">
            Mostrando {{ (pagination.page - 1) * pagination.rowsPerPage + 1 }} a
            {{ Math.min(pagination.page * pagination.rowsPerPage, pagination.rowsNumber) }} de
            {{ pagination.rowsNumber }} registros
          </div>
        </div>
        <div class="col-auto">
          <q-pagination
            v-model="pagination.page"
            :max="falhaStore.pagination.lastPage"
            :max-pages="7"
            direction-links
            boundary-links
            @update:model-value="loadFalhas"
          />
        </div>
      </div>
    </q-card>

    <!-- Dialog de Detalhes -->
    <q-dialog v-model="showDetailsDialog" maximized>
      <q-card>
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Detalhes da Falha</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section v-if="selectedFalha" class="q-pt-md">
          <div class="row q-gutter-md">
            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section>
                  <div class="text-h6 q-mb-md">Informações Gerais</div>
                  <div class="q-mb-sm">
                    <div class="text-caption text-grey-7">Título</div>
                    <div class="text-body1">{{ selectedFalha.titulo }}</div>
                  </div>
                  <div class="q-mb-sm">
                    <div class="text-caption text-grey-7">Mensagem</div>
                    <div class="text-body2">{{ selectedFalha.mensagem }}</div>
                  </div>
                  <div class="q-mb-sm">
                    <div class="text-caption text-grey-7">Tipo</div>
                    <q-badge
                      :color="getTipoColor(selectedFalha.tipo)"
                      :label="selectedFalha.tipo"
                    />
                  </div>
                  <div class="q-mb-sm">
                    <div class="text-caption text-grey-7">Status</div>
                    <q-badge
                      :color="selectedFalha.resolvida ? 'positive' : 'negative'"
                      :label="selectedFalha.resolvida ? 'Resolvida' : 'Pendente'"
                    />
                  </div>
                  <div class="q-mb-sm" v-if="selectedFalha.status_code">
                    <div class="text-caption text-grey-7">Status Code HTTP</div>
                    <div class="text-body2">{{ selectedFalha.status_code }}</div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12 col-md-6">
              <q-card flat bordered>
                <q-card-section>
                  <div class="text-h6 q-mb-md">Entidade</div>
                  <div class="q-mb-sm" v-if="selectedFalha.entity_name">
                    <div class="text-caption text-grey-7">Nome</div>
                    <div class="text-body1">{{ selectedFalha.entity_name }}</div>
                  </div>
                  <div class="q-mb-sm" v-if="selectedFalha.entity_id">
                    <div class="text-caption text-grey-7">ID</div>
                    <div class="text-body2">{{ selectedFalha.entity_id }}</div>
                  </div>
                  <div class="q-mb-sm" v-if="selectedFalha.entity_type">
                    <div class="text-caption text-grey-7">Tipo</div>
                    <div class="text-body2">{{ selectedFalha.entity_type }}</div>
                  </div>
                  <div class="q-mb-sm" v-if="selectedFalha.monitoramento">
                    <div class="text-caption text-grey-7">Monitoramento</div>
                    <div class="text-body2">{{ selectedFalha.monitoramento.nome }}</div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12" v-if="selectedFalha.stack_trace">
              <q-card flat bordered>
                <q-card-section>
                  <div class="text-h6 q-mb-md">Stack Trace</div>
                  <pre class="text-body2" style="max-height: 300px; overflow: auto; background: #f5f5f5; padding: 10px; border-radius: 4px;">{{ selectedFalha.stack_trace }}</pre>
                </q-card-section>
              </q-card>
            </div>

            <div class="col-12" v-if="selectedFalha.contexto">
              <q-card flat bordered>
                <q-card-section>
                  <div class="text-h6 q-mb-md">Contexto</div>
                  <pre class="text-body2" style="max-height: 300px; overflow: auto; background: #f5f5f5; padding: 10px; border-radius: 4px;">{{ JSON.stringify(selectedFalha.contexto, null, 2) }}</pre>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn
            v-if="selectedFalha && !selectedFalha.resolvida"
            label="Marcar como Resolvida"
            color="positive"
            @click="marcarComoResolvida(selectedFalha)"
          />
          <q-btn label="Fechar" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import { useFalhaStore } from 'stores/falha-store'

const $q = useQuasar()
const falhaStore = useFalhaStore()

const search = ref('')
const filterResolvida = ref(null)
const filterTipo = ref(null)
const showDetailsDialog = ref(false)
const selectedFalha = ref(null)

const statusOptions = [
  { label: 'Pendentes', value: false },
  { label: 'Resolvidas', value: true },
]

const tipoOptions = [
  { label: 'API', value: 'api' },
  { label: 'Exceção', value: 'exception' },
  { label: 'Timeout', value: 'timeout' },
]

const columns = [
  {
    name: 'titulo',
    label: 'Título / Mensagem',
    field: 'titulo',
    align: 'left',
    sortable: true,
  },
  {
    name: 'monitoramento',
    label: 'Monitoramento',
    field: (row) => row.monitoramento?.nome || 'N/A',
    align: 'left',
  },
  {
    name: 'entity',
    label: 'Entidade',
    field: 'entity_name',
    align: 'left',
  },
  {
    name: 'tipo',
    label: 'Tipo',
    field: 'tipo',
    align: 'center',
    sortable: true,
  },
  {
    name: 'resolvida',
    label: 'Status',
    field: 'resolvida',
    align: 'center',
    sortable: true,
  },
  {
    name: 'created_at',
    label: 'Data',
    field: 'created_at',
    align: 'center',
    sortable: true,
    format: (val) => formatDate(val),
  },
  {
    name: 'actions',
    label: 'Ações',
    align: 'center',
  },
]

const pagination = ref({
  page: 1,
  rowsPerPage: 20,
  rowsNumber: 0,
})

const getTipoColor = (tipo) => {
  const colors = {
    api: 'negative',
    exception: 'negative',
    timeout: 'warning',
  }
  return colors[tipo] || 'grey'
}

const formatDate = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  return date.toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const loadFalhas = async () => {
  const params = {
    page: pagination.value.page,
    per_page: pagination.value.rowsPerPage,
  }

  if (search.value) {
    params.search = search.value
  }

  if (filterResolvida.value !== null) {
    params.resolvida = filterResolvida.value
  }

  if (filterTipo.value) {
    params.tipo = filterTipo.value
  }

  await falhaStore.fetchFalhas(params)
  pagination.value.rowsNumber = falhaStore.pagination.total
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadFalhas()
}

const marcarComoResolvida = async (falha) => {
  $q.dialog({
    title: 'Confirmar',
    message: 'Deseja realmente marcar esta falha como resolvida?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await falhaStore.marcarComoResolvida(falha.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Falha marcada como resolvida',
        position: 'top',
      })
      await loadFalhas()
      await falhaStore.fetchEstatisticas()
      if (showDetailsDialog.value) {
        selectedFalha.value = result.data
      }
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao marcar falha como resolvida',
        position: 'top',
      })
    }
  })
}

const verDetalhes = async (falha) => {
  const result = await falhaStore.fetchFalha(falha.id)
  if (result.success) {
    selectedFalha.value = result.data
    showDetailsDialog.value = true
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar detalhes da falha',
      position: 'top',
    })
  }
}

const deletarFalha = async (falha) => {
  $q.dialog({
    title: 'Confirmar',
    message: 'Deseja realmente excluir esta falha?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await falhaStore.deleteFalha(falha.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Falha excluída com sucesso',
        position: 'top',
      })
      await loadFalhas()
      await falhaStore.fetchEstatisticas()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir falha',
        position: 'top',
      })
    }
  })
}

onMounted(async () => {
  await loadFalhas()
  await falhaStore.fetchEstatisticas()
})
</script>
