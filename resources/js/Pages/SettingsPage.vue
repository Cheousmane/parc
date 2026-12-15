<template>
  <Head><title>Paramètres — Gestion Parc Informatique CALME MALI</title></Head>
  <AppLayout>
    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Compte</p>
          <h1 class="dash-title">Paramètres</h1>
          <p class="dash-subtitle">
            Gérez vos informations personnelles, la sécurité de votre compte et vos préférences d'affichage.
          </p>
        </div>
        <div class="dash-head-actions">
          <BaseBadge :variant="accountRole === 'admin' ? 'brand' : 'neutral'" dot>
            {{ accountRole === 'admin' ? 'Administrateur' : 'Utilisateur' }}
          </BaseBadge>
        </div>
      </header>

      <div class="settings-layout">
        <!-- Résumé & navigation -->
        <aside class="card settings-aside" aria-label="Résumé du compte">
          <div class="profile-card">
            <div class="avatar" :aria-label="`Avatar de ${profileForm.name || accountName}`">
              <span>{{ initials }}</span>
            </div>
            <div class="profile-card-copy">
              <p class="profile-name">{{ profileForm.name || accountName || 'Utilisateur' }}</p>
              <p class="profile-login">@{{ accountLogin }}</p>
            </div>
          </div>

          <div class="aside-nav" role="tablist" aria-label="Sections des paramètres">
            <button
              type="button"
              role="tab"
              :aria-selected="tab === 'profile' ? 'true' : 'false'"
              class="aside-nav-item"
              :class="{ active: tab === 'profile' }"
              @click="tab = 'profile'"
            >
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
              </svg>
              <span>Profil</span>
            </button>
            <button
              type="button"
              role="tab"
              :aria-selected="tab === 'security' ? 'true' : 'false'"
              class="aside-nav-item"
              :class="{ active: tab === 'security' }"
              @click="tab = 'security'"
            >
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
              </svg>
              <span>Sécurité</span>
            </button>
            <button
              type="button"
              role="tab"
              :aria-selected="tab === 'appearance' ? 'true' : 'false'"
              class="aside-nav-item"
              :class="{ active: tab === 'appearance' }"
              @click="tab = 'appearance'"
            >
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
              </svg>
              <span>Apparence</span>
            </button>
          </div>

          <div class="aside-meta">
            <div class="aside-meta-row">
              <span class="aside-meta-label">Compte créé</span>
              <span class="aside-meta-value">{{ accountCreated || '—' }}</span>
            </div>
            <div class="aside-meta-row">
              <span class="aside-meta-label">Langue</span>
              <span class="aside-meta-value">Français</span>
            </div>
          </div>
        </aside>

        <!-- Contenu -->
        <div class="settings-main">
          <!-- PROFIL -->
          <section v-if="tab === 'profile'" class="panel-enter flex flex-col gap-4">
            <BaseAlert
              v-if="profileFeedback"
              :variant="profileFeedback.type"
              :title="profileFeedback.title"
            >
              {{ profileFeedback.message }}
            </BaseAlert>

            <div class="card dash-panel">
              <header class="dash-panel-head">
                <div class="flex items-start gap-3">
                  <span class="panel-icon" style="background: var(--brand-soft); color: var(--brand)" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                  </span>
                  <div>
                    <h2 class="dash-panel-title">Informations personnelles</h2>
                    <p class="dash-panel-sub">Ces informations sont utilisées dans l'application et le journal d'audit.</p>
                  </div>
                </div>
              </header>

              <div class="dash-panel-body">
                <div class="field-grid">
                  <BaseInput
                    v-model="profileForm.name"
                    label="Nom complet"
                    placeholder="Ex. Awa Traoré"
                    autocomplete="name"
                  >
                    <template #prefix>
                      <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 20h10M12 3a4 4 0 100 8 4 4 0 000-8zM5 20a7 7 0 0114 0" />
                      </svg>
                    </template>
                  </BaseInput>

                  <BaseInput
                    :model-value="accountLogin"
                    label="Identifiant de connexion"
                    disabled
                    hint="Le login ne peut pas être modifié."
                  >
                    <template #prefix>
                      <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                      </svg>
                    </template>
                  </BaseInput>

                  <BaseInput
                    v-model="profileForm.email"
                    type="email"
                    label="Adresse e-mail"
                    placeholder="nom@exemple.com"
                    hint="Optionnelle. Utilisée pour l'identification du compte."
                    autocomplete="email"
                  >
                    <template #prefix>
                      <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                      </svg>
                    </template>
                  </BaseInput>

                  <div class="field">
                    <span class="field-label">Rôle</span>
                    <div class="readonly-pill-wrap">
                      <BaseBadge :variant="accountRole === 'admin' ? 'brand' : 'neutral'" dot>
                        {{ accountRole === 'admin' ? 'Administrateur' : 'Utilisateur' }}
                      </BaseBadge>
                      <span class="field-help" style="margin: 0">Défini par l'administrateur.</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="panel-foot">
                <p class="unsaved-hint" :class="{ visible: profileDirty }">
                  <span class="unsaved-dot" aria-hidden="true"></span>
                  Modifications non enregistrées
                </p>
                <BaseButton
                  variant="primary"
                  :loading="profileForm.loading"
                  :disabled="!profileDirty"
                  @click="updateProfile"
                >
                  {{ profileForm.loading ? 'Enregistrement…' : 'Enregistrer' }}
                </BaseButton>
              </div>
            </div>

            <div class="card dash-panel">
              <header class="dash-panel-head">
                <div class="flex items-start gap-3">
                  <span class="panel-icon" style="background: var(--surface-3); color: var(--ink-2)" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                  </span>
                  <div>
                    <h2 class="dash-panel-title">Sécurité du compte</h2>
                    <p class="dash-panel-sub">Informations réelles liées à votre compte.</p>
                  </div>
                </div>
              </header>
              <div class="dash-panel-body">
                <div class="info-list">
                  <div class="info-row"><span class="info-label">Identifiant</span><span class="info-value mono">{{ accountLogin }}</span></div>
                  <div class="info-row"><span class="info-label">Rôle</span><span class="info-value">{{ accountRole === 'admin' ? 'Administrateur' : 'Utilisateur' }}</span></div>
                  <div class="info-row"><span class="info-label">E-mail</span><span class="info-value">{{ profileForm.email || 'Non renseigné' }}</span></div>
                  <div class="info-row"><span class="info-label">Compte créé le</span><span class="info-value">{{ accountCreated || '—' }}</span></div>
                </div>
                <div class="security-note">
                  <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                  <p>
                    Pour protéger votre compte, utilisez un mot de passe unique et ne le partagez pas.
                    Vous pouvez le modifier dans l'onglet
                    <button type="button" class="link-btn" @click="tab = 'security'">Sécurité</button>.
                  </p>
                </div>
              </div>
            </div>
          </section>

          <!-- SÉCURITÉ -->
          <section v-if="tab === 'security'" class="panel-enter flex flex-col gap-4">
            <BaseAlert
              v-if="passwordFeedback"
              :variant="passwordFeedback.type"
              :title="passwordFeedback.title"
            >
              {{ passwordFeedback.message }}
            </BaseAlert>

            <div class="card dash-panel">
              <header class="dash-panel-head">
                <div class="flex items-start gap-3">
                  <span class="panel-icon" style="background: var(--warning-soft); color: var(--warning)" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                  </span>
                  <div>
                    <h2 class="dash-panel-title">Changer le mot de passe</h2>
                    <p class="dash-panel-sub">Choisissez un mot de passe robuste, propre à ce compte.</p>
                  </div>
                </div>
              </header>

              <div class="dash-panel-body flex flex-col gap-5">
                <div class="field">
                  <div class="field-label-row">
                    <span class="field-label">Mot de passe actuel</span>
                    <button type="button" class="link-btn" @click="showPw.current = !showPw.current">
                      {{ showPw.current ? 'Masquer' : 'Afficher' }}
                    </button>
                  </div>
                  <BaseInput
                    v-model="passwordForm.current_password"
                    :type="showPw.current ? 'text' : 'password'"
                    placeholder="Votre mot de passe actuel"
                    aria-label="Mot de passe actuel"
                    autocomplete="current-password"
                    :error="passwordErrors.current_password"
                  >
                    <template #prefix>
                      <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                      </svg>
                    </template>
                  </BaseInput>
                </div>

                <div class="field-grid">
                  <div class="field">
                    <div class="field-label-row">
                      <span class="field-label">Nouveau mot de passe</span>
                      <button type="button" class="link-btn" @click="showPw.next = !showPw.next">
                        {{ showPw.next ? 'Masquer' : 'Afficher' }}
                      </button>
                    </div>
                    <BaseInput
                      v-model="passwordForm.new_password"
                      :type="showPw.next ? 'text' : 'password'"
                      placeholder="Au moins 8 caractères"
                      aria-label="Nouveau mot de passe"
                      autocomplete="new-password"
                      :error="passwordErrors.new_password"
                    >
                      <template #prefix>
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                      </template>
                    </BaseInput>
                  </div>

                  <div class="field">
                    <div class="field-label-row">
                      <span class="field-label">Confirmer le nouveau mot de passe</span>
                      <button type="button" class="link-btn" @click="showPw.confirm = !showPw.confirm">
                        {{ showPw.confirm ? 'Masquer' : 'Afficher' }}
                      </button>
                    </div>
                    <BaseInput
                      v-model="passwordForm.confirm_password"
                      :type="showPw.confirm ? 'text' : 'password'"
                      placeholder="Répétez le mot de passe"
                      aria-label="Confirmer le nouveau mot de passe"
                      autocomplete="new-password"
                      :error="passwordErrors.confirm_password || mismatchError"
                      :hint="passwordsMatch ? 'Les mots de passe correspondent.' : ''"
                    >
                      <template #prefix>
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                      </template>
                    </BaseInput>
                  </div>
                </div>

                <!-- Robustesse -->
                <div class="strength-block">
                  <div class="strength-head">
                    <span class="field-label" style="margin: 0">Robustesse du mot de passe</span>
                    <span class="strength-label" :style="{ color: strengthMeta.color }">{{ strengthMeta.label }}</span>
                  </div>
                  <div class="strength-track" aria-hidden="true">
                    <div class="strength-bar" :style="{ width: strengthMeta.width, background: strengthMeta.color }"></div>
                  </div>
                  <div class="criteria-grid">
                    <div v-for="c in strengthCriteria" :key="c.label" class="criteria-item" :class="{ ok: c.ok }">
                      <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path v-if="c.ok" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                      <span>{{ c.label }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="panel-foot">
                <p class="field-help" style="margin: 0">Après modification, les sessions « se souvenir de moi » sont invalidées.</p>
                <BaseButton
                  variant="primary"
                  :loading="passwordForm.loading"
                  @click="updatePassword"
                >
                  {{ passwordForm.loading ? 'Mise à jour…' : 'Mettre à jour le mot de passe' }}
                </BaseButton>
              </div>
            </div>
          </section>

          <!-- APPARENCE -->
          <section v-if="tab === 'appearance'" class="panel-enter flex flex-col gap-4">
            <div class="card dash-panel">
              <header class="dash-panel-head">
                <div class="flex items-start gap-3">
                  <span class="panel-icon" style="background: var(--info-soft); color: var(--info)" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                    </svg>
                  </span>
                  <div>
                    <h2 class="dash-panel-title">Apparence</h2>
                    <p class="dash-panel-sub">Personnalisez l'affichage. Les préférences sont enregistrées sur cet appareil.</p>
                  </div>
                </div>
              </header>

              <div class="dash-panel-body flex flex-col gap-6">
                <div>
                  <p class="field-label" style="margin-bottom: 10px">Thème</p>
                  <div class="theme-grid">
                    <label
                      v-for="opt in themeOptions"
                      :key="opt.value"
                      class="theme-option"
                      :class="{ active: theme === opt.value }"
                    >
                      <input type="radio" name="theme" :value="opt.value" v-model="theme" class="sr-only" @change="applyTheme" />
                      <div class="theme-option-icon" :style="{ background: opt.bg, color: opt.color }">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                          <path stroke-linecap="round" stroke-linejoin="round" :d="opt.icon" />
                        </svg>
                      </div>
                      <div class="theme-option-copy">
                        <span class="theme-option-name">{{ opt.label }}</span>
                        <span class="theme-option-desc">{{ opt.desc }}</span>
                      </div>
                      <span v-show="theme === opt.value" class="theme-check" aria-hidden="true">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                    </label>
                  </div>
                </div>

                <div class="divider"></div>

                <div class="pref-row">
                  <div>
                    <p class="pref-title">Langue</p>
                    <p class="pref-desc">Langue de l'interface (actuellement seule le français est disponible).</p>
                  </div>
                  <div class="lang-pill">
                    <span class="lang-dot" aria-hidden="true"></span>
                    Français
                  </div>
                </div>

                <div class="divider"></div>

                <div class="pref-row">
                  <div>
                    <p class="pref-title">Réduire les animations</p>
                    <p class="pref-desc">Limite les transitions et animations non essentielles sur cet appareil.</p>
                  </div>
                  <button
                    type="button"
                    class="toggle"
                    :class="{ on: reduceMotion }"
                    :aria-pressed="reduceMotion ? 'true' : 'false'"
                    aria-label="Réduire les animations"
                    @click="toggleReduceMotion"
                  >
                    <span class="toggle-knob"></span>
                  </button>
                </div>
              </div>
            </div>
          </section>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script>
import axios from 'axios';
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import BaseInput from '../components/ui/BaseInput.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import BaseBadge from '../components/ui/BaseBadge.vue';
import BaseAlert from '../components/ui/BaseAlert.vue';
import { showToast } from '../stores/toast';

export default {
  name: 'SettingsPage',
  components: { AppLayout, BaseInput, BaseButton, BaseBadge, BaseAlert },
  props: {
    account: { type: Object, default: null },
  },
  data() {
    const savedTheme = localStorage.getItem('theme') || 'system';
    const account = this.account || {};
    const auth = this.$page?.props?.auth || {};
    return {
      tab: 'profile',
      theme: savedTheme,
      reduceMotion: localStorage.getItem('reduce_motion') === '1',
      showPw: { current: false, next: false, confirm: false },
      profileForm: {
        name: account.name || auth.user || '',
        email: account.email || auth.email || '',
        loading: false,
      },
      originalProfile: {
        name: account.name || auth.user || '',
        email: account.email || auth.email || '',
      },
      profileFeedback: null,
      passwordForm: {
        current_password: '',
        new_password: '',
        confirm_password: '',
        loading: false,
      },
      passwordErrors: {},
      passwordFeedback: null,
      themeOptions: [
        { value: 'system', label: 'Système', desc: "Suit le réglage de l'appareil", bg: 'var(--surface-3)', color: 'var(--ink-2)', icon: 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z' },
        { value: 'light', label: 'Clair', desc: 'Lumineux, idéal en journée', bg: 'var(--warning-soft)', color: 'var(--warning)', icon: 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z' },
        { value: 'dark', label: 'Sombre', desc: 'Reposant pour les yeux', bg: 'var(--brand-soft)', color: 'var(--brand)', icon: 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z' },
      ],
    };
  },
  computed: {
    accountLogin() { return this.account?.login || this.$page?.props?.auth?.user || '—'; },
    accountName() { return this.account?.name || this.$page?.props?.auth?.user || ''; },
    accountRole() { return this.account?.role || this.$page?.props?.auth?.role || 'user'; },
    accountCreated() { return this.account?.created_at || ''; },
    initials() {
      const name = (this.profileForm.name || this.accountName || 'U').trim();
      const parts = name.split(/\s+/).filter(Boolean);
      const first = parts[0]?.[0] || 'U';
      const second = parts.length > 1 ? parts[parts.length - 1][0] : (parts[0]?.[1] || '');
      return (first + second).toUpperCase();
    },
    profileDirty() {
      return this.profileForm.name !== this.originalProfile.name || (this.profileForm.email || '') !== (this.originalProfile.email || '');
    },
    passwordsMatch() {
      return this.passwordForm.new_password.length > 0 && this.passwordForm.new_password === this.passwordForm.confirm_password;
    },
    mismatchError() {
      const c = this.passwordForm.confirm_password;
      if (!c || !this.passwordForm.new_password) return '';
      return c === this.passwordForm.new_password ? '' : 'La confirmation ne correspond pas au nouveau mot de passe.';
    },
    strengthScore() {
      const p = this.passwordForm.new_password || '';
      if (!p) return 0;
      let score = 0;
      if (p.length >= 8) score++;
      if (/[A-Z]/.test(p) && /[a-z]/.test(p)) score++;
      if (/\d/.test(p)) score++;
      if (/[^A-Za-z0-9]/.test(p) || p.length >= 12) score++;
      return score;
    },
    strengthMeta() {
      const score = this.strengthScore;
      if (!this.passwordForm.new_password) return { label: 'Non défini', color: 'var(--line-strong)', width: '0%' };
      if (score <= 1) return { label: 'Faible', color: 'var(--danger)', width: '25%' };
      if (score === 2) return { label: 'Moyen', color: 'var(--warning)', width: '55%' };
      if (score === 3) return { label: 'Bon', color: 'var(--info)', width: '78%' };
      return { label: 'Fort', color: 'var(--success)', width: '100%' };
    },
    strengthCriteria() {
      const p = this.passwordForm.new_password || '';
      return [
        { label: 'Au moins 8 caractères', ok: p.length >= 8 },
        { label: 'Une majuscule et une minuscule', ok: /[A-Z]/.test(p) && /[a-z]/.test(p) },
        { label: 'Au moins un chiffre', ok: /\d/.test(p) },
        { label: 'Un caractère spécial ou 12+ caractères', ok: /[^A-Za-z0-9]/.test(p) || p.length >= 12 },
      ];
    },
  },
  mounted() {
    this.applyTheme();
    this.applyReduceMotion();
  },
  methods: {
    applyTheme() {
      localStorage.setItem('theme', this.theme);
      const root = document.documentElement;
      if (this.theme === 'dark') root.classList.add('dark');
      else if (this.theme === 'light') root.classList.remove('dark');
      else root.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);
    },
    applyReduceMotion() {
      document.documentElement.classList.toggle('reduce-motion', this.reduceMotion);
    },
    toggleReduceMotion() {
      this.reduceMotion = !this.reduceMotion;
      localStorage.setItem('reduce_motion', this.reduceMotion ? '1' : '0');
      this.applyReduceMotion();
      showToast({ type: 'success', message: this.reduceMotion ? 'Animations réduites activées.' : 'Animations réduites désactivées.' });
    },
    async updateProfile() {
      this.profileForm.loading = true;
      this.profileFeedback = null;
      try {
        const res = await axios.post('/parametres/profile', { name: this.profileForm.name, email: this.profileForm.email || null });
        this.originalProfile.name = this.profileForm.name;
        this.originalProfile.email = this.profileForm.email || '';
        if (res.data.user) {
          this.profileForm.name = res.data.user.name || this.profileForm.name;
          this.profileForm.email = res.data.user.email || '';
          this.originalProfile.name = this.profileForm.name;
          this.originalProfile.email = this.profileForm.email;
        }
        this.profileFeedback = {
          type: 'success',
          title: 'Profil mis à jour',
          message: res.data.message || 'Vos informations personnelles ont été enregistrées.',
        };
        showToast({ type: 'success', message: res.data.message || 'Profil mis à jour.' });
      } catch (err) {
        const errors = err.response?.data?.errors;
        const message = errors ? Object.values(errors).flat().join(' ') : (err.response?.data?.message || 'Erreur lors de la mise à jour.');
        this.profileFeedback = { type: 'danger', title: 'Mise à jour impossible', message };
        showToast({ type: 'error', message });
      } finally {
        this.profileForm.loading = false;
      }
    },
    validatePassword() {
      const e = {};
      if (!this.passwordForm.current_password) e.current_password = 'Le mot de passe actuel est requis.';
      if (!this.passwordForm.new_password) e.new_password = 'Le nouveau mot de passe est requis.';
      else if (this.passwordForm.new_password.length < 8) e.new_password = 'Le mot de passe doit contenir au moins 8 caractères.';
      if (!this.passwordForm.confirm_password) e.confirm_password = 'Veuillez confirmer le nouveau mot de passe.';
      else if (this.passwordForm.confirm_password !== this.passwordForm.new_password) e.confirm_password = 'La confirmation ne correspond pas au nouveau mot de passe.';
      this.passwordErrors = e;
      return Object.keys(e).length === 0;
    },
    async updatePassword() {
      this.passwordFeedback = null;
      if (!this.validatePassword()) {
        this.passwordFeedback = {
          type: 'warning',
          title: 'Formulaire incomplet',
          message: 'Vérifiez les champs du mot de passe avant de continuer.',
        };
        return;
      }
      this.passwordForm.loading = true;
      try {
        const res = await axios.post('/parametres/password', {
          current_password: this.passwordForm.current_password,
          new_password: this.passwordForm.new_password,
          confirm_password: this.passwordForm.confirm_password,
        });
        this.passwordFeedback = {
          type: 'success',
          title: 'Mot de passe mis à jour',
          message: res.data.message || 'Votre mot de passe a été modifié avec succès.',
        };
        showToast({ type: 'success', message: res.data.message || 'Mot de passe mis à jour.' });
        this.passwordForm.current_password = '';
        this.passwordForm.new_password = '';
        this.passwordForm.confirm_password = '';
        this.passwordErrors = {};
      } catch (err) {
        const errors = err.response?.data?.errors || {};
        const mapped = {};
        Object.keys(errors).forEach(k => { mapped[k] = Array.isArray(errors[k]) ? errors[k][0] : errors[k]; });
        this.passwordErrors = mapped;
        const message = Object.values(mapped).flat().join(' ') || err.response?.data?.message || 'Erreur lors du changement de mot de passe.';
        this.passwordFeedback = { type: 'danger', title: 'Changement impossible', message };
        showToast({ type: 'error', message });
      } finally {
        this.passwordForm.loading = false;
      }
    },
  },
};
</script>

<style scoped>
.settings-layout {
  display: grid;
  grid-template-columns: 280px minmax(0, 1fr);
  gap: 16px;
  align-items: start;
}
.settings-aside { padding: 18px; position: sticky; top: 88px; }

.profile-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--line);
  margin-bottom: 14px;
  min-width: 0;
}
.avatar {
  width: 46px;
  height: 46px;
  border-radius: 13px;
  background: linear-gradient(135deg, var(--brand), var(--brand-2));
  color: var(--surface);
  display: grid;
  place-items: center;
  font-size: 16px;
  font-weight: 700;
  letter-spacing: .02em;
  flex-shrink: 0;
}
.profile-card-copy { min-width: 0; }
.profile-name {
  margin: 0;
  font-size: 14px;
  font-weight: 700;
  color: var(--ink);
  line-height: 1.3;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.profile-login {
  margin: 3px 0 0;
  font-size: 11.5px;
  color: var(--ink-3);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.aside-nav { display: flex; flex-direction: column; gap: 2px; }
.aside-nav-item {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 8px 10px;
  border-radius: var(--radius-control);
  font-size: 13px;
  font-weight: 500;
  color: var(--ink-2);
  text-align: left;
  cursor: pointer;
  transition: background-color var(--transition-fast), color var(--transition-fast);
}
.aside-nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
.aside-nav-item:hover { background: var(--surface-3); color: var(--ink); }
.aside-nav-item.active { background: var(--brand-soft); color: var(--brand); font-weight: 600; }

.aside-meta {
  margin-top: 16px;
  padding-top: 14px;
  border-top: 1px solid var(--line);
  display: flex;
  flex-direction: column;
  gap: 9px;
}
.aside-meta-row { display: flex; justify-content: space-between; gap: 12px; font-size: 11.5px; }
.aside-meta-label { color: var(--ink-3); }
.aside-meta-value { color: var(--ink-2); font-weight: 600; text-align: right; }

.settings-main { min-width: 0; }
.settings-main :deep(input:disabled) {
  background: var(--surface-2);
  color: var(--ink-3);
  cursor: not-allowed;
}

.panel-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.panel-icon svg { width: 18px; height: 18px; }

.panel-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 12px 1.1rem;
  border-top: 1px solid var(--line);
  background: var(--surface-2);
  flex-wrap: wrap;
}

.field-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 18px; }
.field { min-width: 0; }
.field-label-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 10px;
}
.field-label-row .field-label { margin-bottom: .375rem; }
.readonly-pill-wrap { min-height: 40px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.mono { font-family: var(--font-mono); font-size: 12px; }

.unsaved-hint {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  margin: 0;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--warning);
  opacity: 0;
  transform: translateY(2px);
  transition: opacity 180ms var(--ease-out), transform 180ms var(--ease-out);
}
.unsaved-hint.visible { opacity: 1; transform: none; }
.unsaved-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: var(--warning);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--warning) 18%, transparent);
}

.strength-block {
  padding: 14px 16px;
  background: var(--surface-2);
  border: 1px solid var(--line);
  border-radius: var(--radius-control);
}
.strength-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 9px;
}
.strength-label { font-size: 11.5px; font-weight: 700; }
.strength-track { height: 5px; background: var(--surface-3); border-radius: 999px; overflow: hidden; }
.strength-bar { height: 100%; border-radius: 999px; transition: width 220ms var(--ease-out), background-color 220ms var(--ease-out); }
.criteria-grid { margin-top: 12px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 16px; }
.criteria-item { display: flex; align-items: center; gap: 7px; font-size: 11.5px; color: var(--ink-3); }
.criteria-item.ok { color: var(--success); }

.info-list { display: flex; flex-direction: column; }
.info-row {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 10px 0;
  border-bottom: 1px solid var(--line);
  font-size: 13px;
}
.info-row:last-child { border-bottom: 0; padding-bottom: 0; }
.info-label { color: var(--ink-3); }
.info-value { color: var(--ink); font-weight: 600; text-align: right; }

.security-note {
  margin-top: 16px;
  display: flex;
  gap: 9px;
  padding: 12px 14px;
  background: var(--brand-soft);
  border: 1px solid var(--brand-line);
  border-radius: var(--radius-control);
  color: var(--ink-2);
  font-size: 12.5px;
  line-height: 1.55;
}
.security-note p { margin: 0; }
.security-note svg { color: var(--brand); }

.link-btn {
  border: 0;
  background: none;
  padding: 0;
  color: var(--brand-2);
  font: inherit;
  font-size: 11.5px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: underline;
  text-underline-offset: 2px;
  white-space: nowrap;
}
.link-btn:hover { color: var(--brand); }

.theme-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
.theme-option {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: var(--radius-panel);
  background: var(--surface);
  cursor: pointer;
  min-height: 124px;
  transition: border-color var(--transition-base), box-shadow var(--transition-base), background-color var(--transition-base);
}
.theme-option:hover { border-color: var(--line-strong); background: var(--surface-2); }
.theme-option.active {
  border-color: var(--brand-2);
  background: var(--surface);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand-2) 14%, transparent);
}
.theme-option-icon { width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; }
.theme-option-name { display: block; font-size: 13px; font-weight: 600; color: var(--ink); }
.theme-option-desc { display: block; margin-top: 3px; font-size: 11.5px; color: var(--ink-3); line-height: 1.4; }
.theme-check {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 20px;
  height: 20px;
  border-radius: 999px;
  background: var(--brand);
  color: var(--surface);
  display: grid;
  place-items: center;
}

.divider { height: 1px; background: var(--line); }
.pref-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; }
.pref-title { margin: 0; font-size: 13px; font-weight: 600; color: var(--ink); }
.pref-desc { margin: 4px 0 0; font-size: 12.5px; color: var(--ink-3); line-height: 1.5; max-width: 520px; }
.lang-pill {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 7px 11px;
  border-radius: 999px;
  background: var(--surface-2);
  border: 1px solid var(--line);
  color: var(--ink-2);
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}
.lang-dot { width: 7px; height: 7px; border-radius: 999px; background: var(--brand-2); }

.toggle {
  width: 42px;
  height: 24px;
  border-radius: 999px;
  background: var(--line-strong);
  padding: 2px;
  cursor: pointer;
  position: relative;
  flex-shrink: 0;
  transition: background-color var(--transition-base);
}
.toggle.on { background: var(--brand); }
.toggle-knob {
  display: block;
  width: 20px;
  height: 20px;
  border-radius: 999px;
  background: var(--surface);
  box-shadow: 0 1px 2px rgba(0, 0, 0, .18);
  transition: transform var(--transition-base);
}
.toggle.on .toggle-knob { transform: translateX(18px); }

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 1px, 1px, 0);
  white-space: nowrap;
  border: 0;
}

@media (max-width: 980px) {
  .settings-layout { grid-template-columns: 1fr; }
  .settings-aside { position: static; }
}
@media (max-width: 720px) {
  .field-grid, .criteria-grid, .theme-grid { grid-template-columns: 1fr; }
  .panel-foot { flex-direction: column; align-items: stretch; }
  .pref-row { flex-direction: column; align-items: flex-start; }
}
</style>
