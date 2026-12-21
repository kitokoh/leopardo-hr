<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-950 py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden font-sans text-slate-200">
    <!-- Skip to content (WCAG 2.4.1, issue #5622) -->
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-[100] focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-brand-600 focus:shadow-premium"
    >{{ t('a11y.skip_to_content', 'Aller au contenu principal') }}</a>

    <!-- Animated Background -->
    <div class="absolute inset-0 z-0">
      <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] bg-brand-600/20 rounded-full blur-[120px]"></div>
      <div class="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] bg-emerald-500/20 rounded-full blur-[120px]"></div>
      <div class="absolute top-[20%] right-[10%] w-[30%] h-[30%] bg-cyan-500/10 rounded-full blur-[100px]"></div>
    </div>

    <!-- Grid Pattern overlay -->
    <div class="absolute inset-0 z-0 opacity-20" style="background-image: radial-gradient(#14b8a6 0.5px, transparent 0.5px); background-size: 24px 24px;"></div>

    <main id="main-content" class="max-w-md w-full space-y-10 relative z-10">
      <div class="text-center">
        <div class="mx-auto h-24 w-24 flex items-center justify-center rounded-3xl bg-white/5 dark:bg-slate-900/5 backdrop-blur-2xl border border-white/20 shadow-glass overflow-hidden group">
          <div class="absolute inset-0 bg-gradient-to-br from-brand-500/20 to-emerald-500/20 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
          <span class="text-4xl font-black text-white tracking-tighter relative z-10">LRH</span>
        </div>
        <h1 class="mt-8 text-center text-5xl font-black tracking-tight text-white uppercase italic">
          Leopardo
        </h1>
        <p class="mt-4 text-center text-slate-400 font-bold tracking-[0.15em] uppercase text-xs">
          Platform Administration • v{{ backendVersion || '4.24' }}
        </p>
        <p class="mt-2 text-center text-brand-400 font-black uppercase tracking-widest text-xs">
          {{ t('auth.login_subtitle', 'Connectez-vous à votre espace') }}
        </p>
      </div>

      <div class="glass-card p-1 pb-1 overflow-hidden shadow-premium">
        <div class="bg-slate-900/40 backdrop-blur-3xl p-8 rounded-[1.4rem]">
          <form novalidate class="space-y-6" @submit.prevent="handleLogin">
            <div class="space-y-5">
              <FormField
                v-if="!pendingSsoChallengeId"
                id="email"
                :label="t('auth.email_label', 'Adresse email')"
                required
                :error="fieldErrors.email"
                v-slot="{ ariaInvalid, describedBy }"
              >
                <div class="relative">
                  <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <EnvelopeIcon class="h-5 w-5 text-slate-500" />
                  </div>
                  <input
                    id="email"
                    v-model="form.email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    required
                    autofocus
                    :aria-invalid="ariaInvalid"
                    :aria-describedby="describedBy"
                    class="block w-full rounded-2xl border-0 bg-white/5 dark:bg-slate-900/5 backdrop-blur-xl py-4 pl-12 pr-4 text-white ring-1 ring-inset ring-white/10 placeholder:text-slate-600 focus:ring-2 focus:ring-inset focus:ring-brand-500 text-sm font-bold transition-all duration-300 outline-none"
                    :placeholder="t('auth.login_placeholder_email', 'admin@leopardo-rh.com')"
                  />
                </div>
              </FormField>

              <FormField
                v-if="!pendingSsoChallengeId"
                id="password"
                :label="t('auth.access_key_label', 'Mot de passe')"
                required
                :error="fieldErrors.password"
                v-slot="{ ariaInvalid, describedBy }"
              >
                <div class="relative">
                  <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <LockClosedIcon class="h-5 w-5 text-slate-500" />
                  </div>
                  <input
                    id="password"
                    v-model="form.password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    :aria-invalid="ariaInvalid"
                    :aria-describedby="describedBy"
                    class="block w-full rounded-2xl border-0 bg-white/5 dark:bg-slate-900/5 backdrop-blur-xl py-4 pl-12 pr-12 text-white ring-1 ring-inset ring-white/10 placeholder:text-slate-600 focus:ring-2 focus:ring-inset focus:ring-brand-500 text-sm font-bold transition-all duration-300 outline-none"
                    placeholder="••••••••"
                  />
                  <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-500 hover:text-white transition-colors"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? t('auth.hide_password', 'Masquer le mot de passe') : t('auth.show_password', 'Afficher le mot de passe')"
                  >
                    <EyeSlashIcon v-if="showPassword" class="h-5 w-5" />
                    <EyeIcon v-else class="h-5 w-5" />
                  </button>
                </div>
              </FormField>

              <FormField
                v-if="requiresTwoFactor"
                id="two-factor-code"
                :label="t('auth.two_fa_label', 'Code 2FA')"
                required
                :error="fieldErrors.twoFactorCode"
                v-slot="{ ariaInvalid, describedBy }"
              >
                <input
                  id="two-factor-code"
                  v-model="form.twoFactorCode"
                  name="two-factor-code"
                  type="text"
                  inputmode="numeric"
                  required
                  :aria-invalid="ariaInvalid"
                  :aria-describedby="describedBy"
                  class="block w-full rounded-2xl border-0 bg-white/5 dark:bg-slate-900/5 backdrop-blur-xl py-4 px-4 text-white ring-1 ring-inset ring-amber-500/30 focus:ring-2 focus:ring-inset focus:ring-brand-500 text-center text-2xl font-black tracking-[0.5em] transition-all duration-300 outline-none"
                  placeholder="000000"
                />
              </FormField>
              <p
                v-if="pendingSsoChallengeId"
                class="text-center text-sm font-semibold text-slate-300"
              >
                {{ t('auth.sso_mfa_hint', 'Identité confirmée. Saisissez votre code MFA pour continuer.') }}
              </p>
            </div>

            <div class="flex items-center justify-between">
              <div class="flex items-center">
                <input
                  id="remember-me"
                  v-model="form.remember"
                  name="remember-me"
                  type="checkbox"
                  class="h-4 w-4 rounded border-white/10 bg-white/5 dark:bg-slate-900/5 backdrop-blur-xl text-brand-600 focus:ring-brand-500 transition-all duration-300"
                />
                <label for="remember-me" class="ml-2 block text-xs font-black uppercase tracking-widest text-slate-400">
                  {{ t('auth.remember_me', 'Se souvenir de moi') }}
                </label>
              </div>

              <div class="text-xs font-bold">
                <span class="text-xs font-semibold text-slate-500">Support technique : support@leopardo-rh.com</span>
              </div>
            </div>

            <div v-if="error" role="alert" class="rounded-2xl bg-red-500/10 border border-red-500/20 p-4">
              <div class="flex items-center gap-3">
                <ExclamationTriangleIcon class="h-5 w-5 text-red-400 shrink-0" />
                <div class="space-y-1">
                  <!-- Issue #6675 : le titre ne doit PAS présumer « Connection error »
                       — le corps porte le vrai message (localized_message backend ou
                       erreur réseau). Titre neutre pour éviter le doublon trompeur. -->
                  <h3 class="text-xs font-black uppercase tracking-wider text-red-400">{{ t('auth.login_error_title', 'Connexion impossible') }}</h3>
                  <p class="text-xs font-bold text-red-300/80 leading-tight">{{ error }}</p>
                </div>
              </div>
            </div>

            <div class="space-y-3 pt-2">
              <button
                type="submit"
                :disabled="isLoading"
                class="group relative flex w-full justify-center rounded-2xl bg-brand-600 py-4 px-4 text-sm font-black uppercase tracking-widest text-white shadow-lg hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-slate-950 disabled:opacity-50 transition-all duration-300"
              >
                <span v-if="isLoading" class="mr-2">
                  <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                </span>
                {{ isLoading ? t('auth.loading', 'Authentification…') : t('auth.login_submit', 'Se connecter') }}
              </button>
              <button
                type="button"
                class="w-full text-center text-sm font-bold text-brand-300 hover:text-brand-200 disabled:opacity-50"
                :disabled="isLoading"
                @click="openPasswordRecovery"
              >
                {{ t('auth.forgot_password', 'Mot de passe oublié ?') }}
              </button>

              <div
                v-if="!requiresTwoFactor && (googleClientId || microsoftConfigured)"
                class="space-y-3 border-t border-white/10 pt-5"
              >
                <p class="text-center text-xs font-black uppercase tracking-widest text-slate-500">
                  {{ t('auth.or_continue_with', 'Ou continuer avec') }}
                </p>
                <div v-if="googleClientId" class="flex justify-center">
                  <div ref="googleButton" :aria-label="t('auth.continue_with_google')"></div>
                </div>
                <button
                  v-if="microsoftConfigured"
                  type="button"
                  :disabled="isLoading"
                  class="flex w-full items-center justify-center gap-3 rounded-xl border border-white/15 bg-white/5 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/10 disabled:opacity-50"
                  @click="handleMicrosoftLogin"
                >
                  <span class="grid h-4 w-4 grid-cols-2 gap-0.5" aria-hidden="true">
                    <span class="bg-[#f25022]"></span><span class="bg-[#7fba00]"></span>
                    <span class="bg-[#00a4ef]"></span><span class="bg-[#ffb900]"></span>
                  </span>
                  {{ t('auth.continue_with_microsoft', 'Continuer avec Microsoft') }}
                </button>
              </div>

              <!-- Accès démo (dev/staging uniquement — masqué en production). -->
              <div
                v-if="hasDemoPersonas"
                class="rounded-2xl border border-amber-500/20 bg-amber-500/5 p-4 space-y-3"
              >
                <div class="flex items-center gap-2">
                  <SparklesIcon class="h-4 w-4 shrink-0 text-amber-400" />
                  <h2 class="text-xs font-black uppercase tracking-widest text-amber-300">
                    {{ t('auth.demo_panel_title', 'Accès démo — choisir un profil') }}
                  </h2>
                </div>
                <p class="text-xs font-bold leading-tight text-amber-200/70">
                  {{ t('auth.demo_panel_hint', 'Environnement de démonstration : sélectionnez un profil pour vous connecter immédiatement. Désactivé en production.') }}
                </p>
                <div class="grid gap-2">
                  <button
                    v-for="persona in demoPersonas"
                    :key="persona.email"
                    type="button"
                    :disabled="isLoading"
                    class="flex w-full items-center justify-between gap-2 rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-left hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:opacity-50 transition-all duration-300"
                    @click="useDemoAccount(persona)"
                  >
                    <span class="min-w-0">
                      <span class="block truncate text-xs font-bold text-slate-200">{{ persona.label }}</span>
                      <span class="block truncate text-xs text-slate-500">{{ persona.email }}</span>
                    </span>
                    <span class="ml-2 shrink-0 rounded-full bg-brand-500/15 px-2 py-0.5 text-xs font-black uppercase tracking-wider text-brand-300">
                      {{ persona.badge }}
                    </span>
                  </button>
                </div>
              </div>

              <!-- Démo indisponible : API injoignable (jamais en prod : 404 → silence). -->
              <p
                v-if="demoUnavailable"
                role="status"
                class="text-xs font-bold leading-tight text-amber-300/80"
              >
                {{ t('auth.demo.unavailable') }}
              </p>

            </div>
          </form>
        </div>
      </div>

      <div
        v-if="showPasswordRecovery"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="platform-password-recovery-title"
      >
        <section class="w-full max-w-md rounded-2xl border border-white/10 bg-slate-900 p-6 shadow-2xl">
          <div class="mb-5 flex items-start justify-between gap-4">
            <div>
              <h2 id="platform-password-recovery-title" class="text-xl font-black text-white">
                {{ t('auth.password_recovery_title', 'Récupérer l’accès') }}
              </h2>
              <p class="mt-1 text-sm text-slate-400">
                {{ t('auth.password_recovery_hint', 'Nous enverrons un code à usage unique à l’adresse du compte opérateur.') }}
              </p>
            </div>
            <button type="button" class="text-slate-400 hover:text-white" @click="closePasswordRecovery" aria-label="Fermer">✕</button>
          </div>
          <form class="space-y-4" @submit.prevent="completePasswordRecovery">
            <label class="block text-sm font-bold text-slate-300" for="recovery-email">
              {{ t('auth.email_label', 'Adresse email') }}
              <input
                id="recovery-email"
                v-model="recoveryForm.email"
                type="email"
                autocomplete="email"
                required
                maxlength="150"
                class="mt-2 block w-full rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-white outline-none focus:border-brand-500"
              >
            </label>
            <template v-if="recoveryCodeRequested">
              <p class="text-sm text-slate-400">
                {{ t('auth.password_recovery_sent', 'Si ce compte existe, un code a été envoyé. Il expire dans 15 minutes.') }}
              </p>
              <label class="block text-sm font-bold text-slate-300" for="recovery-code">
                {{ t('auth.recovery_code', 'Code de récupération') }}
                <input
                  id="recovery-code"
                  v-model="recoveryForm.code"
                  type="text"
                  autocomplete="one-time-code"
                  required
                  minlength="64"
                  maxlength="64"
                  class="mt-2 block w-full rounded-xl border border-white/10 bg-white/5 px-4 py-3 font-mono text-white outline-none focus:border-brand-500"
                >
              </label>
              <label class="block text-sm font-bold text-slate-300" for="recovery-new-password">
                {{ t('settingsPage.newPassword', 'Nouveau mot de passe') }}
                <input
                  id="recovery-new-password"
                  v-model="recoveryForm.new_password"
                  type="password"
                  autocomplete="new-password"
                  minlength="12"
                  required
                  class="mt-2 block w-full rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-white outline-none focus:border-brand-500"
                >
              </label>
              <label class="block text-sm font-bold text-slate-300" for="recovery-confirm-password">
                {{ t('settingsPage.confirmPassword', 'Confirmer le mot de passe') }}
                <input
                  id="recovery-confirm-password"
                  v-model="recoveryForm.new_password_confirmation"
                  type="password"
                  autocomplete="new-password"
                  minlength="12"
                  required
                  class="mt-2 block w-full rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-white outline-none focus:border-brand-500"
                >
              </label>
            </template>
            <p v-if="recoveryError" role="alert" class="text-sm font-semibold text-red-300">{{ recoveryError }}</p>
            <p v-if="recoveryComplete" role="status" class="text-sm font-semibold text-emerald-300">
              {{ t('auth.password_recovery_complete', 'Mot de passe modifié. Connectez-vous avec votre nouveau mot de passe.') }}
            </p>
            <div class="flex justify-end gap-3 pt-2">
              <button type="button" class="rounded-xl px-4 py-2 text-sm font-bold text-slate-300 hover:bg-white/5" @click="closePasswordRecovery">
                {{ t('auth.cancel', 'Annuler') }}
              </button>
              <button
                v-if="!recoveryCodeRequested"
                type="button"
                :disabled="recoveryLoading"
                class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-black text-white disabled:opacity-50"
                @click="requestPasswordRecovery"
              >
                {{ recoveryLoading ? t('auth.loading', 'Chargement…') : t('auth.send_recovery_code', 'Envoyer le code') }}
              </button>
              <button
                v-else-if="!recoveryComplete"
                type="submit"
                :disabled="recoveryLoading"
                class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-black text-white disabled:opacity-50"
              >
                {{ recoveryLoading ? t('auth.loading', 'Chargement…') : t('auth.reset_password', 'Réinitialiser le mot de passe') }}
              </button>
            </div>
          </form>
        </section>
      </div>

      <!-- Legal & Info Footer -->
      <div class="flex items-center justify-between px-2 text-xs font-black uppercase tracking-widest text-slate-600">
        <span>© 2026 Leopardo Systems</span>
        <div class="flex items-center gap-4">
          <span class="hover:text-slate-400 transition-colors cursor-not-allowed">Sécurité</span>
          <span class="hover:text-slate-400 transition-colors cursor-not-allowed">Support</span>
        </div>
      </div>
    </main>

  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  LockClosedIcon,
  EnvelopeIcon,
  ExclamationTriangleIcon,
  EyeIcon,
  EyeSlashIcon,
  SparklesIcon,
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { translate } from '@/i18n/index.js'
import api from '@/services/api'
import FormField from '@/components/common/FormField.vue'

const router = useRouter()
const authStore = useAuthStore()
const localeStore = useLocaleStore()
const t = (key, fallback = '') => translate(localeStore.current, key, fallback)
const googleClientId = ref(import.meta.env.VITE_GOOGLE_WEB_CLIENT_ID || '')
const microsoftClientId = ref(import.meta.env.VITE_MICROSOFT_PLATFORM_CLIENT_ID || '')
const microsoftTenantId = ref(import.meta.env.VITE_MICROSOFT_PLATFORM_TENANT_ID || '')
const microsoftRedirectUri = ref(import.meta.env.VITE_MICROSOFT_PLATFORM_REDIRECT_URI || '')
const microsoftConfigured = computed(() => Boolean(microsoftClientId.value && microsoftTenantId.value))
const googleButton = ref(null)
const showPasswordRecovery = ref(false)
const recoveryCodeRequested = ref(false)
const recoveryLoading = ref(false)
const recoveryError = ref('')
const recoveryComplete = ref(false)
const recoveryForm = reactive({
  email: '',
  code: '',
  new_password: '',
  new_password_confirmation: '',
})

// #4953 (audit 2026-08-17) : le label de version était codé en dur (v4.16).
// Alimenté depuis GET /api/v1/health (champ `version`), fallback statique si
// l'API est injoignable (login fonctionnel hors-ligne / API down).
const backendVersion = ref('')

api.get('/health')
  .then((res) => {
    const v = res?.data?.version ?? res?.version
    if (typeof v === 'string' && v.trim() !== '') {
      backendVersion.value = v.replace(/^v/i, '')
    }
  })
  .catch(() => {
    // fallback silencieux : le label statique s'affiche.
  })

const form = reactive({
  email: '',
  password: '',
  twoFactorCode: '',
  remember: false,
})

const isLoading = ref(false)
const error = ref('')
const requiresTwoFactor = ref(false)
const showPassword = ref(false)
const attempted = ref(false)

// S-6 (#1666) : feedback inline par champ (aria-invalid + aria-describedby).
const fieldErrors = computed(() => {
  if (!attempted.value) return {}
  const errors = {}
  const ssoChallenge = !!authStore.pendingSsoChallengeId
  if (!ssoChallenge && !form.email) {
    errors.email = t('auth.email_required', "L'adresse email est requise.")
  } else if (!ssoChallenge && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(form.email)) {
    errors.email = t('auth.email_invalid', "Le format de l'adresse email est invalide.")
  }
  if (!ssoChallenge && !form.password) {
    errors.password = t('auth.access_key_required', 'Le mot de passe est requis.')
  }
  if (requiresTwoFactor.value && !form.twoFactorCode) {
    errors.twoFactorCode = t('auth.two_factor_required', 'Le code 2FA est requis.')
  }
  return errors
})

/**
 * Accès démo (issues #6922, #6524) — **DEV / STAGING UNIQUEMENT, par construction**.
 *
 * Le panneau n'apparaît que si le backend expose des personas via
 * `GET /api/v1/demo-users` (mode démo activé côté serveur — `DEMO_MODE_ENABLED`).
 * Hors mode démo — donc **toujours en production**, où l'endpoint répond 404 —
 * la liste reste vide et rien n'est rendu : aucun identifiant n'est codé en dur
 * dans l'UI (le bundle ne contient plus de credentials, cf. #4511 / #6922).
 *
 * L'utilisateur choisit un profil et se connecte en un clic. Le contrat de
 * données est identique à celui du portail web
 * (front/web/src/app/auth/login/page.tsx) : `{ super_admin, companies[].users[] }`.
 */
const demoPersonas = ref([])

// `v-if` sur un booléen nommé : évite une expression inline dans le template
// (garde i18n « no new hardcoded strings » — PA2-I18N-014).
const hasDemoPersonas = computed(() => demoPersonas.value.length > 0)

// Vrai seulement si l'API est injoignable (≠ 404, qui signifie « démo
// désactivée » : c'est le cas en production → on reste silencieux).
const demoUnavailable = ref(false)

function buildDemoPersonas(responseBody) {
  // axios: responseBody = corps JSON ; le endpoint renvoie { data: {...} } ou {...}.
  const root = responseBody?.data ?? responseBody ?? {}
  const personas = []

  // #7402 — l'admin dashboard ne rend QUE sa propre surface. Les personas
  // `web-manager` / `kiosk-supervisor` / `mobile-employee` s'authentifient sur
  // une autre surface : les afficher ici créait des boutons structurellement
  // inconnexibles (POST /platform/auth/login ne connaît que `super_admins`).
  const superAdmin = root.super_admin
  if (superAdmin?.surface === 'admin-platform' && typeof superAdmin?.email === 'string' && typeof superAdmin?.password === 'string') {
    personas.push({
      label: superAdmin.label || t('auth.demo_super_admin_label'),
      email: superAdmin.email,
      password: superAdmin.password,
      badge: t('auth.demo_badge_platform', 'Plateforme'),
    })
  }

  const companies = Array.isArray(root.companies) ? root.companies : []
  for (const company of companies) {
    const users = Array.isArray(company?.users) ? company.users : []
    for (const user of users) {
      if (user?.surface !== 'admin-platform') continue
      if (typeof user?.email !== 'string' || typeof user?.password !== 'string') continue
      const companyName = company?.name || 'Tenant'
      personas.push({
        label: user.name || user.email,
        email: user.email,
        password: user.password,
        badge: user.manager_role ? `${companyName} · ${user.manager_role}` : companyName,
      })
    }
  }

  return personas
}

onMounted(() => {
  api
    .get('/demo-users')
    .then((res) => {
      demoPersonas.value = buildDemoPersonas(res?.data)
    })
    .catch((err) => {
      // 404 = mode démo volontairement désactivé (production) → silence.
      // Toute autre erreur = API injoignable → on l'affiche (en dev, un
      // panneau absent était indiscernable d'une panne d'API).
      demoPersonas.value = []
      if (err?.response?.status !== 404) {
        demoUnavailable.value = true
      }
    })
})

onMounted(async () => {
  await loadIdentityProviderConfig()
  if (googleClientId.value) {
    await nextTick()
    await initializeGoogleButton()
  }
})

async function loadIdentityProviderConfig() {
  try {
    const response = await api.get('/platform/auth/providers')
    const providers = response.data?.data || {}
    if (typeof providers.google?.web_client_id === 'string' && providers.google.web_client_id.trim() !== '') {
      googleClientId.value = providers.google.web_client_id
    }
    if (typeof providers.microsoft?.client_id === 'string' && providers.microsoft.client_id.trim() !== '') {
      microsoftClientId.value = providers.microsoft.client_id
    }
    if (typeof providers.microsoft?.tenant_id === 'string' && providers.microsoft.tenant_id.trim() !== '') {
      microsoftTenantId.value = providers.microsoft.tenant_id
    }
    if (typeof providers.microsoft?.web_redirect_uri === 'string' && providers.microsoft.web_redirect_uri.trim() !== '') {
      microsoftRedirectUri.value = providers.microsoft.web_redirect_uri
    }
  } catch {
    // Build-time public values remain a safe fallback while the API is offline.
  }
}

async function initializeGoogleButton() {
  try {
    if (!window.google?.accounts?.id) {
      await new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-admin-google-identity]')
        if (existing) {
          if (existing.dataset.loaded === 'true') {
            resolve()
            return
          }
          existing.addEventListener('load', resolve, { once: true })
          existing.addEventListener('error', reject, { once: true })
          return
        }
        const script = document.createElement('script')
        script.src = 'https://accounts.google.com/gsi/client'
        script.async = true
        script.defer = true
        script.dataset.adminGoogleIdentity = 'true'
        script.onload = () => {
          script.dataset.loaded = 'true'
          resolve()
        }
        script.onerror = reject
        document.head.appendChild(script)
      })
    }

    window.google.accounts.id.initialize({
      client_id: googleClientId.value,
      callback: (response) => {
        if (response?.credential) void finishSso('google', response.credential)
      },
    })
    if (googleButton.value) {
      window.google.accounts.id.renderButton(googleButton.value, {
        type: 'standard',
        theme: 'outline',
        text: 'continue_with',
        shape: 'pill',
        size: 'large',
        width: 320,
      })
    }
  } catch (loadError) {
    error.value = t('auth.google_provider_unavailable', 'Google est indisponible pour le moment.')
    console.warn('Google Identity Services unavailable:', loadError)
  }
}

async function finishSso(provider, idToken) {
  if (isLoading.value) return
  error.value = ''
  isLoading.value = true
  try {
    const result = await authStore.loginWithSso(provider, idToken)
    if (result.success) {
      requiresTwoFactor.value = false
      form.twoFactorCode = ''
      await router.push('/')
    } else if (result.requiresTwoFactor) {
      requiresTwoFactor.value = true
      form.twoFactorCode = ''
      error.value = result.message || t('auth.two_fa_required_msg', 'Un code de vérification est requis.')
    } else {
      error.value = result.message || t('auth.connection_error', 'Erreur de connexion.')
    }
  } finally {
    isLoading.value = false
  }
}

async function handleMicrosoftLogin() {
  if (!microsoftConfigured.value || isLoading.value) return
  error.value = ''
  isLoading.value = true
  try {
    const { PublicClientApplication } = await import('@azure/msal-browser')
    const client = new PublicClientApplication({
      auth: {
        clientId: microsoftClientId.value,
        authority: `https://login.microsoftonline.com/${microsoftTenantId.value}`,
        redirectUri: microsoftRedirectUri.value || window.location.origin,
      },
      cache: { cacheLocation: 'sessionStorage' },
    })
    await client.initialize()
    const result = await client.loginPopup({
      scopes: ['openid', 'profile', 'email'],
      prompt: 'select_account',
    })
    if (!result.idToken) throw new Error(t('auth.microsoft_token_missing', 'Microsoft n’a pas renvoyé de jeton d’identité.'))
    isLoading.value = false
    await finishSso('microsoft', result.idToken)
  } catch (loginError) {
    error.value = loginError?.message || t('auth.microsoft_provider_unavailable', 'La connexion Microsoft n’a pas abouti.')
  } finally {
    isLoading.value = false
  }
}

function openPasswordRecovery() {
  recoveryForm.email = form.email.trim()
  recoveryForm.code = ''
  recoveryForm.new_password = ''
  recoveryForm.new_password_confirmation = ''
  recoveryCodeRequested.value = false
  recoveryLoading.value = false
  recoveryError.value = ''
  recoveryComplete.value = false
  showPasswordRecovery.value = true
}

function closePasswordRecovery() {
  showPasswordRecovery.value = false
  recoveryError.value = ''
}

async function requestPasswordRecovery() {
  if (recoveryLoading.value) return
  recoveryError.value = ''
  if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(recoveryForm.email.trim())) {
    recoveryError.value = t('auth.email_invalid', "Le format de l'adresse email est invalide.")
    return
  }
  recoveryLoading.value = true
  try {
    const result = await authStore.requestPlatformPasswordReset(recoveryForm.email.trim())
    if (result.success) {
      recoveryCodeRequested.value = true
    } else {
      recoveryError.value = result.message
    }
  } finally {
    recoveryLoading.value = false
  }
}

async function completePasswordRecovery() {
  if (!recoveryCodeRequested.value) {
    await requestPasswordRecovery()
    return
  }
  recoveryError.value = ''
  if (recoveryForm.code.trim().length !== 64) {
    recoveryError.value = t('auth.recovery_code_invalid', 'Saisissez le code complet reçu par email.')
    return
  }
  if (recoveryForm.new_password.length < 12 || !/\d/.test(recoveryForm.new_password)) {
    recoveryError.value = t('auth.password_policy', 'Utilisez au moins 12 caractères et un chiffre.')
    return
  }
  if (recoveryForm.new_password !== recoveryForm.new_password_confirmation) {
    recoveryError.value = t('settingsPage.passwordsMismatch', 'Les mots de passe ne correspondent pas.')
    return
  }
  recoveryLoading.value = true
  try {
    const result = await authStore.resetPlatformPassword({
      email: recoveryForm.email.trim(),
      code: recoveryForm.code.trim(),
      new_password: recoveryForm.new_password,
      new_password_confirmation: recoveryForm.new_password_confirmation,
    })
    if (result.success) {
      recoveryComplete.value = true
      form.email = recoveryForm.email.trim()
      form.password = ''
    } else {
      recoveryError.value = result.message
    }
  } finally {
    recoveryLoading.value = false
  }
}

function useDemoAccount(persona) {
  form.email = persona.email
  form.password = persona.password
  form.twoFactorCode = ''
  handleLogin()
}

async function handleLogin() {
  if (isLoading.value) return

  error.value = ''
  attempted.value = true
  if (Object.keys(fieldErrors.value).length > 0) {
    isLoading.value = false
    return
  }
  isLoading.value = true

  try {
    const result = authStore.pendingSsoChallengeId
      ? await authStore.verifySsoMfa(form.twoFactorCode)
      : await authStore.login({
          email: form.email,
          password: form.password,
          remember: form.remember,
          two_fa_code: form.twoFactorCode || undefined,
        })

    if (result.success) {
      requiresTwoFactor.value = false
      form.twoFactorCode = ''
      router.push('/')
    } else if (result.requiresTwoFactor) {
      requiresTwoFactor.value = true
      error.value = result.message || t('auth.two_fa_required_msg', 'Un code de vérification est requis.')
    } else if (result.challengeExpired) {
      requiresTwoFactor.value = false
      form.twoFactorCode = ''
      error.value = result.message || t('auth.sso_challenge_expired', 'La vérification a expiré. Recommencez la connexion.')
    } else {
      error.value = result.message || t('auth.connection_error', 'Erreur de connexion.')
    }
  } catch (err) {
    error.value = t('auth.unexpected_error', 'Une erreur inattendue est survenue.')
    console.error('Login error:', err)
  } finally {
    isLoading.value = false
  }
}
</script>

<style scoped>
@reference '../../style.css';
input:focus {
  @apply ring-brand-500 border-brand-500 shadow-[0_0_15px_rgba(20,184,166,0.1)];
}
</style>

