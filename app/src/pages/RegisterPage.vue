<template>
  <div class="flex flex-center bg-grey-2" style="min-height: 100vh">
    <q-card class="q-pa-md" style="min-width: 420px">
      <q-card-section>
        <div class="text-h4 text-center q-mb-md">Novo Usuário</div>
        <div class="text-subtitle2 text-center text-grey-7 q-mb-lg">
          Preencha seus dados para criar seu cadastro
        </div>
      </q-card-section>

      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          <q-input
            v-model="form.nome_completo"
            label="Nome Completo"
            outlined
            :rules="[(val) => !!val || 'Nome completo é obrigatório']"
          />

          <q-input
            v-model="form.data_nascimento"
            label="Data de Nascimento"
            outlined
            mask="##/##/####"
            :rules="[(val) => !!val || 'Data de nascimento é obrigatória']"
          >
            <template v-slot:prepend>
              <q-icon name="event" />
            </template>
          </q-input>

          <div>
            <div class="text-subtitle2 q-mb-xs">Sexo</div>
            <q-option-group
              v-model="form.sexo"
              :options="sexoOptions"
              type="radio"
            />
          </div>

          <q-input
            v-model="form.email"
            label="E-mail"
            type="email"
            outlined
            :rules="[
              (val) => !!val || 'E-mail é obrigatório',
              (val) => {
                if (!val) return true
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
                return emailRegex.test(val) || 'E-mail inválido'
              },
            ]"
          >
            <template v-slot:prepend>
              <q-icon name="email" />
            </template>
          </q-input>

          <q-input
            v-model="form.celular"
            label="Celular"
            outlined
            mask="(##) #####-####"
            :rules="[(val) => !!val || 'Celular é obrigatório']"
          >
            <template v-slot:prepend>
              <q-icon name="phone_android" />
            </template>
          </q-input>

          <q-input
            v-model="form.password"
            label="Senha"
            :type="showPassword ? 'text' : 'password'"
            outlined
            :rules="[
              (val) => !!val || 'Senha é obrigatória',
              (val) => (val && val.length >= 8) || 'A senha deve ter no mínimo 8 caracteres',
            ]"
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
            label="Confirmação de Senha"
            :type="showPassword ? 'text' : 'password'"
            outlined
            :rules="[
              (val) => !!val || 'Confirmação de senha é obrigatória',
              (val) => val === form.password || 'As senhas não coincidem',
            ]"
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

          <q-checkbox
            v-model="form.aceito_termos"
            :true-value="true"
            :false-value="false"
            label="Aceito os Termos"
            :rules="[(val) => val === true || 'Você deve aceitar os termos']"
          />

          <div v-if="error" class="text-negative text-caption q-mt-sm">
            {{ error }}
          </div>

          <div class="row q-mt-lg q-gutter-sm">
            <div class="col-12">
              <q-btn
                type="submit"
                label="Salvar Cadastro"
                color="primary"
                class="full-width"
                :loading="authStore.loading"
                :disable="!isFormValid"
                unelevated
                size="lg"
              />
            </div>
            <div class="col-12">
              <q-btn
                flat
                color="primary"
                class="full-width"
                label="Voltar para o Login"
                @click="goToLogin"
              />
            </div>
          </div>
        </q-form>
      </q-card-section>
    </q-card>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'

const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()

const form = ref({
  nome_completo: '',
  data_nascimento: '',
  sexo: null,
  email: '',
  celular: '',
  password: '',
  password_confirmation: '',
  aceito_termos: false,
})

const sexoOptions = [
  { label: 'Masculino', value: 'M' },
  { label: 'Feminino', value: 'F' },
]

const error = ref('')
const showPassword = ref(false)

// Computed para verificar se o formulário está válido
const isFormValid = computed(() => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return (
    form.value.nome_completo.trim() !== '' &&
    form.value.data_nascimento.trim() !== '' &&
    form.value.sexo !== null &&
    form.value.email.trim() !== '' &&
    emailRegex.test(form.value.email) &&
    form.value.celular.trim() !== '' &&
    form.value.password.trim() !== '' &&
    form.value.password.length >= 8 &&
    form.value.password_confirmation.trim() !== '' &&
    form.value.password === form.value.password_confirmation &&
    form.value.aceito_termos === true
  )
})

const normalizeDate = (value) => {
  if (!value) return null
  const parts = value.split('/')
  if (parts.length === 3) {
    const [dia, mes, ano] = parts
    return `${ano}-${mes}-${dia}`
  }
  return value
}

const onSubmit = async () => {
  error.value = ''

  if (!isFormValid.value) {
    error.value = 'Por favor, preencha todos os campos e aceite os termos'
    return
  }

  const payload = {
    nome_completo: form.value.nome_completo,
    data_nascimento: normalizeDate(form.value.data_nascimento),
    sexo: form.value.sexo,
    email: form.value.email,
    celular: form.value.celular,
    password: form.value.password,
    password_confirmation: form.value.password_confirmation,
    aceito_termos: form.value.aceito_termos,
  }

  const result = await authStore.register(payload)

  if (result.success) {
    if ($q && $q.notify) {
      $q.notify({
        type: 'positive',
        message: result.message || 'Cadastro realizado com sucesso!',
        position: 'top',
      })
    }
    // Redirecionar para a página inicial
    router.push('/')
  } else {
    error.value = result.message
    if ($q && $q.notify) {
      $q.notify({
        type: 'negative',
        message: result.message,
        position: 'top',
      })
    }
  }
}

const goToLogin = () => {
  router.push('/login')
}
</script>

