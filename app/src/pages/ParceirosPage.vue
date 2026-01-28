<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Parceiros</div>
        <div class="text-caption text-grey-7">Lista de parceiros do sistema</div>
      </div>
      <div class="col-auto">
        <q-btn
          color="primary"
          icon="add"
          label="Novo Parceiro"
          @click="goToCreate"
          unelevated
        />
      </div>
    </div>

    <!-- Barra de busca -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-gutter-md items-end">
          <div class="col-12 col-sm-6">
            <q-input
              v-model="search"
              placeholder="Buscar por nome, descrição ou email..."
              outlined
              dense
              clearable
              @keyup.enter="loadParceiros"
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
              @update:model-value="loadParceiros"
            />
          </div>
          <div class="col-12 col-sm-3">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadParceiros"
              :loading="parceiroStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela de parceiros -->
    <q-card>
      <q-table
        :rows="parceiroStore.parceiros"
        :columns="columns"
        :loading="parceiroStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum parceiro encontrado"
        loading-label="Carregando parceiros..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-logo="props">
          <q-td :props="props">
            <q-avatar v-if="props.value" size="50px">
              <img :src="getLogoUrl(props.value)" />
            </q-avatar>
            <q-icon v-else name="image" size="30px" color="grey-5" />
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
              @click="editParceiro(props.row)"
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
                {{ pagination.rowsNumber === 1 ? 'parceiro' : 'parceiros' }}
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
import { useParceiroStore } from 'src/stores/parceiro-store'

const router = useRouter()
const $q = useQuasar()
const parceiroStore = useParceiroStore()

const search = ref('')
const filterAtivo = ref(null)
const currentPageInput = ref(1)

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
    name: 'logo',
    label: 'Logo',
    field: 'logo',
    align: 'center',
    sortable: false,
  },
  {
    name: 'nome',
    label: 'Nome',
    field: 'nome',
    align: 'left',
    sortable: true,
  },
  {
    name: 'descricao',
    label: 'Descrição',
    field: 'descricao',
    align: 'left',
    sortable: false,
    format: (val) => val ? (val.length > 50 ? val.substring(0, 50) + '...' : val) : '-',
  },
  {
    name: 'email',
    label: 'E-mail',
    field: 'email',
    align: 'left',
    sortable: true,
  },
  {
    name: 'telefone',
    label: 'Telefone',
    field: 'telefone',
    align: 'left',
    sortable: false,
  },
  {
    name: 'site',
    label: 'Site',
    field: 'site',
    align: 'left',
    sortable: false,
    format: (val) => val || '-',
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

const getLogoUrl = (logo) => {
  if (!logo) return ''
  if (logo.startsWith('http')) return logo
  return `${import.meta.env.VITE_API_URL}/storage/${logo}`
}

const loadParceiros = async () => {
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

  const result = await parceiroStore.fetchParceiros(params)
  if (result.success) {
    pagination.value.rowsNumber = parceiroStore.pagination.total
    pagination.value.page = parceiroStore.pagination.page
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadParceiros()
}

const changeRowsPerPage = () => {
  pagination.value.page = 1
  loadParceiros()
}

const goToFirstPage = () => {
  pagination.value.page = 1
  currentPageInput.value = 1
  loadParceiros()
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    loadParceiros()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    loadParceiros()
  }
}

const goToLastPage = () => {
  pagination.value.page = totalPages.value
  currentPageInput.value = totalPages.value
  loadParceiros()
}

const goToPage = () => {
  const page = parseInt(currentPageInput.value)
  if (page >= 1 && page <= totalPages.value) {
    pagination.value.page = page
    loadParceiros()
  } else {
    currentPageInput.value = pagination.value.page
  }
}

const goToCreate = () => {
  router.push('/dashboard/parceiros/create')
}

const editParceiro = (parceiro) => {
  router.push(`/dashboard/parceiros/${parceiro.id}/edit`)
}

const confirmDelete = (parceiro) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o parceiro "${parceiro.nome}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await parceiroStore.deleteParceiro(parceiro.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Parceiro excluído com sucesso!',
      })
      loadParceiros()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir parceiro',
      })
    }
  })
}

onMounted(() => {
  loadParceiros()
})
</script>