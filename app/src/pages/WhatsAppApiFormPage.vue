<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">API WhatsApp - EDialoga</div>
          <div class="text-caption text-grey-7">
            Configure a API de WhatsApp para envio de mensagens
          </div>
        </div>
      </div>
    </div>

    <div class="row q-col-gutter-md">
      <!-- Formulário de Configuração -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">Configuração da API</div>
            <q-form @submit="onSubmit" class="q-gutter-md">
              <q-input
                v-model="form.nome"
                label="Nome"
                hint="Nome da API (ex: EDialoga)"
                outlined
                :loading="whatsappApiStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="api" />
                </template>
              </q-input>

              <q-input
                v-model="form.endpoint"
                label="EDialoga - Endpoint *"
                hint="URL do endpoint da API"
                :rules="[
                  (val) => !!val || 'Endpoint é obrigatório',
                  (val) => isValidUrl(val) || 'URL inválida',
                ]"
                outlined
                :loading="whatsappApiStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="link" />
                </template>
              </q-input>

              <q-input
                v-model="form.token"
                label="EDialoga - Token *"
                hint="Token de autenticação da API"
                :rules="[(val) => !!val || 'Token é obrigatório']"
                outlined
                :loading="whatsappApiStore.loading"
                :type="showToken ? 'text' : 'password'"
              >
                <template v-slot:prepend>
                  <q-icon name="vpn_key" />
                </template>
                <template v-slot:append>
                  <q-icon
                    :name="showToken ? 'visibility' : 'visibility_off'"
                    class="cursor-pointer"
                    @click="showToken = !showToken"
                  />
                </template>
              </q-input>

              <q-input
                v-model="form.email"
                label="EDialoga - Email *"
                hint="Email da conta EDialoga"
                :rules="[
                  (val) => !!val || 'Email é obrigatório',
                  (val) => isValidEmail(val) || 'Email inválido',
                ]"
                outlined
                :loading="whatsappApiStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="email" />
                </template>
              </q-input>

              <q-input
                v-model="form.connection"
                label="EDialoga - Conexão"
                hint="Número da conexão (ex: 2)"
                outlined
                :loading="whatsappApiStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="settings_ethernet" />
                </template>
              </q-input>

              <q-toggle
                v-model="form.ativo"
                label="Ativo"
                :loading="whatsappApiStore.loading"
              />

              <div v-if="error" class="text-negative text-caption q-mt-sm">
                {{ error }}
              </div>

              <div class="row q-mt-lg justify-end">
                <q-btn
                  flat
                  label="Cancelar"
                  color="grey"
                  @click="goBack"
                  class="q-mr-sm"
                />
                <q-btn
                  type="submit"
                  label="Salvar"
                  color="primary"
                  :loading="whatsappApiStore.loading"
                />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>

      <!-- Área de Teste -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">Teste de Envio</div>
            <q-form @submit="onTestMessage" class="q-gutter-md">
              <q-input
                v-model="testForm.celular_destino"
                label="Celular Destino (Acrescentar 55) *"
                hint="Ex: 5519993971971"
                :rules="[
                  (val) => !!val || 'Celular é obrigatório',
                  (val) => /^55\d{10,11}$/.test(val.replace(/\D/g, '')) || 'Formato inválido',
                ]"
                outlined
                :loading="testingMessage"
                @input="formatCelular"
              >
                <template v-slot:prepend>
                  <q-icon name="phone" />
                </template>
              </q-input>

              <q-input
                v-model="testForm.mensagem"
                label="Mensagem *"
                type="textarea"
                rows="10"
                :rules="[(val) => !!val || 'Mensagem é obrigatória']"
                outlined
                :loading="testingMessage"
              >
                <template v-slot:prepend>
                  <q-icon name="message" />
                </template>
              </q-input>

              <q-btn
                type="submit"
                label="Enviar"
                color="primary"
                icon="send"
                :loading="testingMessage"
                :disable="!form.id || !form.ativo"
                class="full-width"
              >
                <q-tooltip v-if="!form.id || !form.ativo">
                  Configure e salve a API antes de testar
                </q-tooltip>
              </q-btn>

              <div v-if="testResult" class="q-mt-md">
                <q-banner
                  :class="testResult.success ? 'bg-positive' : 'bg-negative'"
                  class="text-white"
                >
                  <template v-slot:avatar>
                    <q-icon
                      :name="testResult.success ? 'check_circle' : 'error'"
                      color="white"
                    />
                  </template>
                  <div>
                    <div class="text-weight-bold">{{ testResult.message }}</div>
                    <div
                      v-if="testResult.details && !testResult.success"
                      class="q-mt-xs text-caption"
                      style="opacity: 0.9"
                    >
                      <div v-if="typeof testResult.details === 'string'">
                        {{ testResult.details }}
                      </div>
                      <div v-else-if="testResult.details.error">
                        {{ testResult.details.error }}
                      </div>
                      <div v-else-if="testResult.details.message">
                        {{ testResult.details.message }}
                      </div>
                    </div>
                  </div>
                </q-banner>
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useWhatsAppApiStore } from 'src/stores/whatsapp-api-store'

const router = useRouter()
const $q = useQuasar()
const whatsappApiStore = useWhatsAppApiStore()

const form = ref({
  id: null,
  nome: 'EDialoga',
  endpoint: '',
  token: '',
  email: '',
  connection: '',
  ativo: true,
})

const testForm = ref({
  celular_destino: '5519993971971',
  mensagem: `Olá, *Clóvis José Hülse*:

Sua consulta está agendada para o dia *11/09/2024* ás *13:30:00*.

Para *CONFIRMAR* o agendamento, clique no link abaixo:
http://www.proges.com.br?confirma=s

Para *CANCELAR* o agendamento, clique no link abaixo:
http://www.proges.com.br?cancela=s`,
})

const showToken = ref(false)
const error = ref('')
const testingMessage = ref(false)
const testResult = ref(null)

const isValidUrl = (string) => {
  try {
    new URL(string)
    return true
  } catch {
    return false
  }
}

const isValidEmail = (email) => {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
}

const formatCelular = (event) => {
  let value = event.target.value.replace(/\D/g, '')
  if (!value.startsWith('55')) {
    value = '55' + value
  }
  testForm.value.celular_destino = value
}

const loadWhatsAppApi = async () => {
  const result = await whatsappApiStore.fetchWhatsAppApi()
  if (result.success && result.whatsappApi) {
    form.value = {
      id: result.whatsappApi.id,
      nome: result.whatsappApi.nome || 'EDialoga',
      endpoint: result.whatsappApi.endpoint || '',
      token: result.whatsappApi.token || '',
      email: result.whatsappApi.email || '',
      connection: result.whatsappApi.connection || '',
      ativo: result.whatsappApi.ativo ?? true,
    }

    // Carregar dados de teste do banco se existirem
    if (result.whatsappApi.celular_destino) {
      testForm.value.celular_destino = result.whatsappApi.celular_destino
    }
    if (result.whatsappApi.mensagem) {
      testForm.value.mensagem = result.whatsappApi.mensagem
    }

    // Se não tiver dados, usar os dados do print
    if (!form.value.endpoint) {
      form.value.endpoint =
        'https://edi058-8034.edialoga.com.br/api/messages/send'
    }
    if (!form.value.token) {
      form.value.token =
        '65302b98fe4f3d6e0dd67a7e4e0d2539d2bf0710c2089340213aa61b15bccf87'
    }
    if (!form.value.email) {
      form.value.email = 'admin@proges.com.br'
    }
    if (!form.value.connection) {
      form.value.connection = '2'
    }
  } else {
    // Se não existir, usar dados padrão do print
    form.value.endpoint =
      'https://edi058-8034.edialoga.com.br/api/messages/send'
    form.value.token =
      '65302b98fe4f3d6e0dd67a7e4e0d2539d2bf0710c2089340213aa61b15bccf87'
    form.value.email = 'admin@proges.com.br'
    form.value.connection = '2'
  }
}

const onSubmit = async () => {
  error.value = ''

  if (!form.value.endpoint || !form.value.token || !form.value.email) {
    error.value = 'Preencha todos os campos obrigatórios'
    return
  }

  // Incluir dados de teste no formulário
  const formData = {
    ...form.value,
    celular_destino: testForm.value.celular_destino || null,
    mensagem: testForm.value.mensagem || null,
  }

  let result
  if (form.value.id) {
    result = await whatsappApiStore.updateWhatsAppApi(
      form.value.id,
      formData
    )
  } else {
    result = await whatsappApiStore.createWhatsAppApi(formData)
    if (result.success) {
      form.value.id = result.whatsappApi.id
    }
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: 'API de WhatsApp salva com sucesso',
    })
    // Recarregar dados atualizados, incluindo os dados de teste salvos
    await loadWhatsAppApi()
  } else {
    error.value = result.message || 'Erro ao salvar API'
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao salvar API',
    })
  }
}

const onTestMessage = async () => {
  if (!form.value.id || !form.value.ativo) {
    $q.notify({
      type: 'warning',
      message: 'Configure e salve a API antes de testar',
    })
    return
  }

  testingMessage.value = true
  testResult.value = null

  // Garantir que o celular comece com 55
  let celular = testForm.value.celular_destino.replace(/\D/g, '')
  if (!celular.startsWith('55')) {
    celular = '55' + celular
  }

  const result = await whatsappApiStore.testMessage(
    celular,
    testForm.value.mensagem
  )

  testingMessage.value = false

  if (result.success) {
    // Recarregar dados atualizados, incluindo os dados de teste salvos
    await loadWhatsAppApi()
    
    testResult.value = {
      success: true,
      message: 'Mensagem enviada com sucesso!',
    }
    $q.notify({
      type: 'positive',
      message: 'Mensagem enviada com sucesso!',
    })
  } else {
    // Montar mensagem de erro mais detalhada
    let errorMessage = result.message || 'Erro ao enviar mensagem'
    
    // Se houver detalhes adicionais no erro, adicionar
    if (result.error) {
      if (typeof result.error === 'string') {
        errorMessage += `: ${result.error}`
      } else if (result.error.error) {
        errorMessage += `: ${result.error.error}`
      } else if (result.error.message) {
        errorMessage += `: ${result.error.message}`
      }
    }
    
    testResult.value = {
      success: false,
      message: errorMessage,
      details: result.error,
    }
    $q.notify({
      type: 'negative',
      message: errorMessage,
      timeout: 5000,
    })
  }
}

const goBack = () => {
  router.back()
}

onMounted(async () => {
  await loadWhatsAppApi()
})
</script>
