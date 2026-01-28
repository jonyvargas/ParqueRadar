<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn
          flat
          dense
          round
          icon="arrow_back"
          @click="goBack"
          class="q-mr-sm"
        />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Usuário' : 'Novo Usuário' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações do usuário' : 'Preencha os dados do novo usuário' }}
          </div>
        </div>
      </div>

      <!-- Botões de ação (apenas no modo edição) -->
      <div v-if="isEdit" class="col-auto row q-gutter-xs items-center">
        <q-btn
          flat
          dense
          round
          icon="chevron_left"
          color="primary"
          :disable="!previousUserId || navigationLoading"
          :loading="navigationLoading"
          @click="navigateToPrevious"
        >
          <q-tooltip>Usuário Anterior</q-tooltip>
        </q-btn>
        <q-btn
          flat
          dense
          round
          icon="chevron_right"
          color="primary"
          :disable="!nextUserId || navigationLoading"
          :loading="navigationLoading"
          @click="navigateToNext"
        >
          <q-tooltip>Próximo Usuário</q-tooltip>
        </q-btn>
        <q-separator vertical spaced />
        <q-btn
          flat
          dense
          icon="add"
          color="primary"
          label="Novo Usuário"
          @click="goToNewUser"
        >
          <q-tooltip>Criar novo usuário</q-tooltip>
        </q-btn>
      </div>
    </div>

    <q-card>
      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          <q-input
            ref="nameInputRef"
            v-model="form.name"
            label="Nome *"
            :rules="[(val) => !!val || 'Nome é obrigatório']"
            outlined
            :loading="userStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="person" />
            </template>
          </q-input>

          <q-input
            v-model="form.email"
            label="E-mail *"
            type="email"
            :rules="[
              (val) => !!val || 'E-mail é obrigatório',
              (val) => /.+@.+\..+/.test(val) || 'E-mail inválido',
            ]"
            outlined
            :loading="userStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="email" />
            </template>
          </q-input>

          <q-input
            v-model="form.data_nascimento"
            label="Data de Nascimento"
            type="date"
            outlined
            :loading="userStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="calendar_today" />
            </template>
          </q-input>

          <q-select
            v-model="form.sexo"
            :options="sexoOptions"
            label="Sexo"
            outlined
            emit-value
            map-options
            :loading="userStore.loading"
            clearable
          >
            <template v-slot:prepend>
              <q-icon name="wc" />
            </template>
          </q-select>

          <q-input
            v-model="form.telefone"
            label="Telefone"
            type="tel"
            outlined
            :loading="userStore.loading"
            mask="(##) #####-####"
            hint="Formato: (00) 00000-0000"
          >
            <template v-slot:prepend>
              <q-icon name="phone" />
            </template>
          </q-input>

          <q-input
            v-model="form.password"
            :label="isEdit ? 'Nova Senha' : 'Senha *'"
            :type="showPassword ? 'text' : 'password'"
            :rules="[
              (val) => (!isEdit || val) || (isEdit ? true : 'Senha é obrigatória'),
              (val) => !val || val.length >= 8 || 'Senha deve ter no mínimo 8 caracteres',
            ]"
            :hint="isEdit ? 'Deixe em branco para manter a senha atual' : 'Mínimo de 8 caracteres'"
            outlined
            :loading="userStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="lock" />
            </template>
            <template v-slot:append>
              <q-icon
                :name="showPassword ? 'visibility' : 'visibility_off'"
                class="cursor-pointer"
                @click="showPassword = !showPassword"
              />
            </template>
          </q-input>

          <q-input
            v-model="form.password_confirmation"
            :label="isEdit ? 'Confirmar Nova Senha' : 'Confirmar Senha *'"
            :type="showPassword ? 'text' : 'password'"
            :rules="[
              (val) => (!form.password || val === form.password) || 'As senhas não coincidem',
            ]"
            outlined
            :loading="userStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="lock" />
            </template>
          </q-input>

          <q-separator class="q-my-md" />

          <div class="text-subtitle2 q-mb-sm">Tipo de Usuário</div>
          
          <q-select
            v-model="form.tipo_usuario"
            :options="tipoUsuarioOptions"
            label="Tipo de Usuário *"
            :rules="[(val) => !!val || 'Tipo de usuário é obrigatório']"
            outlined
            emit-value
            map-options
            :loading="userStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="badge" />
            </template>
          </q-select>

          <q-select
            v-model="form.perfil_id"
            :options="perfisOptions"
            label="Perfil"
            hint="Selecione o perfil de acesso do usuário"
            outlined
            emit-value
            map-options
            :loading="userStore.loading"
            clearable
          >
            <template v-slot:prepend>
              <q-icon name="account_circle" />
            </template>
          </q-select>

          <!-- Informações da Assinatura (se for Usuário) -->
          <div v-if="isEdit && form.tipo_usuario === 'USUARIO' && subscriptionInfo" class="q-mt-md">
            <q-card flat bordered class="bg-blue-1">
              <q-card-section>
                <div class="text-subtitle2 q-mb-sm">
                  <q-icon name="card_membership" color="primary" class="q-mr-xs" />
                  Informações da Assinatura
                </div>
                <div class="text-body2">
                  <div><strong>Plano:</strong> {{ subscriptionInfo.plan?.titulo_exibicao || 'N/A' }}</div>
                  <div><strong>Status:</strong> 
                    <q-badge 
                      :color="subscriptionInfo.status === 'ATIVA' ? 'positive' : 'grey'"
                      :label="subscriptionInfo.status"
                    />
                  </div>
                  <div v-if="subscriptionInfo.started_at">
                    <strong>Início:</strong> {{ formatDate(subscriptionInfo.started_at) }}
                  </div>
                  <div v-if="subscriptionInfo.ends_at">
                    <strong>Válido até:</strong> {{ formatDate(subscriptionInfo.ends_at) }}
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>

          <div v-if="error" class="text-negative text-caption q-mt-sm">
            {{ error }}
          </div>

          <div class="row q-mt-lg justify-end">
            <q-btn
              flat
              label="Cancelar"
              @click="goBack"
              class="q-mr-sm"
              :disable="userStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="userStore.loading"
              unelevated
            />
          </div>
        </q-form>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useUserStore } from 'stores/user-store'
import { api } from 'boot/axios'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const userStore = useUserStore()

const isEdit = computed(() => !!route.params.id)
const userId = computed(() => route.params.id)

const form = ref({
  name: '',
  email: '',
  data_nascimento: '',
  sexo: null,
  telefone: '',
  password: '',
  password_confirmation: '',
  tipo_usuario: 'USUARIO', // Padrão: Usuário
  is_admin: false,
  perfil_id: null,
})

const tipoUsuarioOptions = [
  { label: 'Administrador', value: 'ADMINISTRADOR' },
  { label: 'Usuário', value: 'USUARIO' },
]

const sexoOptions = [
  { label: 'Masculino', value: 'M' },
  { label: 'Feminino', value: 'F' },
  { label: 'Outro', value: 'Outro' },
]

const perfisOptions = ref([])
const subscriptionInfo = ref(null)

const showPassword = ref(false)
const error = ref('')
const navigationLoading = ref(false)
const previousUserId = ref(null)
const nextUserId = ref(null)
const allUsersIds = ref([])
const nameInputRef = ref(null)

const loadPerfis = async () => {
  try {
    const response = await api.get('/admin/perfis', {
      params: { ativo: true, per_page: 100 }
    })
    if (response.data.data) {
      perfisOptions.value = response.data.data.map(perfil => ({
        label: perfil.nome,
        value: perfil.id,
      }))
    }
  } catch (error) {
    console.error('Erro ao carregar perfis:', error)
  }
}

const loadUser = async () => {
  if (!isEdit.value) return

  const result = await userStore.fetchUser(userId.value)
  if (result.success) {
    // Carregar informações da assinatura primeiro para determinar o tipo
    await loadSubscriptionInfo(userId.value)
    
    // Determinar tipo de usuário baseado em is_admin
    let tipoUsuario = 'USUARIO' // Padrão: Usuário
    if (result.user.is_admin) {
      tipoUsuario = 'ADMINISTRADOR'
    }
    
    form.value = {
      name: result.user.name,
      email: result.user.email,
      data_nascimento: result.user.data_nascimento || '',
      sexo: result.user.sexo || null,
      telefone: result.user.telefone || '',
      password: '',
      password_confirmation: '',
      tipo_usuario: tipoUsuario,
      is_admin: result.user.is_admin || false,
      perfil_id: result.user.perfil_id || null,
    }
    
    // Carregar IDs para navegação
    await loadUsersIds()
    updateNavigationIds()
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar usuário',
      position: 'top',
    })
    goBack()
  }
}

const loadSubscriptionInfo = async (userId) => {
  try {
    const response = await api.get(`/users/${userId}/subscription`)
    if (response.data.success && response.data.data) {
      subscriptionInfo.value = response.data.data
    } else {
      subscriptionInfo.value = null
    }
  } catch (error) {
    console.error('Erro ao carregar informações da assinatura:', error)
    subscriptionInfo.value = null
  }
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  })
}

const loadUsersIds = async () => {
  try {
    // Buscar todos os IDs ordenados
    const response = await api.get('/users', {
      params: {
        per_page: 10000, // Buscar muitos registros para ter todos os IDs
        // Manter os mesmos filtros se houver (opcional)
      },
    })
    allUsersIds.value = response.data.data.map((user) => user.id).sort((a, b) => a - b)
  } catch (error) {
    console.error('Erro ao carregar IDs dos usuários:', error)
    allUsersIds.value = []
  }
}

const updateNavigationIds = () => {
  if (!isEdit.value || allUsersIds.value.length === 0) {
    previousUserId.value = null
    nextUserId.value = null
    return
  }

  const currentId = parseInt(userId.value)
  const currentIndex = allUsersIds.value.indexOf(currentId)

  if (currentIndex === -1) {
    previousUserId.value = null
    nextUserId.value = null
    return
  }

  previousUserId.value =
    currentIndex > 0 ? allUsersIds.value[currentIndex - 1] : null
  nextUserId.value =
    currentIndex < allUsersIds.value.length - 1
      ? allUsersIds.value[currentIndex + 1]
      : null
}

const navigateToPrevious = async () => {
if (!previousUserId.value || navigationLoading.value) return

  navigationLoading.value = true
  try {
    await router.push(`/dashboard/users/${previousUserId.value}/edit`)
    // O watch vai detectar a mudança e recarregar
  } catch (error) {
    console.error('Erro ao navegar:', error)
    $q.notify({
      type: 'negative',
      message: 'Erro ao navegar para o usuário anterior',
      position: 'top',
    })
  } finally {
    navigationLoading.value = false
  }
}

const navigateToNext = async () => {
  if (!nextUserId.value || navigationLoading.value) return

  navigationLoading.value = true
  try {
    await router.push(`/dashboard/users/${nextUserId.value}/edit`)
    // O watch vai detectar a mudança e recarregar
  } catch (error) {
    console.error('Erro ao navegar:', error)
    $q.notify({
      type: 'negative',
      message: 'Erro ao navegar para o próximo usuário',
      position: 'top',
    })
  } finally {
    navigationLoading.value = false
  }
}

const goToNewUser = async () => {
  // Limpar formulário
    form.value = {
      name: '',
      email: '',
      data_nascimento: '',
      sexo: null,
      telefone: '',
      password: '',
      password_confirmation: '',
      tipo_usuario: 'USUARIO',
      is_admin: false,
      perfil_id: null,
    }
  subscriptionInfo.value = null
  error.value = ''
  showPassword.value = false

  // Navegar para a rota de criação
  await router.push('/dashboard/users/create')

  // Aguardar o DOM atualizar e focar no campo nome
  await nextTick()
  if (nameInputRef.value) {
    // QInput expõe o método focus diretamente
    const inputElement = nameInputRef.value.$el?.querySelector('input')
    if (inputElement) {
      inputElement.focus()
    } else if (nameInputRef.value.focus) {
      nameInputRef.value.focus()
    }
  }
}

const onSubmit = async () => {
  error.value = ''

  // Validações
  if (!form.value.name || !form.value.email) {
    error.value = 'Por favor, preencha todos os campos obrigatórios'
    return
  }

  if (!isEdit.value && !form.value.password) {
    error.value = 'Senha é obrigatória para novos usuários'
    return
  }

  if (form.value.password && form.value.password !== form.value.password_confirmation) {
    error.value = 'As senhas não coincidem'
    return
  }

  // Preparar dados para envio
  const userData = {
    name: form.value.name,
    email: form.value.email,
    data_nascimento: form.value.data_nascimento || null,
    sexo: form.value.sexo || null,
    telefone: form.value.telefone || null,
    is_admin: form.value.tipo_usuario === 'ADMINISTRADOR',
    perfil_id: form.value.perfil_id || null,
  }

  // Só incluir senha se foi preenchida
  if (form.value.password) {
    userData.password = form.value.password
  }

  let result
  if (isEdit.value) {
    result = await userStore.updateUser(userId.value, userData)
  } else {
    result = await userStore.createUser(userData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'Usuário atualizado com sucesso!'
        : 'Usuário criado com sucesso!',
      position: 'top',
    })
    router.push('/dashboard/users')
  } else {
    error.value =
      typeof result.message === 'string'
        ? result.message
        : Object.values(result.message).flat().join(', ')
    $q.notify({
      type: 'negative',
      message: error.value || 'Erro ao salvar usuário',
      position: 'top',
    })
  }
}

const goBack = () => {
  router.push('/dashboard/users')
}

// Observar mudanças no userId para recarregar navegação
watch(
  () => route.params.id,
  async (newId, oldId) => {
    if (newId && newId !== oldId && isEdit.value) {
      // Limpar formulário antes de carregar novo usuário
    form.value = {
      name: '',
      email: '',
      data_nascimento: '',
      sexo: null,
      telefone: '',
      password: '',
      password_confirmation: '',
      tipo_usuario: 'USUARIO',
      is_admin: false,
      perfil_id: null,
    }
      subscriptionInfo.value = null
      error.value = ''
      await loadUser()
    }
  },
  { immediate: false }
)

onMounted(async () => {
  await loadPerfis()
  if (isEdit.value) {
    loadUser()
  } else {
    // No modo de criação, focar no campo nome
    await nextTick()
    if (nameInputRef.value) {
      const inputElement = nameInputRef.value.$el?.querySelector('input')
      if (inputElement) {
        inputElement.focus()
      } else if (nameInputRef.value.focus) {
        nameInputRef.value.focus()
      }
    }
  }
})
</script>

