<template>
  <Head><title>Paramètres — Gestion Parc Informatique Callme Mali</title></Head>
  <AppLayout>
    <div class="settings-page">
      <div class="lp-head">
        <div>
          <p class="lp-overline">Compte</p>
          <div class="lp-title-row">
            <h1 class="lp-title">Paramètres</h1>
          </div>
          <p class="lp-desc">Gérez vos informations personnelles, la sécurité de votre compte et vos préférences d'affichage.</p>
        </div>
      </div>

      <div class="settings-layout">
        <!-- Profil summary -->
        <aside class="settings-aside card-premium">
          <div class="profile-card">
            <div class="avatar" :aria-label="`Avatar de ${profileForm.name || accountName}`">
              <span>{{ initials }}</span>
            </div>
            <div class="profile-card-copy">
              <p class="profile-name">{{ profileForm.name || accountName || 'Utilisateur' }}</p>
              <p class="profile-login">@{{ accountLogin }}</p>
            </div>
            <span class="role-pill" :class="accountRole === 'admin' ? 'role-admin' : 'role-user'">
              {{ accountRole === 'admin' ? 'Administrateur' : 'Utilisateur' }}
            </span>
          </div>

          <div class="aside-nav" role="tablist" aria-label="Sections des paramètres">
            <button role="tab" :aria-selected="tab === 'profile'" @click="tab='profile'" class="aside-nav-item" :class="{ active: tab==='profile' }">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
              <span>Profil</span>
            </button>
            <button role="tab" :aria-selected="tab === 'security'" @click="tab='security'" class="aside-nav-item" :class="{ active: tab==='security' }">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
              <span>Sécurité</span>
            </button>
            <button role="tab" :aria-selected="tab === 'appearance'" @click="tab='appearance'" class="aside-nav-item" :class="{ active: tab==='appearance' }">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
              <span>Apparence</span>
            </button>
          </div>

          <div class="aside-meta">
            <div class="aside-meta-row"><span class="aside-meta-label">Compte créé</span><span class="aside-meta-value">{{ accountCreated || '—' }}</span></div>
            <div class="aside-meta-row"><span class="aside-meta-label">Langue</span><span class="aside-meta-value">Français</span></div>
          </div>
        </aside>

        <!-- Content -->
        <div class="settings-main">
          <!-- PROFIL -->
          <section v-if="tab === 'profile'" class="panel-enter space-y-5">
            <div class="settings-card">
              <div class="settings-card-head">
                <div class="settings-card-icon" style="background:#eff6ff;color:#2563eb">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div>
                  <h2 class="settings-card-title">Informations personnelles</h2>
                  <p class="settings-card-desc">Ces informations sont utilisées dans l'application et le journal d'audit.</p>
                </div>
              </div>

              <div class="settings-card-body">
                <div class="field-grid">
                  <div class="field">
                    <label class="field-label">Nom complet</label>
                    <input type="text" v-model="profileForm.name" autocomplete="name" placeholder="Ex. Awa Traoré" class="input-modern" />
                  </div>
                  <div class="field">
                    <label class="field-label">Identifiant de connexion</label>
                    <input type="text" :value="accountLogin" disabled class="input-modern input-disabled" />
                    <p class="field-hint">Le login ne peut pas être modifié.</p>
                  </div>
                  <div class="field">
                    <label class="field-label">Adresse e-mail</label>
                    <input type="email" v-model="profileForm.email" autocomplete="email" placeholder="nom@exemple.com" class="input-modern" />
                    <p class="field-hint">Optionnelle. Utilisée pour l'identification du compte.</p>
                  </div>
                  <div class="field">
                    <label class="field-label">Rôle</label>
                    <div class="readonly-pill-wrap">
                      <span class="role-pill" :class="accountRole === 'admin' ? 'role-admin' : 'role-user'">
                        {{ accountRole === 'admin' ? 'Administrateur' : 'Utilisateur' }}
                      </span>
                      <span class="field-hint" style="margin:0">Défini par l'administrateur.</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="settings-card-foot">
                <p class="unsaved-hint" :class="{ visible: profileDirty }">
                  <span class="unsaved-dot"></span>
                  Modifications non enregistrées
                </p>
                <button @click="updateProfile" :disabled="profileForm.loading || !profileDirty" class="btn btn-primary">
                  <svg v-if="profileForm.loading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                  {{ profileForm.loading ? 'Enregistrement...' : 'Enregistrer' }}
                </button>
              </div>
            </div>

            <div class="settings-card">
              <div class="settings-card-head">
                <div class="settings-card-icon" style="background:#f8fafc;color:#475569">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                  <h2 class="settings-card-title">Sécurité du compte</h2>
                  <p class="settings-card-desc">Informations réelles liées à votre compte.</p>
                </div>
              </div>
              <div class="settings-card-body">
                <div class="info-list">
                  <div class="info-row"><span class="info-label">Identifiant</span><span class="info-value mono">{{ accountLogin }}</span></div>
                  <div class="info-row"><span class="info-label">Rôle</span><span class="info-value">{{ accountRole === 'admin' ? 'Administrateur' : 'Utilisateur' }}</span></div>
                  <div class="info-row"><span class="info-label">E-mail</span><span class="info-value">{{ profileForm.email || 'Non renseigné' }}</span></div>
                  <div class="info-row"><span class="info-label">Compte créé le</span><span class="info-value">{{ accountCreated || '—' }}</span></div>
                </div>
                <div class="security-note">
                  <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                  <p>Pour protéger votre compte, utilisez un mot de passe unique et ne le partagez pas. Vous pouvez le modifier dans l'onglet <button type="button" class="link-btn" @click="tab='security'">Sécurité</button>.</p>
                </div>
              </div>
            </div>
          </section>

          <!-- SÉCURITÉ -->
          <section v-if="tab === 'security'" class="panel-enter space-y-5">
            <div class="settings-card">
              <div class="settings-card-head">
                <div class="settings-card-icon" style="background:#fffbeb;color:#d97706">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <div>
                  <h2 class="settings-card-title">Changer le mot de passe</h2>
                  <p class="settings-card-desc">Choisissez un mot de passe robuste, propre à ce compte.</p>
                </div>
              </div>

              <div class="settings-card-body space-y-5">
                <div class="field">
                  <label for="current_password" class="field-label">Mot de passe actuel</label>
                  <div class="input-password-wrap">
                    <input id="current_password" :type="showPw.current ? 'text' : 'password'" v-model="passwordForm.current_password" autocomplete="current-password" class="input-modern pr-11" placeholder="Votre mot de passe actuel" />
                    <button type="button" @click="showPw.current = !showPw.current" class="pw-toggle" :aria-label="showPw.current ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
                      <svg v-if="!showPw.current" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                      <svg v-else class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                  </div>
                  <p v-if="passwordErrors.current_password" class="field-error">{{ passwordErrors.current_password }}</p>
                </div>

                <div class="field-grid">
                  <div class="field">
                    <label for="new_password" class="field-label">Nouveau mot de passe</label>
                    <div class="input-password-wrap">
                      <input id="new_password" :type="showPw.next ? 'text' : 'password'" v-model="passwordForm.new_password" autocomplete="new-password" class="input-modern pr-11" placeholder="Au moins 8 caractères" />
                      <button type="button" @click="showPw.next = !showPw.next" class="pw-toggle" :aria-label="showPw.next ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
                        <svg v-if="!showPw.next" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg v-else class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                      </button>
                    </div>
                    <p v-if="passwordErrors.new_password" class="field-error">{{ passwordErrors.new_password }}</p>
                  </div>

                  <div class="field">
                    <label for="confirm_password" class="field-label">Confirmer le nouveau mot de passe</label>
                    <div class="input-password-wrap">
                      <input id="confirm_password" :type="showPw.confirm ? 'text' : 'password'" v-model="passwordForm.confirm_password" autocomplete="new-password" class="input-modern pr-11" placeholder="Répétez le mot de passe" />
                      <button type="button" @click="showPw.confirm = !showPw.confirm" class="pw-toggle" :aria-label="showPw.confirm ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
                        <svg v-if="!showPw.confirm" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg v-else class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                      </button>
                    </div>
                    <p v-if="passwordErrors.confirm_password" class="field-error">{{ passwordErrors.confirm_password }}</p>
                    <p v-else-if="passwordForm.confirm_password && !passwordsMatch" class="field-error">La confirmation ne correspond pas au nouveau mot de passe.</p>
                    <p v-else-if="passwordForm.confirm_password && passwordsMatch" class="field-ok">Les mots de passe correspondent.</p>
                  </div>
                </div>

                <!-- Strength -->
                <div class="strength-block">
                  <div class="strength-head">
                    <span class="field-label" style="margin:0">Robustesse du mot de passe</span>
                    <span class="strength-label" :style="{ color: strengthMeta.color }">{{ strengthMeta.label }}</span>
                  </div>
                  <div class="strength-track" aria-hidden="true">
                    <div class="strength-bar" :style="{ width: strengthMeta.width, background: strengthMeta.color }"></div>
                  </div>
                  <div class="criteria-grid">
                    <div v-for="c in strengthCriteria" :key="c.label" class="criteria-item" :class="{ ok: c.ok }">
                      <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path v-if="c.ok" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                      </svg>
                      <span>{{ c.label }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="settings-card-foot">
                <p class="field-hint" style="margin:0">Après modification, les sessions « se souvenir de moi » sont invalidées.</p>
                <button @click="updatePassword" :disabled="passwordForm.loading" class="btn btn-primary">
                  <svg v-if="passwordForm.loading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                  {{ passwordForm.loading ? 'Mise à jour...' : 'Mettre à jour le mot de passe' }}
                </button>
              </div>
            </div>
          </section>

          <!-- APPARENCE -->
          <section v-if="tab === 'appearance'" class="panel-enter space-y-5">
            <div class="settings-card">
              <div class="settings-card-head">
                <div class="settings-card-icon" style="background:#f5f3ff;color:#7c3aed">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                </div>
                <div>
                  <h2 class="settings-card-title">Apparence</h2>
                  <p class="settings-card-desc">Personnalisez l'affichage. Les préférences sont enregistrées sur cet appareil.</p>
                </div>
              </div>
              <div class="settings-card-body space-y-6">
                <div>
                  <p class="field-label" style="margin-bottom:10px">Thème</p>
                  <div class="theme-grid">
                    <label v-for="opt in themeOptions" :key="opt.value" class="theme-option" :class="{ active: theme === opt.value }">
                      <input type="radio" name="theme" :value="opt.value" v-model="theme" @change="applyTheme" class="sr-only" />
                      <div class="theme-option-icon" :style="{ background: opt.bg, color: opt.color }">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="opt.icon"/></svg>
                      </div>
                      <div class="theme-option-copy">
                        <span class="theme-option-name">{{ opt.label }}</span>
                        <span class="theme-option-desc">{{ opt.desc }}</span>
                      </div>
                      <span class="theme-check" v-show="theme === opt.value">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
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
                    <span class="lang-dot"></span>
                    Français
                  </div>
                </div>

                <div class="divider"></div>

                <div class="pref-row">
                  <div>
                    <p class="pref-title">Réduire les animations</p>
                    <p class="pref-desc">Limite les transitions et animations non essentielles sur cet appareil.</p>
                  </div>
                  <button type="button" class="toggle" :class="{ on: reduceMotion }" @click="toggleReduceMotion" :aria-pressed="String(reduceMotion)" aria-label="Réduire les animations">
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
import { showToast } from '../stores/toast';

export default {
  name: 'SettingsPage',
  components: { AppLayout },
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
      passwordForm: {
        current_password: '',
        new_password: '',
        confirm_password: '',
        loading: false,
      },
      passwordErrors: {},
      themeOptions: [
        { value: 'system', label: 'Système', desc: "Suit le réglage de l'appareil", bg: '#f1f5f9', color: '#475569', icon: 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z' },
        { value: 'light', label: 'Clair', desc: 'Lumineux, idéal en journée', bg: '#fffbeb', color: '#d97706', icon: 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z' },
        { value: 'dark', label: 'Sombre', desc: 'Reposant pour les yeux', bg: '#eef2ff', color: '#6366f1', icon: 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z' },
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
      if (!this.passwordForm.new_password) return { label: 'Non défini', color: '#cbd5e1', width: '0%' };
      if (score <= 1) return { label: 'Faible', color: '#ef4444', width: '25%' };
      if (score === 2) return { label: 'Moyen', color: '#f59e0b', width: '55%' };
      if (score === 3) return { label: 'Bon', color: '#3b82f6', width: '78%' };
      return { label: 'Fort', color: '#10b981', width: '100%' };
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
        showToast({ type: 'success', message: res.data.message || 'Profil mis à jour.' });
      } catch (err) {
        const errors = err.response?.data?.errors;
        showToast({ type: 'error', message: errors ? Object.values(errors).flat().join(' ') : (err.response?.data?.message || 'Erreur lors de la mise à jour.') });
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
      if (!this.validatePassword()) return;
      this.passwordForm.loading = true;
      try {
        const res = await axios.post('/parametres/password', {
          current_password: this.passwordForm.current_password,
          new_password: this.passwordForm.new_password,
          confirm_password: this.passwordForm.confirm_password,
        });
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
        showToast({ type: 'error', message: Object.values(mapped).flat().join(' ') || err.response?.data?.message || 'Erreur lors du changement de mot de passe.' });
      } finally {
        this.passwordForm.loading = false;
      }
    },
  },
};
</script>

<style scoped>
.settings-page { width: 100%; min-width: 0; }
.settings-layout { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 20px; align-items: start; }
.settings-aside { padding: 22px; position: sticky; top: 88px; }
.profile-card { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; padding-bottom: 18px; border-bottom: 1px solid var(--line); margin-bottom: 16px; }
.avatar { width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #1d4ed8, #3b82f6); color: #fff; display: grid; place-items: center; font-size: 18px; font-weight: 700; letter-spacing: .02em; box-shadow: 0 8px 20px rgba(29,78,216,.22); }
.profile-name { margin: 0; font-size: 16px; font-weight: 700; color: var(--ink); line-height: 1.25; }
.profile-login { margin: 4px 0 0; font-size: 12px; color: var(--ink-3); }
.role-pill { display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; border: 1px solid transparent; }
.role-admin { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
.role-user { background: #f8fafc; color: #475569; border-color: #e2e8f0; }

.aside-nav { display: flex; flex-direction: column; gap: 4px; }
.aside-nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 0; border-radius: 10px; background: transparent; color: var(--ink-2); font-size: 13px; font-weight: 500; cursor: pointer; text-align: left; transition: background-color 160ms ease, color 160ms ease; }
.aside-nav-item:hover { background: #f8fafc; color: var(--ink); }
.aside-nav-item.active { background: #eff6ff; color: #1d4ed8; font-weight: 600; }
.aside-meta { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--line); display: flex; flex-direction: column; gap: 10px; }
.aside-meta-row { display: flex; justify-content: space-between; gap: 12px; font-size: 12px; }
.aside-meta-label { color: var(--ink-3); }
.aside-meta-value { color: var(--ink); font-weight: 500; }

.settings-main { min-width: 0; }
.settings-card { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow-card); overflow: hidden; }
.settings-card-head { display: flex; gap: 14px; padding: 22px 24px 0; }
.settings-card-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; }
.settings-card-title { margin: 0; font-size: 17px; font-weight: 700; color: var(--ink); letter-spacing: -.01em; }
.settings-card-desc { margin: 5px 0 0; font-size: 13px; color: var(--ink-3); line-height: 1.5; }
.settings-card-body { padding: 22px 24px; }
.settings-card-foot { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 24px; border-top: 1px solid var(--line); background: #fbfcfd; flex-wrap: wrap; }

.field-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 20px; }
.field { min-width: 0; }
.field-hint { margin: 6px 0 0; font-size: 12px; color: var(--ink-3); line-height: 1.45; }
.field-error { margin: 6px 0 0; font-size: 12px; color: #dc2626; line-height: 1.45; }
.field-ok { margin: 6px 0 0; font-size: 12px; color: #059669; line-height: 1.45; }
.input-disabled { background: #f8fafc !important; color: #94a3b8 !important; cursor: not-allowed; }
.readonly-pill-wrap { min-height: 44px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }

.unsaved-hint { display: inline-flex; align-items: center; gap: 8px; margin: 0; font-size: 12px; color: #b45309; opacity: 0; transform: translateY(2px); transition: opacity 180ms ease, transform 180ms ease; }
.unsaved-hint.visible { opacity: 1; transform: translateY(0); }
.unsaved-dot { width: 7px; height: 7px; border-radius: 999px; background: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,.15); }

/* Password */
.input-password-wrap { position: relative; }
.pw-toggle { position: absolute; right: 0; top: 0; bottom: 0; padding: 0 12px; display: grid; place-items: center; border: 0; background: transparent; color: #94a3b8; cursor: pointer; }
.pw-toggle:hover { color: #475569; }
.strength-block { padding: 16px 18px; background: #f8fafc; border: 1px solid #edf1f5; border-radius: 12px; }
.strength-head { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 10px; }
.strength-label { font-size: 12px; font-weight: 700; }
.strength-track { height: 6px; background: #e5eaf0; border-radius: 999px; overflow: hidden; }
.strength-bar { height: 100%; border-radius: 999px; transition: width 220ms ease, background-color 220ms ease; }
.criteria-grid { margin-top: 14px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; }
.criteria-item { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #64748b; }
.criteria-item.ok { color: #059669; }

/* Info / security */
.info-list { display: flex; flex-direction: column; }
.info-row { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px solid #f0f3f6; font-size: 13px; }
.info-row:last-child { border-bottom: 0; }
.info-label { color: var(--ink-3); }
.info-value { color: var(--ink); font-weight: 500; text-align: right; }
.security-note { margin-top: 18px; display: flex; gap: 10px; padding: 14px 16px; background: #f8fafc; border: 1px solid #edf1f5; border-radius: 12px; color: #475569; font-size: 13px; line-height: 1.6; }
.security-note p { margin: 0; }
.link-btn { border: 0; background: none; padding: 0; color: #2563eb; font: inherit; font-weight: 600; cursor: pointer; text-decoration: underline; text-underline-offset: 2px; }

/* Appearance */
.theme-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.theme-option { position: relative; display: flex; flex-direction: column; gap: 12px; padding: 16px; border: 1px solid #dbe3ec; border-radius: 14px; background: #fff; cursor: pointer; transition: border-color 180ms ease, box-shadow 180ms ease, background-color 180ms ease; min-height: 132px; }
.theme-option:hover { border-color: #bfd0ea; background: #fbfdff; }
.theme-option.active { border-color: #93b4fd; background: #f7faff; box-shadow: 0 0 0 3px rgba(59,130,246,.08); }
.theme-option-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; }
.theme-option-name { display: block; font-size: 14px; font-weight: 600; color: var(--ink); }
.theme-option-desc { display: block; margin-top: 4px; font-size: 12px; color: var(--ink-3); line-height: 1.45; }
.theme-check { position: absolute; top: 14px; right: 14px; width: 22px; height: 22px; border-radius: 999px; background: #1d4ed8; color: #fff; display: grid; place-items: center; }
.divider { height: 1px; background: #edf1f5; }
.pref-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; }
.pref-title { margin: 0; font-size: 14px; font-weight: 600; color: var(--ink); }
.pref-desc { margin: 5px 0 0; font-size: 13px; color: var(--ink-3); line-height: 1.5; max-width: 520px; }
.lang-pill { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 999px; background: #f8fafc; border: 1px solid #e5eaf0; color: var(--ink); font-size: 13px; font-weight: 500; white-space: nowrap; }
.lang-dot { width: 8px; height: 8px; border-radius: 999px; background: #2563eb; }

/* Toggle */
.toggle { width: 44px; height: 26px; border: 0; border-radius: 999px; background: #cbd5e1; padding: 2px; cursor: pointer; position: relative; transition: background-color 180ms ease; flex-shrink: 0; }
.toggle.on { background: #2563eb; }
.toggle-knob { display: block; width: 22px; height: 22px; border-radius: 999px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.2); transition: transform 180ms ease; }
.toggle.on .toggle-knob { transform: translateX(18px); }
.toggle:focus-visible { outline: 2px solid rgba(37,99,235,.35); outline-offset: 2px; }

.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,1px,1px,0); white-space: nowrap; border: 0; }

@media (max-width: 980px) {
  .settings-layout { grid-template-columns: 1fr; }
  .settings-aside { position: static; }
}
@media (max-width: 720px) {
  .field-grid, .criteria-grid, .theme-grid { grid-template-columns: 1fr; }
  .settings-card-head, .settings-card-body, .settings-card-foot { padding-left: 18px; padding-right: 18px; }
  .pref-row { flex-direction: column; align-items: flex-start; }
}
</style>
