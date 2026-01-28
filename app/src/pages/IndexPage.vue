<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <q-page class="flex flex-center column" style="min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <!-- Cabeçalho -->
        <header class="full-width q-pa-md" style="position: absolute; top: 0; z-index: 1000;">
          <div class="row items-center justify-between">
            <div class="col-auto">
              <div class="text-h5 text-weight-bold" style="color: white; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
                Parque Radar
              </div>
            </div>
            <div class="col-auto row items-center q-gutter-sm">
              <q-btn
                v-if="!authStore.isAuthenticated"
                to="/login"
                color="white"
                text-color="primary"
                label="Login"
                icon="login"
                unelevated
                size="md"
                rounded
                class="q-px-lg"
              />
              <q-btn
                v-else
                to="/dashboard"
                color="white"
                text-color="primary"
                :label="authStore.user?.name || 'Dashboard'"
                icon="dashboard"
                unelevated
                size="md"
                rounded
                class="q-px-lg"
              />
              <q-btn
                v-if="!authStore.isAuthenticated || !authStore.user?.is_admin"
                @click="showAdminLoginModal = true"
                color="amber-8"
                text-color="white"
                label="Área do Administrador"
                icon="admin_panel_settings"
                unelevated
                size="md"
                rounded
                class="q-px-lg"
              />
            </div>
          </div>
        </header>

        <!-- Conteúdo Principal -->
        <div class="column items-center q-pa-lg" style="margin-top: 100px; max-width: 1200px; width: 100%;">
          <div class="text-center q-mb-xl">
            <h1 class="text-h2 text-weight-bold q-mb-md" style="color: white; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">
              Bem-vindo ao Parque Radar
            </h1>
            <p class="text-h5 q-mb-lg" style="color: rgba(255,255,255,0.9); text-shadow: 1px 1px 2px rgba(0,0,0,0.2);">
              Monitoramento e Guia de Tempos de Parques Temáticos
            </p>
          </div>

          <!-- Recursos/Características -->
          <div class="row q-gutter-lg q-mt-xl full-width justify-center items-center q-px-md">
            <q-card 
              flat 
              class="col-12 col-md-3 cursor-pointer" 
              style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;"
              @click="$router.push('/destinos')"
            >
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="place" color="primary" size="md" class="q-mr-sm" />
                  Destinos
                </div>
                <div class="text-body2 text-grey-7">
                  Explore os principais destinos de parques temáticos do mundo
                </div>
              </q-card-section>
            </q-card>

            <q-card 
              flat 
              class="col-12 col-md-3 cursor-pointer" 
              style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;"
              @click="$router.push('/favoritos')"
            >
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="favorite" color="red" size="md" class="q-mr-sm" />
                  Favoritos
                </div>
                <div class="text-body2 text-grey-7">
                  Veja seus destinos e atrações favoritos
                </div>
              </q-card-section>
            </q-card>

            <q-card flat class="col-12 col-md-3" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;">
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="monitor_heart" color="primary" size="md" class="q-mr-sm" />
                  Tempo Real
                </div>
                <div class="text-body2 text-grey-7">
                  Acompanhe atrações e shows ao vivo com atualizações em tempo real
                </div>
              </q-card-section>
            </q-card>

            <q-card flat class="col-12 col-md-3" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;">
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="analytics" color="primary" size="md" class="q-mr-sm" />
                  Análises Avançadas
                </div>
                <div class="text-body2 text-grey-7">
                  Dados e estatísticas detalhadas para tomada de decisões
                </div>
              </q-card-section>
            </q-card>

            <q-card flat class="col-12 col-md-3" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;">
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="notifications" color="primary" size="md" class="q-mr-sm" />
                  Alertas Inteligentes
                </div>
                <div class="text-body2 text-grey-7">
                  Receba notificações importantes via WhatsApp
                </div>
              </q-card-section>
            </q-card>

            <q-card 
              flat 
              class="col-12 col-md-3 cursor-pointer" 
              style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;"
              @click="$router.push('/planejamento')"
            >
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="event_note" color="primary" size="md" class="q-mr-sm" />
                  Planejamento
                </div>
                <div class="text-body2 text-grey-7">
                  Informe os parques e o resto a gente te avisa
                </div>
              </q-card-section>
            </q-card>

            <q-card 
              v-if="authStore.isAuthenticated"
              flat 
              class="col-12 col-md-3 cursor-pointer" 
              style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); max-width: 300px;"
              @click="$router.push('/meus-planejamentos')"
            >
              <q-card-section class="text-center">
                <div class="text-h6 q-mb-sm text-primary">
                  <q-icon name="folder_special" color="primary" size="md" class="q-mr-sm" />
                  Meus Planejamentos
                </div>
                <div class="text-body2 text-grey-7">
                  Consulte e edite seus planejamentos salvos
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>
      </q-page>
    </q-page-container>

    <!-- Modal de Login do Administrador -->
    <q-dialog v-model="showAdminLoginModal" persistent>
      <q-card style="min-width: 400px; max-width: 90vw;">
        <q-card-section>
          <div class="text-h4 text-center q-mb-md">
            <q-icon name="admin_panel_settings" class="q-mr-sm" />
            Login - Área do Administrador
          </div>
          <div class="text-subtitle2 text-center text-grey-7 q-mb-lg">
            Entre com suas credenciais de administrador para acessar o painel
          </div>
          <q-banner rounded class="bg-amber-1 text-amber-8 q-mt-md">
            <template v-slot:avatar>
              <q-icon name="info" color="amber-8" />
            </template>
            Apenas usuários com permissão de administrador podem acessar esta área.
          </q-banner>
        </q-card-section>

        <q-card-section>
          <q-form @submit="onAdminLogin" class="q-gutter-md">
            <q-input
              v-model="adminEmail"
              label="E-mail"
              type="email"
              :rules="[
                (val) => !!val || 'E-mail é obrigatório',
                (val) => /.+@.+\..+/.test(val) || 'E-mail inválido',
              ]"
              outlined
              :error="!!adminLoginError"
              :error-message="adminLoginError"
            >
              <template v-slot:prepend>
                <q-icon name="email" />
              </template>
            </q-input>

            <q-input
              v-model="adminPassword"
              label="Senha"
              :type="showAdminPassword ? 'text' : 'password'"
              :rules="[(val) => !!val || 'Senha é obrigatória']"
              outlined
              :error="!!adminLoginError"
            >
              <template v-slot:prepend>
                <q-icon name="lock" />
              </template>
              <template v-slot:append>
                <q-icon
                  :name="showAdminPassword ? 'visibility' : 'visibility_off'"
                  class="cursor-pointer"
                  @click="showAdminPassword = !showAdminPassword"
                />
              </template>
            </q-input>

            <div v-if="adminLoginError" class="text-negative text-caption q-mt-sm">
              {{ adminLoginError }}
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

        <q-card-actions align="right" class="q-pa-md">
          <q-btn
            flat
            label="Cancelar"
            color="grey-8"
            @click="showAdminLoginModal = false"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-layout>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'

const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()

const showAdminLoginModal = ref(false)
const adminEmail = ref('')
const adminPassword = ref('')
const showAdminPassword = ref(false)
const adminLoginError = ref('')

// Obter cookie CSRF quando o modal for aberto
const onAdminLogin = async () => {
  adminLoginError.value = ''

  if (!adminEmail.value || !adminPassword.value) {
    adminLoginError.value = 'Por favor, preencha todos os campos'
    return
  }

  // Obter cookie CSRF antes do login
  try {
    await authStore.getCsrfCookie()
  } catch (error) {
    console.error('Erro ao obter cookie CSRF:', error)
  }

  const result = await authStore.login({
    email: adminEmail.value,
    password: adminPassword.value,
  })

  if (result.success) {
    // Verificar se o usuário é admin
    if (!authStore.user?.is_admin) {
      adminLoginError.value = 'Acesso negado. Apenas administradores podem acessar esta área.'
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

    // Fechar modal e redirecionar para dashboard
    showAdminLoginModal.value = false
    router.push('/dashboard/planos')
  } else {
    adminLoginError.value = result.message || 'Erro ao fazer login'
    if ($q && $q.notify) {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao fazer login',
        position: 'top',
      })
    }
  }
}
</script>

<style scoped>
header {
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}
</style>
