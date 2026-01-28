<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar APIs</div>
        <div class="text-caption text-grey-7">Lista de APIs cadastradas</div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="primary"
          icon="add"
          label="Nova API"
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
              placeholder="Buscar por nome, URL ou descrição..."
              outlined
              dense
              clearable
              @keyup.enter="loadApis"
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
              @update:model-value="loadApis"
            />
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filterTipoAuth"
              :options="tipoAuthOptions"
              label="Tipo de Autenticação"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadApis"
            />
          </div>
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadApis"
              :loading="apiStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela de APIs -->
    <q-card>
      <q-table
        :rows="apiStore.apis"
        :columns="columns"
        :loading="apiStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhuma API encontrada"
        loading-label="Carregando APIs..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-tipo_autenticacao="props">
          <q-td :props="props">
            <q-badge :color="getAuthColor(props.value)">
              {{ getAuthLabel(props.value) }}
            </q-badge>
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
              icon="edit"
              color="primary"
              @click="editApi(props.row)"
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
                {{ pagination.rowsNumber === 1 ? 'API' : 'APIs' }}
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
import { useApiStore } from 'src/stores/api-store'

const router = useRouter()
const $q = useQuasar()
const apiStore = useApiStore()

const search = ref('')
const filterAtivo = ref(null)
const filterTipoAuth = ref(null)
const currentPageInput = ref(1)

const statusOptions = [
  { label: 'Ativo', value: true },
  { label: 'Inativo', value: false },
]

const tipoAuthOptions = [
  { label: 'Nenhuma', value: 'none' },
  { label: 'API Key', value: 'api_key' },
  { label: 'Bearer Token', value: 'bearer' },
  { label: 'Basic Auth', value: 'basic' },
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
    name: 'url_base',
    label: 'URL Base',
    field: 'url_base',
    align: 'left',
    sortable: true,
  },
  {
    name: 'versao',
    label: 'Versão',
    field: 'versao',
    align: 'left',
    sortable: true,
  },
  {
    name: 'tipo_autenticacao',
    label: 'Autenticação',
    field: 'tipo_autenticacao',
    align: 'center',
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

const getAuthLabel = (tipo) => {
  const labels = {
    none: 'Nenhuma',
    api_key: 'API Key',
    bearer: 'Bearer',
    basic: 'Basic',
  }
  return labels[tipo] || tipo
}

const getAuthColor = (tipo) => {
  const colors = {
    none: 'grey',
    api_key: 'blue',
    bearer: 'purple',
    basic: 'orange',
  }
  return colors[tipo] || 'grey'
}

const loadApis = async () => {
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

  if (filterTipoAuth.value) {
    params.tipo_autenticacao = filterTipoAuth.value
  }

  const result = await apiStore.fetchApis(params)
  if (result.success) {
    pagination.value.rowsNumber = apiStore.pagination.total
    pagination.value.page = apiStore.pagination.page
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadApis()
}

const changeRowsPerPage = () => {
  pagination.value.page = 1
  loadApis()
}

const goToFirstPage = () => {
  pagination.value.page = 1
  currentPageInput.value = 1
  loadApis()
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    loadApis()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    loadApis()
  }
}

const goToLastPage = () => {
  pagination.value.page = totalPages.value
  currentPageInput.value = totalPages.value
  loadApis()
}

const goToPage = () => {
  const page = parseInt(currentPageInput.value)
  if (page >= 1 && page <= totalPages.value) {
    pagination.value.page = page
    loadApis()
  } else {
    currentPageInput.value = pagination.value.page
  }
}

const goToCreate = () => {
  router.push('/dashboard/apis/create')
}

const editApi = (api) => {
  router.push(`/dashboard/apis/${api.id}/edit`)
}

const confirmDelete = (api) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir a API "${api.nome}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await apiStore.deleteApi(api.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'API excluída com sucesso!',
      })
      loadApis()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir API',
      })
    }
  })
}

onMounted(() => {
  loadApis()
})
</script>
