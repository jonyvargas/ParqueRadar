<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Plano' : 'Novo Plano' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações do plano' : 'Preencha os dados do novo plano' }}
          </div>
        </div>
      </div>
    </div>

    <q-card>
      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-6">
              <q-input
                v-model="form.nome"
                label="Nome *"
                hint="Nome interno do plano"
                :rules="[(val) => !!val || 'Nome é obrigatório']"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="label" />
                </template>
              </q-input>
            </div>

            <div class="col-12 col-md-6">
              <q-input
                v-model="form.slug"
                label="Slug *"
                hint="Identificador único (ex: plan-basico)"
                :rules="[(val) => !!val || 'Slug é obrigatório']"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="code" />
                </template>
              </q-input>
            </div>
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12">
              <q-input
                v-model="form.titulo_exibicao"
                label="Título para Exibição *"
                hint="Título que será exibido para o usuário"
                :rules="[(val) => !!val || 'Título é obrigatório']"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="title" />
                </template>
              </q-input>
            </div>
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12">
              <q-input
                v-model="form.descricao"
                label="Descrição"
                type="textarea"
                rows="3"
                hint="Descrição detalhada do plano"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="description" />
                </template>
              </q-input>
            </div>
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12 col-md-4">
              <q-input
                v-model.number="form.preco_centavos"
                label="Preço (centavos) *"
                hint="Ex: 6000 para 60.00"
                type="number"
                :rules="[(val) => val > 0 || 'Preço deve ser maior que zero']"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="attach_money" />
                </template>
              </q-input>
            </div>

            <div class="col-12 col-md-4">
              <q-input
                v-model="form.moeda"
                label="Moeda *"
                hint="Ex: USD, BRL"
                :rules="[(val) => !!val || 'Moeda é obrigatória']"
                outlined
                :loading="planStore.loading"
                maxlength="3"
              >
                <template v-slot:prepend>
                  <q-icon name="currency_exchange" />
                </template>
              </q-input>
            </div>

            <div class="col-12 col-md-4">
              <q-select
                v-model="form.tipo_cobranca"
                :options="tipoCobrancaOptions"
                label="Tipo de Cobrança *"
                :rules="[(val) => !!val || 'Tipo de cobrança é obrigatório']"
                outlined
                emit-value
                map-options
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="schedule" />
                </template>
              </q-select>
            </div>
          </div>

          <div v-if="form.tipo_cobranca === 'DIAS'" class="row q-col-gutter-md">
            <div class="col-12 col-md-4">
              <q-input
                v-model.number="form.duracao_em_dias"
                label="Duração em Dias *"
                hint="Quantidade de dias de acesso"
                type="number"
                :rules="[
                  (val) => !!val || 'Duração é obrigatória para cobrança por dias',
                  (val) => val > 0 || 'Duração deve ser maior que zero',
                ]"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="event" />
                </template>
              </q-input>
            </div>
          </div>

          <div class="row q-col-gutter-md items-center">
            <div class="col-12 col-md-3">
              <q-input
                v-model.number="form.ordem"
                label="Ordem"
                hint="Ordem de exibição"
                type="number"
                outlined
                :loading="planStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="sort" />
                </template>
              </q-input>
            </div>

            <div class="col-12 col-md-3">
              <div class="q-mt-md">
                <q-toggle
                  v-model="form.ativo"
                  label="Ativo"
                  :loading="planStore.loading"
                />
              </div>
            </div>

            <div class="col-12 col-md-3">
              <div class="q-mt-md">
                <q-toggle
                  v-model="form.destaque"
                  label="Destaque"
                  :loading="planStore.loading"
                />
              </div>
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
              :disable="planStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="planStore.loading"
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
import { usePlanStore } from 'src/stores/plan-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const planStore = usePlanStore()

const isEdit = computed(() => !!route.params.id)
const planId = computed(() => route.params.id)

const form = ref({
  nome: '',
  slug: '',
  titulo_exibicao: '',
  descricao: '',
  preco_centavos: 0,
  moeda: 'USD',
  tipo_cobranca: 'MENSAL',
  duracao_em_dias: null,
  ativo: true,
  destaque: false,
  ordem: 0,
  recursos: null,
  limites: null,
  metadata: null,
})

const error = ref('')

const tipoCobrancaOptions = [
  { label: 'Dias', value: 'DIAS' },
  { label: 'Mensal', value: 'MENSAL' },
  { label: 'Anual', value: 'ANUAL' },
  { label: 'Vitalício', value: 'VITALICIO' },
]

const loadPlan = async () => {
  if (!isEdit.value) return

  const result = await planStore.fetchPlan(planId.value)
  if (result.success) {
    form.value = {
      nome: result.plan.nome || '',
      slug: result.plan.slug || '',
      titulo_exibicao: result.plan.titulo_exibicao || '',
      descricao: result.plan.descricao || '',
      preco_centavos: result.plan.preco_centavos || 0,
      moeda: result.plan.moeda || 'USD',
      tipo_cobranca: result.plan.tipo_cobranca || 'MENSAL',
      duracao_em_dias: result.plan.duracao_em_dias || null,
      ativo: result.plan.ativo !== undefined ? result.plan.ativo : true,
      destaque: result.plan.destaque !== undefined ? result.plan.destaque : false,
      ordem: result.plan.ordem || 0,
      recursos: result.plan.recursos || null,
      limites: result.plan.limites || null,
      metadata: result.plan.metadata || null,
    }
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar plano',
    })
    goBack()
  }
}

const onSubmit = async () => {
  error.value = ''

  if (!form.value.nome || !form.value.slug || !form.value.titulo_exibicao) {
    error.value = 'Preencha todos os campos obrigatórios'
    return
  }

  if (form.value.tipo_cobranca === 'DIAS' && !form.value.duracao_em_dias) {
    error.value = 'Duração em dias é obrigatória para cobrança por dias'
    return
  }

  const formData = {
    nome: form.value.nome,
    slug: form.value.slug,
    titulo_exibicao: form.value.titulo_exibicao,
    descricao: form.value.descricao || null,
    preco_centavos: form.value.preco_centavos,
    moeda: form.value.moeda,
    tipo_cobranca: form.value.tipo_cobranca,
    duracao_em_dias: form.value.duracao_em_dias || null,
    ativo: form.value.ativo,
    destaque: form.value.destaque,
    ordem: form.value.ordem || 0,
    recursos: form.value.recursos || null,
    limites: form.value.limites || null,
    metadata: form.value.metadata || null,
  }

  let result
  if (isEdit.value) {
    result = await planStore.updatePlan(planId.value, formData)
  } else {
    result = await planStore.createPlan(formData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value ? 'Plano atualizado com sucesso!' : 'Plano criado com sucesso!',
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
  router.push('/dashboard/admin/planos')
}

onMounted(async () => {
  await loadPlan()
})
</script>
