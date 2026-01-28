<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Perfis</div>
        <div class="text-caption text-grey-7">Lista de perfis cadastrados</div>
      </div>
      <div class="col-auto">
        <q-btn
          color="primary"
          icon="add"
          label="Novo Perfil"
          @click="goToCreate"
          unelevated
        />
      </div>
    </div>

    <!-- Tabela -->
    <q-card>
      <q-table
        :rows="perfilStore.perfis"
        :columns="columns"
        :loading="perfilStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum perfil encontrado"
        loading-label="Carregando perfis..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-ativo="props">
          <q-td :props="props">
            <q-badge :color="props.value ? 'positive' : 'negative'">
              {{ props.value ? 'Ativo' : 'Inativo' }}
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-paginas_permitidas="props">
          <q-td :props="props">
            <div class="text-caption">
              {{ (props.value || []).length }} página(s)
            </div>
            <div class="text-caption text-grey-6">
              {{ (props.value || []).slice(0, 3).join(', ') }}
              <span v-if="(props.value || []).length > 3">...</span>
            </div>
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
              @click="editPerfil(props.row)"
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
      </q-table>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { usePerfilStore } from 'stores/perfil-store'

const router = useRouter()
const $q = useQuasar()
const perfilStore = usePerfilStore()

const pagination = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
  sortBy: 'id',
  descending: false,
})

const columns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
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
  },
  {
    name: 'paginas_permitidas',
    label: 'Páginas Permitidas',
    field: 'paginas_permitidas',
    align: 'left',
    sortable: false,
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
  },
]

const onRequest = (props) => {
  pagination.value = props.pagination
  fetchPerfis(props)
}

const fetchPerfis = async (props = {}) => {
  const params = {
    page: props.pagination?.page || pagination.value.page,
    per_page: props.pagination?.rowsPerPage || pagination.value.rowsPerPage,
  }

  const result = await perfilStore.fetchPerfis(params)

  if (result.success) {
    pagination.value.rowsNumber = perfilStore.pagination.total
    pagination.value.page = perfilStore.pagination.page
    pagination.value.rowsPerPage = perfilStore.pagination.perPage
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar perfis',
      position: 'top',
    })
  }
}

const goToCreate = () => {
  router.push('/dashboard/admin/perfis/create')
}

const editPerfil = (perfil) => {
  router.push(`/dashboard/admin/perfis/${perfil.id}/edit`)
}

const confirmDelete = (perfil) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o perfil "${perfil.nome}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await perfilStore.deletePerfil(perfil.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Perfil excluído com sucesso',
        position: 'top',
      })
      fetchPerfis()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir perfil',
        position: 'top',
      })
    }
  })
}

onMounted(() => {
  fetchPerfis()
})
</script>
