<template>
  <div class="flex flex-center bg-grey-2" style="min-height: 100vh">
    <q-card class="q-pa-md" style="min-width: 400px">
      <q-card-section>
        <div class="text-h4 text-center q-mb-md">
          <q-icon v-if="isAdminLogin" name="admin_panel_settings" class="q-mr-sm" />
          {{ isAdminLogin ? 'Login - Área do Administrador' : 'Login' }}
        </div>
        <div class="text-subtitle2 text-center text-grey-7 q-mb-lg">
          {{ isAdminLogin ? 'Entre com suas credenciais de administrador para acessar o painel' : 'Entre com suas credenciais para acessar o sistema' }}
        </div>
        <q-banner v-if="isAdminLogin" rounded class="bg-amber-1 text-amber-8 q-mt-md">
          <template v-slot:avatar>
            <q-icon name="info" color="amber-8" />
          </template>
          Apenas usuários com permissão de administrador podem acessar esta área.
        </q-banner>
      </q-card-section>

      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          
          <q-input
            v-model="email"
            label="E-mail"
            type="email"
            :rules="[
              (val) => !!val || 'E-mail é obrigatório',
              (val) => /.+@.+\..+/.test(val) || 'E-mail inválido',
            ]"
            outlined
            :error="!!error"
            :error-message="error"
          >
            <template v-slot:prepend>
              <q-icon name="email" />
            </template>
          </q-input>

          <q-input
            v-model="password"
            label="Senha"
            :type="showPassword ? 'text' : 'password'"
            :rules="[(val) => !!val || 'Senha é obrigatória']"
            outlined
            :error="!!error"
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

          <div v-if="error" class="text-negative text-caption q-mt-sm">
            {{ error }}
          </div>

          <div class="row q-mt-lg">
            <q-btn
              type="submit"
              label="Entrar"
              color="primary"
              class="full-width"
              :loading="authStore.loading"
              unelevated
              size="lg"
            />
          </div>
        </q-form>
      </q-card-section>

      <q-card-section class="text-center">
        <q-separator class="q-mb-md" />

        <div class="q-mb-md">
          <q-btn
            flat
            color="primary"
            icon="arrow_back"
            label="Voltar para a página principal"
            @click="goToHome"
          />
        </div>

        <div class="text-caption text-grey-7">
          Não tem uma conta?
          <a href="#" class="text-primary" @click.prevent="goToRegister">
            Cadastre-se
          </a>
        </div>
      </q-card-section>
    </q-card>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from 'stores/auth-store'
import { useQuasar } from 'quasar'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const $q = useQuasar()

const email = ref('test@example.com')
const password = ref('password')
const showPassword = ref(false)
const error = ref('')
const csrfLoading = ref(false)

// Verificar se é login de administrador
const isAdminLogin = computed(() => {
  return route.query.admin === 'true'
})

// Obter cookie CSRF quando a página for montada
onMounted(async () => {
  csrfLoading.value = true
  try {
    await authStore.getCsrfCookie()
  } catch (error) {
    console.error('Erro ao obter cookie CSRF:', error)
  } finally {
    csrfLoading.value = false
  }
})

const onSubmit = async () => {
  error.value = ''

  if (!email.value || !password.value) {
    error.value = 'Por favor, preencha todos os campos'
    return
  }

  // O cookie CSRF já foi obtido no onMounted
  // O método login também verifica se precisa obter novamente
  const result = await authStore.login({
    email: email.value,
    password: password.value,
  })

  if (result.success) {
    // Verificar se o usuário é admin quando veio do botão de admin
    if (isAdminLogin.value && !authStore.user?.is_admin) {
      error.value = 'Acesso negado. Apenas administradores podem acessar esta área.'
      authStore.logout()
      if ($q && $q.notify) {
        $q.notify({
          type: 'negative',
          message: 'Acesso negado. Apenas administradores podem acessar esta área.',
          position: 'top',
        })
      }
      return
    }
    
    if ($q && $q.notify) {
      $q.notify({
        type: 'positive',
        message: 'Login realizado com sucesso!',
        position: 'top',
      })
    }
    
    // Redirecionar para a página com menus (dashboard)
    // Se for admin ou veio do botão de admin, ir para dashboard
    if (authStore.user?.is_admin || isAdminLogin.value) {
      const redirectTo = router.currentRoute.value.query.redirect || '/dashboard/planos'
      router.push(redirectTo)
    } else {
      // Se não for admin, redirecionar para home
      router.push('/')
    }
  } else {
    error.value = result.message || 'Erro ao fazer login'
    if ($q && $q.notify) {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao fazer login',
        position: 'top',
      })
    }
  }
}

const goToHome = () => {
  router.push('/')
}

const goToRegister = () => {
  router.push('/register')
}
</script>

<style scoped>
a {
  text-decoration: none;
}
</style>

