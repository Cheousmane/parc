<template>
  <Head><title>Connexion — Gestion Parc Informatique CALLME MALI</title></Head>
  <ToastNotification />

  <div class="login-shell min-h-screen grid lg:grid-cols-[58fr_42fr]">
    <!-- ============ Panneau marque ============ -->
    <section class="login-brand relative hidden lg:flex flex-col overflow-hidden p-12 xl:p-16"
      aria-label="Présentation">
      <!-- Grille technique très discrète, fondue sur les bords -->
      <div class="login-grid absolute inset-0 pointer-events-none" aria-hidden="true"></div>
      <!-- Halo bleu nuit derrière le bloc de texte -->
      <div class="login-glow absolute inset-0 pointer-events-none" aria-hidden="true"></div>

      <div class="login-rise relative flex items-center gap-4">
        <div class="w-14 h-14 rounded-xl grid place-items-center shadow-lg" style="background: var(--brand); box-shadow: 0 10px 24px rgba(37, 99, 235, 0.28);">
          <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
          </svg>
        </div>
        <div class="leading-tight">
          <p class="text-[16px] font-semibold text-white tracking-[-0.01em]">Gestion Parc</p>
          <p class="text-[11px] text-slate-400 mt-0.5">CALLME MALI · ITAM</p>
        </div>
      </div>

      <div class="relative flex flex-1 flex-col justify-center max-w-[520px]">
        <span class="login-pill login-rise self-start" style="animation-delay: 80ms">
          <span class="login-pill-dot" aria-hidden="true"></span>
          Inventaire informatique
        </span>

        <h1 class="login-title login-rise mt-5" style="animation-delay: 180ms">
          Chaque équipement,<br><span class="login-title-accent">sa trace.</span>
        </h1>

        <p class="login-lead login-rise mt-5" style="animation-delay: 280ms">
          Inventaire, affectations, mouvements et validations : un seul registre pour
          savoir où est chaque matériel et qui en est responsable.
        </p>

        <ul class="mt-10 space-y-3.5">
          <li v-for="(truth, index) in truths" :key="truth" class="login-truth login-rise"
            :style="{ animationDelay: (380 + index * 100) + 'ms' }">
            <svg class="login-check" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path pathLength="1" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"
                :style="{ animationDelay: (560 + index * 100) + 'ms' }" />
            </svg>
            {{ truth }}
          </li>
        </ul>
      </div>
    </section>

    <!-- ============ Formulaire ============ -->
    <section class="login-aside flex items-center justify-center px-6 py-12 sm:px-10" aria-label="Connexion">
      <div class="login-form w-full max-w-[380px]">
        <!-- Marque mobile -->
        <div class="lg:hidden flex items-center gap-3 mb-8">
          <div class="w-11 h-11 rounded-xl grid place-items-center" style="background: var(--brand); box-shadow: 0 8px 18px rgba(37, 99, 235, 0.22);">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
          </div>
          <div class="leading-tight">
            <p class="text-[15px] font-semibold" style="color: var(--ink)">Gestion Parc</p>
            <p class="text-[11px] mt-0.5" style="color: var(--ink-3)">CALLME MALI · ITAM</p>
          </div>
        </div>

        <h2 class="text-[24px] font-semibold tracking-[-0.02em]" style="color: var(--ink)">Connexion</h2>
        <p class="mt-1 text-[13px]" style="color: var(--ink-2)">Accédez à votre espace de gestion du parc.</p>

        <!-- Résumé des erreurs -->
        <div v-if="form.errors.login" class="alert-strip alert-danger mt-5" role="alert">
          <svg class="w-4 h-4 shrink-0 mt-[1px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
          <span>{{ form.errors.login }}</span>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit" novalidate>
          <div class="field-group">
            <label for="loginInput" ref="loginInput" class="field-label">Identifiant</label>
            <input id="loginInput" v-model="form.login" type="text" name="login" autocomplete="username"
              class="field-input login-input" placeholder="Votre identifiant" required autofocus
              :aria-invalid="form.errors.login ? 'true' : undefined" />
          </div>

          <div class="field-group">
            <div class="flex items-center justify-between">
              <label for="password" class="field-label">Mot de passe</label>
              <span v-if="capsLock" class="text-[10.5px] font-semibold" style="color: var(--warning)">Verr. Maj activé</span>
            </div>
            <div class="relative">
              <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" name="password"
                autocomplete="current-password" class="field-input login-input field-with-action"
                placeholder="Votre mot de passe" required
                @keyup="checkCapsLock" @keydown="checkCapsLock" />
              <button type="button" @click="showPassword = !showPassword" class="login-eye"
                :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                :aria-pressed="showPassword ? 'true' : 'false'">
                <transition name="eye" mode="out-in">
                  <svg v-if="!showPassword" key="hidden" class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  </svg>
                  <svg v-else key="visible" class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2 2 0 002.828 2.83M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.5 10.5 0 01-4.293 5.503M6.228 6.228A10.45 10.45 0 002.458 12a10.5 10.5 0 004.293 5.503"/>
                  </svg>
                </transition>
              </button>
            </div>
          </div>

          <label class="flex items-center gap-2 cursor-pointer select-none pt-0.5">
            <input type="checkbox" v-model="form.remember"
              class="w-4 h-4 rounded border" style="accent-color: var(--brand); border-color: var(--line-strong)" />
            <span class="text-[12.5px]" style="color: var(--ink-2)">Rester connecté sur ce poste</span>
          </label>

          <button type="submit" class="btn btn-lg login-submit" :disabled="form.processing || !canSubmit"
            :aria-busy="form.processing ? 'true' : 'false'">
            <svg v-if="form.processing" class="login-spinner" fill="none" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity=".25" />
              <path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
            </svg>
            <span>{{ form.processing ? 'Connexion…' : 'Se connecter' }}</span>
            <svg v-if="!form.processing" class="login-submit-arrow" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5l5 5-5 5" />
            </svg>
          </button>
        </form>

        <div class="login-note mt-10 pt-5 border-t" style="border-color: var(--line)">
          <p class="text-[11.5px] leading-relaxed" style="color: var(--ink-2)">
            Accès réservé au service informatique. En cas d'oubli, contactez l'administrateur du parc.
          </p>
          <p class="mt-2.5 text-[11px]" style="color: var(--ink-2)">&copy; 2026 Gestion Parc Informatique · CALLME MALI</p>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import { useForm, Head } from '@inertiajs/vue3';
import ToastNotification from '../components/ToastNotification.vue';
import { showToast } from '../stores/toast';

export default {
  components: { ToastNotification },
  name: 'LoginPage',
  data() {
    return {
      showPassword: false,
      capsLock: false,
      truths: [
        'Affectations et retours tracés, du stock au collaborateur',
        "Journal d'audit horodaté : qui a fait quoi, quand",
        'Exports PDF, Excel et CSV prêts pour vos rapports',
      ],
    };
  },
  watch: {
    'form.errors.login': function (val) {
      if (val) showToast({ type: 'error', message: val, duration: 5000 });
    },
  },
  setup() {
    const form = useForm({ login: '', password: '', remember: false });
    const submit = () => {
      if (!String(form.login || '').trim() || !String(form.password || '')) return;
      form.post('/login');
    };
    return { form, submit };
  },
  computed: {
    canSubmit() {
      return String(this.form.login || '').trim().length > 0 && String(this.form.password || '').length > 0;
    },
  },
  mounted() {
    const match = document.cookie.match(/(?:^|;\s*)remember_login=([^;]*)/);
    if (match) {
      this.form.login = decodeURIComponent(match[1]);
      this.form.remember = true;
    }
    if (this.form.errors.login) {
      showToast({ type: 'error', message: this.form.errors.login, duration: 5000 });
    }
  },
  methods: {
    checkCapsLock(e) {
      if (typeof e.getModifierState === 'function') {
        this.capsLock = e.getModifierState('CapsLock');
      }
    },
  },
};
</script>

<style scoped>
/* ============================ Fonds ============================ */
.login-brand {
  background:
    radial-gradient(55% 45% at 26% 44%, rgba(37, 99, 235, .10), transparent 70%),
    linear-gradient(162deg, #0c1526 0%, #0a1120 52%, #080d18 100%);
}

.login-grid {
  background-image:
    linear-gradient(rgba(255, 255, 255, .022) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, .022) 1px, transparent 1px);
  background-size: 48px 48px;
  -webkit-mask-image: radial-gradient(72% 62% at 32% 34%, #000 0%, rgba(0, 0, 0, .45) 55%, transparent 82%);
  mask-image: radial-gradient(72% 62% at 32% 34%, #000 0%, rgba(0, 0, 0, .45) 55%, transparent 82%);
}

.login-glow {
  background:
    radial-gradient(46% 38% at 27% 42%, rgba(37, 99, 235, .17), transparent 74%),
    radial-gradient(34% 30% at 72% 80%, rgba(14, 165, 233, .06), transparent 72%);
}

.login-aside {
  background:
    radial-gradient(120% 100% at 14% 0%, #FFFFFF 0%, rgba(255, 255, 255, 0) 58%),
    linear-gradient(180deg, #F9FBFD 0%, #F8FAFC 44%, #F1F5F9 100%);
}

/* Le compileur scoped de Vue casse `:global(.dark) .login-aside`
   (il ne garde que `.dark`) : le sélecteur complet doit être dans :global(). */
:global(.dark .login-aside) {
  background:
    radial-gradient(120% 100% at 18% 0%, rgba(37, 99, 235, .08) 0%, rgba(37, 99, 235, 0) 62%),
    linear-gradient(180deg, #0b1424 0%, #080e1a 100%);
  border-left: 1px solid rgba(255, 255, 255, .06);
}

/* ============================ Panneau marque ============================ */
.login-pill {
  display: inline-flex;
  align-items: center;
  gap: .5rem;
  padding: .3rem .7rem .3rem .55rem;
  border-radius: 999px;
  background: rgba(37, 99, 235, .14);
  border: 1px solid rgba(96, 165, 250, .22);
  color: #93c5fd;
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: .14em;
  text-transform: uppercase;
}
.login-pill-dot {
  width: 5px;
  height: 5px;
  border-radius: 999px;
  background: #60a5fa;
  box-shadow: 0 0 0 3px rgba(96, 165, 250, .14);
}

.login-title {
  font-size: 40px;
  line-height: 1.08;
  font-weight: 600;
  letter-spacing: -.03em;
  color: #fff;
}
.login-title-accent { color: #a8c7fa; }

.login-lead {
  max-width: 420px;
  font-size: 14.5px;
  line-height: 1.65;
  color: #c3cddb;
}

.login-truth {
  display: flex;
  align-items: flex-start;
  gap: .625rem;
  font-size: 13px;
  color: #c3cddb;
}
.login-check {
  width: 16px;
  height: 16px;
  margin-top: 2px;
  flex-shrink: 0;
  color: #7cb0fb;
}
.login-check path {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: login-check-draw .55s cubic-bezier(.65, 0, .35, 1) forwards;
}

/* ============================ Formulaire ============================ */
.field-input.login-input { height: 44px; }

.field-group .field-label {
  transition: color .18s ease, transform .18s ease;
}
.field-group:focus-within .field-label {
  color: var(--brand);
  transform: translateY(-1px);
}
.field-group .field-input:focus {
  box-shadow: 0 0 0 3px rgba(37, 99, 235, .14);
}

.login-eye {
  position: absolute;
  top: 0;
  bottom: 0;
  right: 0;
  width: 40px;
  display: grid;
  place-items: center;
  border-radius: 0 var(--radius-control) var(--radius-control) 0;
  color: var(--ink-3);
  transition: color .18s ease, background-color .18s ease;
}
.login-eye:hover { color: var(--ink-2); }

.eye-enter-active,
.eye-leave-active { transition: opacity .18s ease, transform .2s cubic-bezier(.22, 1, .36, 1); }
.eye-enter-from,
.eye-leave-to { opacity: 0; transform: rotate(-14deg) scale(.82); }

.login-submit {
  width: 100%;
  border: 0;
  background-image: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
  color: #fff;
  font-weight: 600;
  letter-spacing: -.005em;
  box-shadow: 0 1px 2px rgba(16, 24, 40, .14), inset 0 1px 0 rgba(255, 255, 255, .14);
  transition: transform .18s cubic-bezier(.22, 1, .36, 1), box-shadow .18s ease, background-image .18s ease;
}
.login-submit:hover:not(:disabled) {
  transform: translateY(-2px);
  background-image: linear-gradient(135deg, #2f6bf0 0%, #1e46c9 100%);
  box-shadow: 0 14px 28px -16px rgba(29, 78, 216, .8), inset 0 1px 0 rgba(255, 255, 255, .18);
}
.login-submit:active:not(:disabled) {
  transform: translateY(0);
  box-shadow: 0 6px 14px -10px rgba(29, 78, 216, .75), inset 0 1px 0 rgba(255, 255, 255, .12);
}
.login-submit:disabled { cursor: not-allowed; }
.login-submit.btn:disabled { opacity: .55; filter: saturate(.7); box-shadow: none; transform: none; }
.login-submit.login-submit-busy:disabled { cursor: progress; }
.login-submit.login-submit-busy.btn:disabled { opacity: .92; filter: none; }
.login-submit:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }

.login-submit-arrow {
  width: 16px;
  height: 16px;
  transition: transform .2s cubic-bezier(.22, 1, .36, 1);
}
.login-submit:hover:not(:disabled) .login-submit-arrow { transform: translateX(3px); }

.login-spinner {
  width: 16px;
  height: 16px;
  animation: login-spin .7s linear infinite;
}

/* ============================ Animations ============================ */
.login-rise {
  animation: login-rise .55s cubic-bezier(.22, 1, .36, 1) both;
}

.login-form {
  animation: login-form-in .6s cubic-bezier(.22, 1, .36, 1) both;
  animation-delay: .12s;
}

@keyframes login-rise {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes login-form-in {
  from { opacity: 0; transform: translateY(8px); filter: blur(8px); }
  to { opacity: 1; transform: translateY(0); filter: blur(0); }
}

@keyframes login-check-draw {
  to { stroke-dashoffset: 0; }
}

@keyframes login-spin {
  to { transform: rotate(360deg); }
}

@media (min-width: 1280px) {
  .login-title { font-size: 46px; }
}

@media (prefers-reduced-motion: reduce) {
  .login-rise,
  .login-form {
    animation: none !important;
    opacity: 1 !important;
    transform: none !important;
    filter: none !important;
  }
  .login-check path {
    animation: none !important;
    stroke-dashoffset: 0 !important;
  }
  .login-submit,
  .login-submit-arrow,
  .login-eye,
  .eye-enter-active,
  .eye-leave-active { transition: none !important; }
  .login-spinner { animation-duration: 2s; }
}
</style>
