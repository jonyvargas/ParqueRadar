<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Perfil' : 'Novo Perfil' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações do perfil' : 'Preencha os dados do novo perfil' }}
          </div>
        </div>
      </div>
    </div>

    <q-card>
      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          <q-input
            v-model="form.nome"
            label="Nome *"
            :rules="[(val) => !!val || 'Nome é obrigatório']"
            outlined
            :loading="perfilStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="badge" />
            </template>
          </q-input>

          <q-input
            v-model="form.descricao"
            label="Descrição"
            type="textarea"
            rows="3"
            outlined
            :loading="perfilStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="description" />
            </template>
          </q-input>

          <q-separator class="q-my-md" />

          <div class="text-subtitle2 q-mb-sm">Páginas Permitidas *</div>
          <div class="text-caption text-grey-7 q-mb-md">
            Selecione as páginas que este perfil pode acessar
          </div>

          <div class="row q-col-gutter-md">
            <div
              v-for="pagina in paginasDisponiveis"
              :key="pagina.value"
              class="col-12 col-sm-6 col-md-4"
            >
              <q-checkbox
                v-model="form.paginas_permitidas"
                :val="pagina.value"
                :label="pagina.label"
                color="primary"
              />
            </div>
          </div>

          <q-separator class="q-my-md" />

          <q-toggle
            v-model="form.ativo"
            label="Perfil Ativo"
            color="positive"
          />

          <div v-if="error" class="text-negative text-caption q-mt-sm">
            {{ error }}
          </div>

          <div class="row q-mt-lg justify-end">
            <q-btn
              flat
              label="Cancelar"
              @click="goBack"
              class="q-mr-sm"
              :disable="perfilStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="perfilStore.loading"
              unelevated
            />
          </div>
        </q-form>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { usePerfilStore } from 'stores/perfil-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const perfilStore = usePerfilStore()

const isEdit = computed(() => !!route.params.id)
const perfilId = computed(() => route.params.id)

const form = ref({
  nome: '',
  descricao: '',
  paginas_permitidas: [],
  ativo: true,
})

const error = ref('')

const paginasDisponiveis = [
  { label: 'Página Inicial (/)', value: '/' },
  { label: 'Destinos (/destinos)', value: '/destinos' },
  { label: 'Atrações (/atracoes)', value: '/atracoes' },
  { label: 'Tempos ao Vivo (/tempos)', value: '/tempos' },
  { label: 'Favoritos (/favoritos)', value: '/favoritos' },
]

const loadPerfil = async () => {
  if (!isEdit.value) return

  const result = await perfilStore.fetchPerfil(perfilId.value)
  if (result.success) {
    form.value = {
      nome: result.perfil.nome,
      descricao: result.perfil.descricao || '',
      paginas_permitidas: result.perfil.paginas_permitidas || [],
      ativo: result.perfil.ativo ?? true,
    }
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar perfil',
      position: 'top',
    })
    goBack()
  }
}

const onSubmit = async () => {
  error.value = ''

  if (!form.value.nome) {
    error.value = 'Nome é obrigatório'
    return
  }

  if (!form.value.paginas_permitidas || form.value.paginas_permitidas.length === 0) {
    error.value = 'Selecione pelo menos uma página permitida'
    return
  }

  const perfilData = {
    nome: form.value.nome,
    descricao: form.value.descricao || null,
    paginas_permitidas: form.value.paginas_permitidas,
    ativo: form.value.ativo,
  }

  let result
  if (isEdit.value) {
    result = await perfilStore.updatePerfil(perfilId.value, perfilData)
  } else {
    result = await perfilStore.createPerfil(perfilData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'Perfil atualizado com sucesso!'
        : 'Perfil criado com sucesso!',
      position: 'top',
    })
    router.push('/dashboard/admin/perfis')
  } else {
    error.value =
      typeof result.message === 'string'
        ? result.message
        : Object.values(result.message).flat().join(', ')
    $q.notify({
      type: 'negative',
      message: error.value || 'Erro ao salvar perfil',
      position: 'top',
    })
  }
}

const goBack = () => {
  router.push('/dashboard/admin/perfis')
}

onMounted(() => {
  if (isEdit.value) {
    loadPerfil()
  }
})
</script>
