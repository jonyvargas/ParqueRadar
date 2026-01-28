<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center">
      <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
      <div>
        <div class="text-h5">Nova Sessão WaitMagic</div>
        <div class="text-caption text-grey-7">Configure uma nova sessão de busca automática</div>
      </div>
    </div>

    <q-card>
      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-6">
              <q-input
                v-model="form.park_name"
                label="Nome do Parque *"
                hint="Ex: Magic Kingdom, Disneyland"
                :rules="[(val) => !!val || 'Nome do parque é obrigatório']"
                outlined
              />
            </div>
            <div class="col-12 col-md-6">
              <q-input
                v-model="form.visit_date"
                label="Data da Visita *"
                type="date"
                :min="minDate"
                :rules="[(val) => !!val || 'Data da visita é obrigatória']"
                outlined
              />
            </div>
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-6">
              <q-select
                v-model="form.mode"
                :options="modeOptions"
                label="Modo *"
                :rules="[(val) => !!val || 'Modo é obrigatório']"
                outlined
                emit-value
                map-options
              />
            </div>
            <div class="col-12 col-md-6">
              <q-input
                v-model.number="form.max_attempts_per_hour"
                label="Máximo de Tentativas por Hora"
                hint="Padrão: 20"
                type="number"
                min="1"
                max="100"
                outlined
              />
            </div>
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-6">
              <q-input
                v-model.number="form.run_interval_seconds"
                label="Intervalo de Execução (segundos)"
                hint="Padrão: 60 segundos"
                type="number"
                min="10"
                max="3600"
                outlined
              />
            </div>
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
              :disable="loading"
            />
            <q-btn
              type="submit"
              label="Criar Sessão"
              color="primary"
              :loading="loading"
              unelevated
            />
          </div>
        </q-form>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { api } from 'boot/axios'

const router = useRouter()
const $q = useQuasar()

const loading = ref(false)
const error = ref('')

const form = ref({
  park_name: '',
  visit_date: '',
  mode: 'MODIFY_UNTIL_STOPPED',
  max_attempts_per_hour: 20,
  run_interval_seconds: 60,
})

const modeOptions = [
  { label: 'Reservar Uma Vez (para quando conseguir)', value: 'BOOK_ONCE' },
  { label: 'Modificar até Parar (continua melhorando)', value: 'MODIFY_UNTIL_STOPPED' },
]

const minDate = computed(() => {
  const today = new Date()
  return today.toISOString().split('T')[0]
})

const onSubmit = async () => {
  error.value = ''
  loading.value = true

  try {
    const response = await api.post('/waitmagic/sessions', form.value)
    if (response.data.success) {
      $q.notify({
        type: 'positive',
        message: 'Sessão criada com sucesso!',
      })
      router.push(`/dashboard/waitmagic/sessions/${response.data.data.id}`)
    } else {
      error.value = response.data.message || 'Erro ao criar sessão'
    }
  } catch (err) {
    console.error('Erro ao criar sessão:', err)
    error.value = err.response?.data?.message || 'Erro ao criar sessão. Tente novamente.'
    $q.notify({
      type: 'negative',
      message: error.value,
    })
  } finally {
    loading.value = false
  }
}

const goBack = () => {
  router.push('/dashboard/waitmagic')
}
</script>
