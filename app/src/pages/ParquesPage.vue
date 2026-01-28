<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Parques / Atrações</div>
        <div class="text-caption text-grey-7">Lista de parques e atrações do sistema</div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="primary"
          icon="add"
          label="Novo Parque / Atração"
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
            <q-select
              v-model="filterDestino"
              :options="destinosOptions"
              label="Filtrar por Destino"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadParques"
            >
              <template v-slot:prepend>
                <q-icon name="place" />
              </template>
            </q-select>
          </div>
          <div class="col-12 col-sm-4">
            <q-input
              v-model="search"
              placeholder="Buscar por nome ou slug..."
              outlined
              dense
              clearable
              @keyup.enter="loadParques"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-2">
            <q-select
              v-model="filterAtivo"
              :options="statusOptions"
              label="Situação"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadParques"
            />
          </div>
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadParques"
              :loading="parqueStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela de parques -->
    <q-card>
      <q-table
        :rows="parqueStore.parques"
        :columns="columns"
        :loading="parqueStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum parque / atração encontrado"
        loading-label="Carregando parques / atrações..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-destino="props">
          <q-td :props="props">
            <div v-if="props.value">
              <div class="text-weight-medium">{{ props.value.destination_name }}</div>
              <div class="text-caption text-grey-7">{{ props.value.destination_slug }}</div>
            </div>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-ativo="props">
          <q-td :props="props">
            <q-badge :color="props.value ? 'positive' : 'negative'">
              {{ props.value ? 'Ativo' : 'Inativo' }}
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              dense
              round
              icon="monitor_heart"
              color="positive"
              @click="gerarMonitoramento(props.row)"
              class="q-mr-xs"
            >
              <q-tooltip>Gerar Monitoramento</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="sync"
              color="info"
              @click="syncFromDestino(props.row)"
              class="q-mr-xs"
            >
              <q-tooltip>Sincronizar da API</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="edit"
              color="primary"
              @click="editParque(props.row)"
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
                {{ pagination.rowsNumber === 1 ? 'parque' : 'parques' }}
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
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useParqueStore } from 'src/stores/parque-store'
import { useDestinoStore } from 'src/stores/destino-store'

const router = useRouter()
const $q = useQuasar()
const parqueStore = useParqueStore()
const destinoStore = useDestinoStore()

const search = ref('')
const filterAtivo = ref(null)
const filterDestino = ref(null)
const currentPageInput = ref(1)
const destinosOptions = ref([])

const statusOptions = [
  { label: 'Ativo', value: true },
  { label: 'Inativo', value: false },
]

const columns = [
  {
    name: 'park_name',
    label: 'Nome',
    field: 'park_name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'park_slug',
    label: 'Slug',
    field: 'park_slug',
    align: 'left',
    sortable: true,
  },
  {
    name: 'destino',
    label: 'Destino',
    field: (row) => row.destino,
    align: 'left',
    sortable: false,
  },
  {
    name: 'timezone',
    label: 'Fuso Horário',
    field: 'timezone',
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
    pagination.value.rowsNumber / pagination.value.rowsPerPage
  )
})

const loadDestinos = async () => {
  const result = await destinoStore.fetchDestinos({ per_page: 100 })
  if (result.success) {
    destinosOptions.value = destinoStore.destinos.map((d) => ({
      label: d.destination_name,
      value: d.id,
    }))
  }
}

const loadParques = async () => {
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

  if (filterDestino.value) {
    params.destino_id = filterDestino.value
  }

  const result = await parqueStore.fetchParques(params)
  if (result.success) {
    pagination.value.rowsNumber = parqueStore.pagination.total
    pagination.value.page = parqueStore.pagination.page
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadParques()
}

const changeRowsPerPage = () => {
  pagination.value.page = 1
  loadParques()
}

const goToFirstPage = () => {
  pagination.value.page = 1
  currentPageInput.value = 1
  loadParques()
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    loadParques()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    loadParques()
  }
}

const goToLastPage = () => {
  pagination.value.page = totalPages.value
  currentPageInput.value = totalPages.value
  loadParques()
}

const goToPage = () => {
  const page = parseInt(currentPageInput.value)
  if (page >= 1 && page <= totalPages.value) {
    pagination.value.page = page
    loadParques()
  } else {
    currentPageInput.value = pagination.value.page
  }
}

const goToCreate = () => {
  router.push('/dashboard/parques/create')
}

const editParque = (parque) => {
  router.push(`/dashboard/parques/${parque.id}/edit`)
}

const gerarMonitoramento = (parque) => {
  // Redirecionar para a página de criação de monitoramento com o parque pré-selecionado
  router.push(`/dashboard/monitoramentos/create?parque_id=${parque.id}`)
}

const syncFromDestino = async (parque) => {
  if (!parque.destino_id) {
    $q.notify({
      type: 'negative',
      message: 'Parque / Atração não possui destino vinculado',
    })
    return
  }

  $q.dialog({
    title: 'Sincronizar da API',
    message: `Deseja sincronizar os parques / atrações do destino "${parque.destino?.destination_name || 'selecionado'}" a partir da API?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await parqueStore.syncFromDestino(parque.destino_id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: `Sincronização concluída! ${result.data.created} criados, ${result.data.updated} atualizados.`,
        timeout: 5000,
      })
      loadParques()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao sincronizar',
      })
    }
  })
}

const confirmDelete = (parque) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o parque / atração "${parque.park_name}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await parqueStore.deleteParque(parque.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Parque / Atração excluído com sucesso!',
      })
      loadParques()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir parque',
      })
    }
  })
}

onMounted(() => {
  loadDestinos()
  loadParques()
})
</script>
