<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center">
      <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
      <div>
        <div class="text-h5">{{ session?.park_name || 'Detalhes da Sessão' }}</div>
        <div class="text-caption text-grey-7">Gerencie regras e monitore tentativas</div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="text-center q-pa-xl">
      <q-spinner color="primary" size="3em" />
    </div>

    <!-- Error -->
    <div v-else-if="error" class="text-negative q-pa-md">
      <q-banner rounded class="bg-negative text-white">
        {{ error }}
        <template v-slot:action>
          <q-btn flat label="Tentar novamente" @click="loadSession" />
        </template>
      </q-banner>
    </div>

    <!-- Conteúdo -->
    <div v-else-if="session">
      <!-- Informações da Sessão -->
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="row items-center justify-between">
            <div>
              <div class="text-h6">{{ session.park_name }}</div>
              <div class="text-caption text-grey-7">
                {{ formatDate(session.visit_date) }} • {{ session.mode === 'BOOK_ONCE' ? 'Reservar Uma Vez' : 'Modificar até Parar' }}
              </div>
            </div>
            <div class="row q-gutter-sm">
              <q-badge
                :color="getStatusColor(session.status)"
                :label="session.status"
                class="q-pa-sm"
              />
              <q-btn
                v-if="session.status === 'STOPPED' || session.status === 'PAUSED'"
                color="positive"
                icon="play_arrow"
                label="Iniciar"
                @click="startSession"
                :loading="actionLoading"
              />
              <q-btn
                v-if="session.status === 'RUNNING'"
                color="warning"
                icon="pause"
                label="Pausar"
                @click="pauseSession"
                :loading="actionLoading"
              />
              <q-btn
                v-if="session.status === 'RUNNING' || session.status === 'PAUSED'"
                color="negative"
                icon="stop"
                label="Parar"
                @click="stopSession"
                :loading="actionLoading"
              />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- Regras -->
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="row items-center justify-between q-mb-md">
            <div class="text-h6">Regras</div>
            <q-btn
              color="primary"
              icon="add"
              label="Adicionar Regra"
              @click="showRuleForm = true"
              size="sm"
              unelevated
            />
          </div>

          <div v-if="session.rules && session.rules.length > 0" class="q-gutter-sm">
            <q-card
              v-for="rule in session.rules"
              :key="rule.id"
              flat
              bordered
            >
              <q-card-section>
                <div class="row items-center justify-between">
                  <div>
                    <div class="text-subtitle1">{{ rule.entity_name }}</div>
                    <div class="text-caption text-grey-7">
                      Prioridade: {{ rule.priority }} • 
                      <span v-if="rule.target_time_start && rule.target_time_end">
                        Janela: {{ rule.target_time_start }} - {{ rule.target_time_end }}
                      </span>
                    </div>
                  </div>
                  <q-btn
                    flat
                    dense
                    round
                    icon="delete"
                    color="negative"
                    @click="deleteRule(rule.id)"
                  />
                </div>
              </q-card-section>
            </q-card>
          </div>
          <div v-else class="text-center text-grey-7 q-pa-md">
            Nenhuma regra cadastrada. Adicione regras para começar a buscar.
          </div>
        </q-card-section>
      </q-card>

      <!-- Tentativas Recentes -->
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="text-h6 q-mb-md">Tentativas Recentes</div>
          <div v-if="attempts.length > 0" class="q-gutter-sm">
            <q-card
              v-for="attempt in attempts.slice(0, 10)"
              :key="attempt.id"
              flat
              bordered
            >
              <q-card-section>
                <div class="row items-center justify-between">
                  <div>
                    <div class="text-subtitle2">{{ attempt.rule?.entity_name }}</div>
                    <div class="text-caption text-grey-7">
                      {{ formatDateTime(attempt.executed_at) }} • Tentativa #{{ attempt.attempt_no }}
                    </div>
                  </div>
                  <q-badge
                    :color="getAttemptStatusColor(attempt.status)"
                    :label="attempt.status"
                  />
                </div>
                <div v-if="attempt.message" class="text-caption text-grey-6 q-mt-xs">
                  {{ attempt.message }}
                </div>
              </q-card-section>
            </q-card>
          </div>
          <div v-else class="text-center text-grey-7 q-pa-md">
            Nenhuma tentativa realizada ainda.
          </div>
        </q-card-section>
      </q-card>

      <!-- Reservas -->
      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Reservas Atuais</div>
          <div v-if="reservations.length > 0" class="q-gutter-sm">
            <q-card
              v-for="reservation in reservations"
              :key="reservation.id"
              flat
              bordered
            >
              <q-card-section>
                <div class="text-subtitle2">{{ reservation.entity_name }}</div>
                <div class="text-caption text-grey-7">
                  {{ formatDateTime(reservation.reservation_time) }}
                </div>
              </q-card-section>
            </q-card>
          </div>
          <div v-else class="text-center text-grey-7 q-pa-md">
            Nenhuma reserva encontrada para esta data.
          </div>
        </q-card-section>
      </q-card>
    </div>

    <!-- Dialog para Adicionar Regra -->
    <q-dialog v-model="showRuleForm">
      <q-card style="min-width: 400px">
        <q-card-section>
          <div class="text-h6">Adicionar Regra</div>
        </q-card-section>
        <q-card-section>
          <q-form @submit="addRule" class="q-gutter-md">
            <q-input
              v-model="ruleForm.entity_id"
              label="ID da Entidade *"
              outlined
              :rules="[(val) => !!val || 'ID é obrigatório']"
            />
            <q-input
              v-model="ruleForm.entity_name"
              label="Nome da Entidade *"
              outlined
              :rules="[(val) => !!val || 'Nome é obrigatório']"
            />
            <q-input
              v-model.number="ruleForm.priority"
              label="Prioridade"
              type="number"
              min="1"
              outlined
            />
            <div class="row q-col-gutter-md">
              <div class="col-6">
                <q-input
                  v-model="ruleForm.target_time_start"
                  label="Horário Início"
                  type="time"
                  outlined
                />
              </div>
              <div class="col-6">
                <q-input
                  v-model="ruleForm.target_time_end"
                  label="Horário Fim"
                  type="time"
                  outlined
                />
              </div>
            </div>
            <div class="row q-col-gutter-md">
              <q-checkbox v-model="ruleForm.allow_earlier" label="Permitir mais cedo" />
              <q-checkbox v-model="ruleForm.allow_later" label="Permitir mais tarde" />
            </div>
            <q-input
              v-model.number="ruleForm.min_improvement_minutes"
              label="Melhoria Mínima (minutos)"
              type="number"
              outlined
            />
            <div class="row justify-end q-mt-md">
              <q-btn flat label="Cancelar" @click="showRuleForm = false" />
              <q-btn type="submit" label="Adicionar" color="primary" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { api } from 'boot/axios'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()

const sessionId = route.params.id
const session = ref(null)
const attempts = ref([])
const reservations = ref([])
const loading = ref(true)
const actionLoading = ref(false)
const error = ref(null)
const showRuleForm = ref(false)

const ruleForm = ref({
  entity_id: '',
  entity_name: '',
  priority: 1,
  target_time_start: null,
  target_time_end: null,
  allow_earlier: true,
  allow_later: true,
  min_improvement_minutes: 5,
  active: true,
})

const loadSession = async () => {
  loading.value = true
  error.value = null

  try {
    const [sessionResponse, attemptsResponse, reservationsResponse] = await Promise.all([
      api.get(`/waitmagic/sessions/${sessionId}`),
      api.get(`/waitmagic/sessions/${sessionId}/attempts`),
      api.get('/waitmagic/reservations', {
        params: { date: session.value?.visit_date || new Date().toISOString().split('T')[0] },
      }),
    ])

    if (sessionResponse.data.success) {
      session.value = sessionResponse.data.data
    }
    if (attemptsResponse.data.success) {
      attempts.value = attemptsResponse.data.data.data || []
    }
    if (reservationsResponse.data.success) {
      reservations.value = reservationsResponse.data.data || []
    }
  } catch (err) {
    console.error('Erro ao carregar sessão:', err)
    error.value = err.response?.data?.message || 'Erro ao carregar sessão'
  } finally {
    loading.value = false
  }
}

const startSession = async () => {
  actionLoading.value = true
  try {
    const response = await api.post(`/waitmagic/sessions/${sessionId}/start`)
    if (response.data.success) {
      $q.notify({ type: 'positive', message: 'Sessão iniciada!' })
      await loadSession()
    }
  } catch (err) {
    $q.notify({ type: 'negative', message: err.response?.data?.message || 'Erro ao iniciar sessão' })
  } finally {
    actionLoading.value = false
  }
}

const pauseSession = async () => {
  actionLoading.value = true
  try {
    const response = await api.post(`/waitmagic/sessions/${sessionId}/pause`)
    if (response.data.success) {
      $q.notify({ type: 'info', message: 'Sessão pausada!' })
      await loadSession()
    }
  } catch (err) {
    $q.notify({ type: 'negative', message: err.response?.data?.message || 'Erro ao pausar sessão' })
  } finally {
    actionLoading.value = false
  }
}

const stopSession = async () => {
  actionLoading.value = true
  try {
    const response = await api.post(`/waitmagic/sessions/${sessionId}/stop`)
    if (response.data.success) {
      $q.notify({ type: 'info', message: 'Sessão parada!' })
      await loadSession()
    }
  } catch (err) {
    $q.notify({ type: 'negative', message: err.response?.data?.message || 'Erro ao parar sessão' })
  } finally {
    actionLoading.value = false
  }
}

const addRule = async () => {
  try {
    const response = await api.post(`/waitmagic/sessions/${sessionId}/rules`, ruleForm.value)
    if (response.data.success) {
      $q.notify({ type: 'positive', message: 'Regra adicionada!' })
      showRuleForm.value = false
      ruleForm.value = {
        entity_id: '',
        entity_name: '',
        priority: 1,
        target_time_start: null,
        target_time_end: null,
        allow_earlier: true,
        allow_later: true,
        min_improvement_minutes: 5,
        active: true,
      }
      await loadSession()
    }
  } catch (err) {
    $q.notify({ type: 'negative', message: err.response?.data?.message || 'Erro ao adicionar regra' })
  }
}

const deleteRule = async (ruleId) => {
  $q.dialog({
    title: 'Confirmar',
    message: 'Deseja realmente remover esta regra?',
    cancel: true,
  }).onOk(async () => {
    try {
      const response = await api.delete(`/waitmagic/rules/${ruleId}`)
      if (response.data.success) {
        $q.notify({ type: 'positive', message: 'Regra removida!' })
        await loadSession()
      }
    } catch (err) {
      $q.notify({ type: 'negative', message: err.response?.data?.message || 'Erro ao remover regra' })
    }
  })
}

const getStatusColor = (status) => {
  const colorMap = {
    RUNNING: 'positive',
    PAUSED: 'warning',
    STOPPED: 'grey',
    FINISHED: 'info',
    ERROR: 'negative',
  }
  return colorMap[status] || 'grey'
}

const getAttemptStatusColor = (status) => {
  const colorMap = {
    SUCCESS: 'positive',
    NO_AVAILABILITY: 'warning',
    ERROR: 'negative',
    RATE_LIMITED: 'orange',
  }
  return colorMap[status] || 'grey'
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('pt-BR')
}

const formatDateTime = (date) => {
  return new Date(date).toLocaleString('pt-BR')
}

const goBack = () => {
  router.push('/dashboard/waitmagic')
}

onMounted(() => {
  loadSession()
})
</script>
