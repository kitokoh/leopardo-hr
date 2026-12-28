<template>
  <div class="space-y-6 max-w-4xl">
    <div>
      <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ t('verinoxCommerce.title') }}</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ t('verinoxCommerce.subtitle') }}</p>
    </div>

    <div v-if="loading" class="glass-card p-6 text-sm text-slate-500 dark:text-slate-400">{{ t('verinoxCommerce.loading') }}</div>
    <div v-else-if="loadError" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200" role="alert">
      <p>{{ loadError }}</p>
      <button class="mt-2 font-semibold underline" type="button" @click="load">{{ t('verinoxCommerce.retry') }}</button>
    </div>

    <template v-else>
      <section class="glass-card p-6">
        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ t('verinoxCommerce.policyTitle') }}</h2>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
          <div><dt class="font-semibold text-slate-700 dark:text-slate-200">{{ t('verinoxCommerce.freePeriod') }}</dt><dd class="text-slate-600 dark:text-slate-400">{{ policy.free_months }} {{ t('verinoxCommerce.months') }}</dd></div>
          <div><dt class="font-semibold text-slate-700 dark:text-slate-200">{{ t('verinoxCommerce.renewal') }}</dt><dd class="text-slate-600 dark:text-slate-400">{{ t('verinoxCommerce.annualOptIn') }}</dd></div>
          <div><dt class="font-semibold text-slate-700 dark:text-slate-200">{{ t('verinoxCommerce.currency') }}</dt><dd class="text-slate-600 dark:text-slate-400">{{ policy.currency }}</dd></div>
          <div><dt class="font-semibold text-slate-700 dark:text-slate-200">{{ t('verinoxCommerce.lifetime') }}</dt><dd class="text-slate-600 dark:text-slate-400">{{ t('verinoxCommerce.lifetimeNo') }}</dd></div>
        </dl>
        <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">{{ t('verinoxCommerce.policyHint') }}</p>
      </section>

      <section class="glass-card p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ t('verinoxCommerce.offerTitle') }}</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ t('verinoxCommerce.offerHint') }}</p>
          </div>
          <span class="rounded-full border px-3 py-1 text-xs font-bold" :class="setupComplete ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200'">
            {{ setupComplete ? t('verinoxCommerce.setupComplete') : t('verinoxCommerce.setupIncomplete') }}
          </span>
        </div>

        <form class="mt-5 grid gap-4 sm:grid-cols-2" @submit.prevent="save">
          <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ t('verinoxCommerce.sellerName') }}
            <input v-model.trim="form.seller_legal_name" class="input" maxlength="200" autocomplete="organization" />
          </label>
          <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ t('verinoxCommerce.sellerCountry') }}
            <input v-model="form.seller_country_code" class="input uppercase" minlength="2" maxlength="2" autocomplete="country" placeholder="TR" @input="form.seller_country_code = form.seller_country_code.toUpperCase()" />
          </label>
          <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ t('verinoxCommerce.annualPrice') }}
            <input v-model="form.annual_price_minor" class="input tabular-nums" type="number" min="1" max="999999999" step="1" inputmode="numeric" />
            <span class="text-xs font-normal text-slate-500 dark:text-slate-400">{{ t('verinoxCommerce.annualPriceHint') }}</span>
          </label>
          <div class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
            <span>{{ t('verinoxCommerce.gateway') }}</span>
            <div class="input bg-slate-50 dark:bg-slate-800">Iyzico</div>
            <span class="text-xs font-normal text-slate-500 dark:text-slate-400">{{ t('verinoxCommerce.gatewayHint') }}</span>
          </div>
          <label class="sm:col-span-2 flex items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm text-slate-700 dark:border-slate-700 dark:text-slate-200">
            <input v-model="form.tax_policy_confirmed" class="mt-1 h-4 w-4 rounded" type="checkbox" />
            <span>{{ t('verinoxCommerce.taxConfirm') }}</span>
          </label>
          <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
            <button class="btn-primary" type="submit" :disabled="saving">{{ saving ? t('verinoxCommerce.saving') : t('verinoxCommerce.save') }}</button>
            <button v-if="dirty" class="btn-secondary" type="button" :disabled="saving" @click="reset">{{ t('verinoxCommerce.cancel') }}</button>
            <span v-if="saveMessage" class="text-sm" :class="saveError ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'" role="status" aria-live="polite">{{ saveMessage }}</span>
          </div>
        </form>
      </section>

      <section class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-900 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200">
        <h2 class="font-bold">{{ t('verinoxCommerce.checkoutClosedTitle') }}</h2>
        <p class="mt-1 text-sm">{{ t('verinoxCommerce.checkoutClosedBody') }}</p>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api from '@/services/api'
import { translate } from '@/i18n/index.js'
import { useLocaleStore } from '@/stores/locale.js'

const localeStore = useLocaleStore()
const t = (key, fallback = '') => translate(localeStore.current, key) || fallback || key
const BASE = '/admin/platform/verinox/commercial-settings'
const loading = ref(true)
const loadError = ref('')
const saving = ref(false)
const saveError = ref(false)
const saveMessage = ref('')
const setupComplete = ref(false)
const policy = reactive({ free_months: 12, renewal_interval_months: 12, currency: 'TRY' })
const empty = () => ({ seller_legal_name: '', seller_country_code: '', annual_price_minor: '', tax_policy_confirmed: false })
const form = reactive(empty())
const persisted = ref(empty())
const dirty = computed(() => Object.keys(form).some((key) => form[key] !== persisted.value[key]))

function applyOffer(offer) {
  const next = {
    seller_legal_name: offer?.seller_legal_name ?? '',
    seller_country_code: offer?.seller_country_code ?? '',
    annual_price_minor: offer?.annual_price_minor ?? '',
    tax_policy_confirmed: offer?.tax_policy_confirmed === true,
  }
  Object.assign(form, next)
  persisted.value = { ...next }
}

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const { data } = await api.get(BASE)
    const current = data?.data
    if (!current || current.settings_available !== true || !current.offer || !current.policy) throw new Error('unavailable')
    Object.assign(policy, current.policy)
    setupComplete.value = current.commercial_setup_complete === true
    applyOffer(current.offer)
  } catch (error) {
    loadError.value = t('verinoxCommerce.loadError')
    console.warn('[admin] Verinox commercial settings load failed', error)
  } finally {
    loading.value = false
  }
}

function reset() {
  applyOffer(persisted.value)
  saveMessage.value = ''
}

async function save() {
  saveMessage.value = ''
  saveError.value = false
  if (form.seller_country_code && !/^[A-Z]{2}$/.test(form.seller_country_code)) {
    saveError.value = true
    saveMessage.value = t('verinoxCommerce.countryInvalid')
    return
  }
  if (form.annual_price_minor !== '' && (!Number.isInteger(Number(form.annual_price_minor)) || Number(form.annual_price_minor) < 1)) {
    saveError.value = true
    saveMessage.value = t('verinoxCommerce.priceInvalid')
    return
  }

  saving.value = true
  try {
    const { data } = await api.put(BASE, {
      seller_legal_name: form.seller_legal_name || null,
      seller_country_code: form.seller_country_code || null,
      annual_price_minor: form.annual_price_minor === '' ? null : Number(form.annual_price_minor),
      tax_policy_confirmed: form.tax_policy_confirmed,
    })
    applyOffer(data?.data?.current)
    await load()
    saveMessage.value = t('verinoxCommerce.saved')
  } catch (error) {
    saveError.value = true
    saveMessage.value = error?.response?.data?.message || t('verinoxCommerce.saveError')
    console.warn('[admin] Verinox commercial settings save failed', error)
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
