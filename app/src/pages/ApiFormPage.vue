<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar API' : 'Nova API' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações da API' : 'Preencha os dados da nova API' }}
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
            :loading="apiStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="api" />
            </template>
          </q-input>

          <q-input
            v-model="form.url_base"
            label="URL Base *"
            hint="Ex: https://api.example.com ou https://api.themeparks.wiki/v1"
            :rules="[
              (val) => !!val || 'URL Base é obrigatória',
              (val) => isValidUrl(val) || 'URL inválida',
            ]"
            outlined
            :loading="apiStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="link" />
            </template>
          </q-input>

          <q-input
            v-model="form.versao"
            label="Versão"
            hint="Ex: 1.0.4 ou v1"
            outlined
            :loading="apiStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="tag" />
            </template>
          </q-input>

          <q-input
            v-model="form.descricao"
            label="Descrição"
            type="textarea"
            rows="3"
            outlined
            :loading="apiStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="description" />
            </template>
          </q-input>

          <q-select
            v-model="form.tipo_autenticacao"
            :options="tipoAuthOptions"
            label="Tipo de Autenticação *"
            :rules="[(val) => !!val || 'Tipo de autenticação é obrigatório']"
            outlined
            emit-value
            map-options
            :loading="apiStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="lock" />
            </template>
          </q-select>

          <q-input
            v-if="form.tipo_autenticacao === 'api_key'"
            v-model="form.api_key"
            label="API Key"
            outlined
            :loading="apiStore.loading"
            :type="showApiKey ? 'text' : 'password'"
          >
            <template v-slot:prepend>
              <q-icon name="vpn_key" />
            </template>
            <template v-slot:append>
              <q-icon
                :name="showApiKey ? 'visibility' : 'visibility_off'"
                class="cursor-pointer"
                @click="showApiKey = !showApiKey"
              />
            </template>
          </q-input>

          <q-input
            v-if="form.tipo_autenticacao === 'bearer'"
            v-model="form.api_key"
            label="Bearer Token"
            outlined
            :loading="apiStore.loading"
            :type="showApiKey ? 'text' : 'password'"
          >
            <template v-slot:prepend>
              <q-icon name="vpn_key" />
            </template>
            <template v-slot:append>
              <q-icon
                :name="showApiKey ? 'visibility' : 'visibility_off'"
                class="cursor-pointer"
                @click="showApiKey = !showApiKey"
              />
            </template>
          </q-input>

          <q-input
            v-if="form.tipo_autenticacao === 'basic'"
            v-model="form.api_key"
            label="Usuário"
            outlined
            :loading="apiStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="person" />
            </template>
          </q-input>

          <q-input
            v-if="form.tipo_autenticacao === 'basic'"
            v-model="form.api_secret"
            label="Senha"
            outlined
            :loading="apiStore.loading"
            :type="showApiSecret ? 'text' : 'password'"
          >
            <template v-slot:prepend>
              <q-icon name="lock" />
            </template>
            <template v-slot:append>
              <q-icon
                :name="showApiSecret ? 'visibility' : 'visibility_off'"
                class="cursor-pointer"
                @click="showApiSecret = !showApiSecret"
              />
            </template>
          </q-input>

          <q-toggle
            v-model="form.ativo"
            label="Ativo"
            :true-value="true"
            :false-value="false"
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
              :disable="apiStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="apiStore.loading"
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
import { useApiStore } from 'src/stores/api-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const apiStore = useApiStore()

const isEdit = computed(() => !!route.params.id)
const apiId = computed(() => route.params.id)

const form = ref({
  nome: '',
  url_base: '',
  versao: '',
  descricao: '',
  tipo_autenticacao: 'none',
  api_key: '',
  api_secret: '',
  headers: null,
  endpoints: null,
  ativo: true,
})

const error = ref('')
const showApiKey = ref(false)
const showApiSecret = ref(false)

const tipoAuthOptions = [
  { label: 'Nenhuma', value: 'none' },
  { label: 'API Key', value: 'api_key' },
  { label: 'Bearer Token', value: 'bearer' },
  { label: 'Basic Auth', value: 'basic' },
]

const isValidUrl = (url) => {
  try {
    new URL(url)
    return true
  } catch {
    return false
  }
}

const loadApi = async () => {
  if (!isEdit.value) return

  const result = await apiStore.fetchApi(apiId.value)
  if (result.success) {
    form.value = {
      nome: result.api.nome || '',
      url_base: result.api.url_base || '',
      versao: result.api.versao || '',
      descricao: result.api.descricao || '',
      tipo_autenticacao: result.api.tipo_autenticacao || 'none',
      api_key: result.api.api_key || '',
      api_secret: result.api.api_secret || '',
      headers: result.api.headers || null,
      endpoints: result.api.endpoints || null,
      ativo: result.api.ativo !== undefined ? result.api.ativo : true,
    }
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar API',
    })
    goBack()
  }
}

const onSubmit = async () => {
  error.value = ''

  const formData = {
    nome: form.value.nome,
    url_base: form.value.url_base,
    versao: form.value.versao || null,
    descricao: form.value.descricao || null,
    tipo_autenticacao: form.value.tipo_autenticacao,
    ativo: form.value.ativo,
  }

  // Adicionar credenciais apenas se necessário
  if (form.value.tipo_autenticacao !== 'none') {
    if (form.value.api_key) {
      formData.api_key = form.value.api_key
    }
    if (form.value.tipo_autenticacao === 'basic' && form.value.api_secret) {
      formData.api_secret = form.value.api_secret
    }
  }

  let result
  if (isEdit.value) {
    result = await apiStore.updateApi(apiId.value, formData)
  } else {
    result = await apiStore.createApi(formData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'API atualizada com sucesso!'
        : 'API criada com sucesso!',
    })
    goBack()
  } else {
    error.value =
      typeof result.message === 'string'
        ? result.message
        : JSON.stringify(result.message)
    $q.notify({
      type: 'negative',
      message: error.value,
    })
  }
}

const goBack = () => {
  router.push('/dashboard/apis')
}

onMounted(() => {
  if (isEdit.value) {
    loadApi()
  }
})
</script>
