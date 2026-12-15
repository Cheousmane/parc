<template>
  <Head><title>Référentiels — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <template #header>
      <button
        @click="$inertia.visit('/stock')"
        class="icon-btn"
        title="Retour à la vue stock"
        aria-label="Retour à la vue stock"
      >
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5m7-7l-7 7 7 7" />
        </svg>
      </button>
    </template>

    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Administration · Stock</p>
          <h1 class="dash-title">Référentiels</h1>
          <p class="dash-subtitle">
            Gérez les catégories, fournisseurs et lieux utilisés pour classer, localiser et réapprovisionner les équipements.
          </p>
        </div>
        <div class="dash-head-actions">
          <span v-if="lastUpdated" class="dash-updated" :title="formatDate(lastUpdated.toISOString())">
            <span class="dash-updated-dot" aria-hidden="true"></span>
            Actualisé {{ formatTime(lastUpdated) }}
          </span>
          <BaseButton
            variant="secondary"
            size="sm"
            :loading="refreshing"
            title="Actualiser les référentiels"
            aria-label="Actualiser les référentiels"
            @click="refresh"
          >
            <svg v-if="!refreshing" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Actualiser
          </BaseButton>
        </div>
      </header>

      <BaseAlert v-if="fetchError" variant="danger" title="Impossible de charger les référentiels.">
        {{ fetchError }}
        <template #action>
          <BaseButton variant="secondary" size="sm" @click="fetchAll">Réessayer</BaseButton>
        </template>
      </BaseAlert>

      <!-- Chargement -->
      <div v-if="loading" class="dash-grid-3">
        <article v-for="n in 3" :key="'sk' + n" class="card dash-panel">
          <div class="dash-panel-head">
            <div class="w-full">
              <BaseSkeleton width="46%" height="14px" />
              <div class="mt-2"><BaseSkeleton width="68%" height="9px" /></div>
            </div>
            <BaseSkeleton width="74px" height="28px" rounded="8px" />
          </div>
          <div class="p-4 flex flex-col gap-3">
            <div v-for="m in 5" :key="m" class="flex items-center gap-3">
              <BaseSkeleton width="60%" height="12px" />
              <BaseSkeleton :width="skeletonWidths[(n + m) % skeletonWidths.length]" height="12px" />
            </div>
          </div>
        </article>
      </div>

      <!-- Référentiels -->
      <div v-else class="dash-grid-3">
        <!-- Catégories -->
        <article class="card dash-panel" aria-labelledby="ref-categories-title">
          <header class="dash-panel-head">
            <div class="flex items-start gap-2.5 min-w-0">
              <span class="dash-kpi-icon shrink-0" style="background: var(--brand-soft); color: var(--brand)" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
              </span>
              <div class="min-w-0">
                <h2 id="ref-categories-title" class="dash-panel-title flex items-center gap-2">
                  Catégories
                  <span class="dash-chip tnum">{{ categories.length }}</span>
                </h2>
                <p class="dash-panel-sub">Classement des équipements du parc</p>
              </div>
            </div>
            <BaseButton variant="secondary" size="sm" title="Ajouter une catégorie" @click="openCategoryModal(null)">
              <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
              Ajouter
            </BaseButton>
          </header>

          <BaseEmptyState
            v-if="!categories.length"
            title="Aucune catégorie"
            description="Créez une première catégorie pour classer les équipements."
          >
            <template #action>
              <BaseButton variant="secondary" size="sm" @click="openCategoryModal(null)">Ajouter une catégorie</BaseButton>
            </template>
          </BaseEmptyState>

          <ul v-else class="m-0 p-0 list-none max-h-[420px] overflow-y-auto">
            <li
              v-for="cat in categories"
              :key="cat.id"
              class="ref-row flex items-center justify-between gap-3 px-4 py-2.5 border-b"
              style="border-color: var(--line)"
            >
              <div class="min-w-0 flex items-center gap-2">
                <span class="text-[13px] font-medium truncate" style="color: var(--ink)">{{ cat.name }}</span>
                <BaseBadge v-if="!cat.is_active" variant="danger">Inactif</BaseBadge>
              </div>
              <div class="ref-actions flex items-center gap-1 shrink-0">
                <button
                  type="button"
                  class="icon-btn icon-btn-sm"
                  :title="`Modifier ${cat.name}`"
                  aria-label="Modifier la catégorie"
                  @click="openCategoryModal(cat)"
                >
                  <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button
                  type="button"
                  class="icon-btn icon-btn-sm ref-del"
                  title="Supprimer"
                  aria-label="Supprimer la catégorie"
                  @click="openDelete('category', cat)"
                >
                  <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </li>
          </ul>
        </article>

        <!-- Fournisseurs -->
        <article class="card dash-panel" aria-labelledby="ref-suppliers-title">
          <header class="dash-panel-head">
            <div class="flex items-start gap-2.5 min-w-0">
              <span class="dash-kpi-icon shrink-0" style="background: var(--info-soft); color: var(--info)" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
              </span>
              <div class="min-w-0">
                <h2 id="ref-suppliers-title" class="dash-panel-title flex items-center gap-2">
                  Fournisseurs
                  <span class="dash-chip tnum">{{ suppliers.length }}</span>
                </h2>
                <p class="dash-panel-sub">Partenaires d'achat et contacts</p>
              </div>
            </div>
            <BaseButton variant="secondary" size="sm" title="Ajouter un fournisseur" @click="openSupplierModal(null)">
              <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
              Ajouter
            </BaseButton>
          </header>

          <BaseEmptyState
            v-if="!suppliers.length"
            title="Aucun fournisseur"
            description="Renseignez les fournisseurs pour suivre l'origine des équipements."
          >
            <template #action>
              <BaseButton variant="secondary" size="sm" @click="openSupplierModal(null)">Ajouter un fournisseur</BaseButton>
            </template>
          </BaseEmptyState>

          <ul v-else class="m-0 p-0 list-none max-h-[420px] overflow-y-auto">
            <li
              v-for="s in suppliers"
              :key="s.id"
              class="ref-row flex items-center justify-between gap-3 px-4 py-2.5 border-b"
              style="border-color: var(--line)"
            >
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-[13px] font-medium truncate" style="color: var(--ink)">{{ s.name }}</span>
                  <BaseBadge v-if="!s.is_active" variant="danger">Inactif</BaseBadge>
                </div>
                <p class="m-0 mt-0.5 text-[11.5px] truncate" style="color: var(--ink-3)">
                  {{ [s.contact_person, s.email, s.phone].filter(Boolean).join(' · ') || 'Aucun contact renseigné' }}
                </p>
              </div>
              <div class="ref-actions flex items-center gap-1 shrink-0">
                <button
                  type="button"
                  class="icon-btn icon-btn-sm"
                  :title="`Modifier ${s.name}`"
                  aria-label="Modifier le fournisseur"
                  @click="openSupplierModal(s)"
                >
                  <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button
                  type="button"
                  class="icon-btn icon-btn-sm ref-del"
                  title="Supprimer"
                  aria-label="Supprimer le fournisseur"
                  @click="openDelete('supplier', s)"
                >
                  <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </li>
          </ul>
        </article>

        <!-- Lieux -->
        <article class="card dash-panel" aria-labelledby="ref-locations-title">
          <header class="dash-panel-head">
            <div class="flex items-start gap-2.5 min-w-0">
              <span class="dash-kpi-icon shrink-0" style="background: var(--success-soft); color: var(--success)" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
              </span>
              <div class="min-w-0">
                <h2 id="ref-locations-title" class="dash-panel-title flex items-center gap-2">
                  Lieux
                  <span class="dash-chip tnum">{{ locations.length }}</span>
                </h2>
                <p class="dash-panel-sub">Sites, bâtiments et services</p>
              </div>
            </div>
            <BaseButton variant="secondary" size="sm" title="Ajouter un lieu" @click="openLocationModal(null)">
              <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
              Ajouter
            </BaseButton>
          </header>

          <BaseEmptyState
            v-if="!locations.length"
            title="Aucun lieu"
            description="Ajoutez les lieux pour localiser les équipements du parc."
          >
            <template #action>
              <BaseButton variant="secondary" size="sm" @click="openLocationModal(null)">Ajouter un lieu</BaseButton>
            </template>
          </BaseEmptyState>

          <ul v-else class="m-0 p-0 list-none max-h-[420px] overflow-y-auto">
            <li
              v-for="loc in locations"
              :key="loc.id"
              class="ref-row flex items-center justify-between gap-3 px-4 py-2.5 border-b"
              style="border-color: var(--line)"
            >
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-[13px] font-medium truncate" style="color: var(--ink)">{{ loc.name }}</span>
                  <BaseBadge variant="neutral">{{ locationTypeLabel(loc.type) }}</BaseBadge>
                  <BaseBadge v-if="!loc.is_active" variant="danger">Inactif</BaseBadge>
                </div>
                <p v-if="loc.building || loc.floor" class="m-0 mt-0.5 text-[11.5px] truncate" style="color: var(--ink-3)">
                  {{ [loc.building, loc.floor].filter(Boolean).join(' · ') }}
                </p>
              </div>
              <div class="ref-actions flex items-center gap-1 shrink-0">
                <button
                  type="button"
                  class="icon-btn icon-btn-sm"
                  :title="`Modifier ${loc.name}`"
                  aria-label="Modifier le lieu"
                  @click="openLocationModal(loc)"
                >
                  <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button
                  type="button"
                  class="icon-btn icon-btn-sm ref-del"
                  title="Supprimer"
                  aria-label="Supprimer le lieu"
                  @click="openDelete('location', loc)"
                >
                  <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </li>
          </ul>
        </article>
      </div>
    </div>

    <!-- Modal Catégorie -->
    <BaseModal
      :model-value="categoryModal"
      :title="editingCategory ? 'Modifier la catégorie' : 'Nouvelle catégorie'"
      subtitle="Référentiel des catégories d'équipements"
      size="sm"
      @update:model-value="categoryModal = false"
    >
      <BaseAlert v-if="modalError" variant="danger" class="mb-4">{{ modalError }}</BaseAlert>
      <form id="categoryForm" @submit.prevent="saveCategory" class="flex flex-col gap-4" novalidate>
        <BaseInput
          v-model="categoryForm.name"
          label="Nom *"
          placeholder="Ex : Ordinateurs portables"
          :error="errors.name"
          autocomplete="off"
        />
        <BaseTextarea
          v-model="categoryForm.description"
          label="Description"
          :rows="2"
          placeholder="Description optionnelle"
          :error="errors.description"
        />
        <label
          class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl cursor-pointer select-none"
          style="background: var(--surface-2); border: 1px solid var(--line)"
        >
          <input type="checkbox" v-model="categoryForm.is_active" class="h-4 w-4 rounded" style="accent-color: var(--brand)" />
          <span class="text-[13px] font-medium" style="color: var(--ink-2)">Catégorie active</span>
        </label>
      </form>
      <template #footer>
        <BaseButton variant="secondary" @click="categoryModal = false">Annuler</BaseButton>
        <BaseButton type="submit" form="categoryForm" variant="primary" :loading="saving">Enregistrer</BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Fournisseur -->
    <BaseModal
      :model-value="supplierModal"
      :title="editingSupplier ? 'Modifier le fournisseur' : 'Nouveau fournisseur'"
      subtitle="Partenaire d'achat et coordonnées"
      size="sm"
      @update:model-value="supplierModal = false"
    >
      <BaseAlert v-if="modalError" variant="danger" class="mb-4">{{ modalError }}</BaseAlert>
      <form id="supplierForm" @submit.prevent="saveSupplier" class="flex flex-col gap-4" novalidate>
        <BaseInput
          v-model="supplierForm.name"
          label="Nom *"
          placeholder="Ex : SOTELMA Distribution"
          :error="errors.name"
          autocomplete="off"
        />
        <BaseInput
          v-model="supplierForm.contact_person"
          label="Contact"
          placeholder="Personne de contact"
          :error="errors.contact_person"
          autocomplete="off"
        />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseInput
            v-model="supplierForm.email"
            label="Email"
            type="email"
            placeholder="contact@exemple.ml"
            :error="errors.email"
            autocomplete="off"
          />
          <BaseInput
            v-model="supplierForm.phone"
            label="Téléphone"
            placeholder="+223 20 00 00 00"
            :error="errors.phone"
            autocomplete="off"
          />
        </div>
        <label
          class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl cursor-pointer select-none"
          style="background: var(--surface-2); border: 1px solid var(--line)"
        >
          <input type="checkbox" v-model="supplierForm.is_active" class="h-4 w-4 rounded" style="accent-color: var(--brand)" />
          <span class="text-[13px] font-medium" style="color: var(--ink-2)">Fournisseur actif</span>
        </label>
      </form>
      <template #footer>
        <BaseButton variant="secondary" @click="supplierModal = false">Annuler</BaseButton>
        <BaseButton type="submit" form="supplierForm" variant="primary" :loading="saving">Enregistrer</BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Lieu -->
    <BaseModal
      :model-value="locationModal"
      :title="editingLocation ? 'Modifier le lieu' : 'Nouveau lieu'"
      subtitle="Site, bâtiment ou service du parc"
      size="sm"
      @update:model-value="locationModal = false"
    >
      <BaseAlert v-if="modalError" variant="danger" class="mb-4">{{ modalError }}</BaseAlert>
      <form id="locationForm" @submit.prevent="saveLocation" class="flex flex-col gap-4" novalidate>
        <BaseInput
          v-model="locationForm.name"
          label="Nom *"
          placeholder="Ex : Direction des systèmes d'information"
          :error="errors.name"
          autocomplete="off"
        />
        <BaseSelect
          v-model="locationForm.type"
          label="Type *"
          :options="locationTypeOptions"
          placeholder="Sélectionner un type"
          :error="errors.type"
        />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseInput
            v-model="locationForm.building"
            label="Bâtiment"
            placeholder="Bâtiment A, B…"
            :error="errors.building"
            autocomplete="off"
          />
          <BaseInput
            v-model="locationForm.floor"
            label="Étage"
            placeholder="RDC, 1er…"
            :error="errors.floor"
            autocomplete="off"
          />
        </div>
        <label
          class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl cursor-pointer select-none"
          style="background: var(--surface-2); border: 1px solid var(--line)"
        >
          <input type="checkbox" v-model="locationForm.is_active" class="h-4 w-4 rounded" style="accent-color: var(--brand)" />
          <span class="text-[13px] font-medium" style="color: var(--ink-2)">Lieu actif</span>
        </label>
      </form>
      <template #footer>
        <BaseButton variant="secondary" @click="locationModal = false">Annuler</BaseButton>
        <BaseButton type="submit" form="locationForm" variant="primary" :loading="saving">Enregistrer</BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Suppression -->
    <BaseModal
      :model-value="!!deleteTarget"
      title="Confirmer la suppression"
      :subtitle="deleteTarget ? deleteTarget.item.name : ''"
      size="sm"
      @update:model-value="deleteTarget = null"
    >
      <div v-if="deleteTarget" class="flex flex-col gap-4">
        <p class="m-0 text-[13px] leading-relaxed" style="color: var(--ink-2)">
          Cette action est définitive. La suppression sera refusée si
          {{ deleteTarget.kind === 'category' ? 'cette catégorie' : deleteTarget.kind === 'supplier' ? 'ce fournisseur' : 'ce lieu' }}
          est encore utilisé par des équipements ou des mouvements.
        </p>
        <BaseAlert v-if="deleteError" variant="danger">{{ deleteError }}</BaseAlert>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="deleteTarget = null">Annuler</BaseButton>
        <BaseButton variant="danger" :loading="deleting" @click="confirmDelete">Supprimer</BaseButton>
      </template>
    </BaseModal>
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import { showToast } from '../../stores/toast';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseBadge from '../../components/ui/BaseBadge.vue';
import BaseAlert from '../../components/ui/BaseAlert.vue';
import BaseInput from '../../components/ui/BaseInput.vue';
import BaseSelect from '../../components/ui/BaseSelect.vue';
import BaseTextarea from '../../components/ui/BaseTextarea.vue';
import BaseModal from '../../components/ui/BaseModal.vue';
import BaseSkeleton from '../../components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../components/ui/BaseEmptyState.vue';

export default {
  components: {
    AppLayout,
    BaseButton, BaseBadge, BaseAlert, BaseInput, BaseSelect, BaseTextarea,
    BaseModal, BaseSkeleton, BaseEmptyState,
  },
  data() {
    return {
      loading: true,
      refreshing: false,
      fetchError: '',
      lastUpdated: null,
      categories: [],
      suppliers: [],
      locations: [],

      saving: false,
      modalError: '',
      errors: {},

      categoryModal: false,
      editingCategory: null,
      categoryForm: { name: '', description: '', is_active: true },

      supplierModal: false,
      editingSupplier: null,
      supplierForm: { name: '', contact_person: '', email: '', phone: '', is_active: true },

      locationModal: false,
      editingLocation: null,
      locationForm: { name: '', type: 'service', building: '', floor: '', is_active: true },

      deleteTarget: null,
      deleting: false,
      deleteError: '',

      skeletonWidths: ['48%', '72%', '56%', '64%', '40%', '68%'],
    };
  },
  computed: {
    locationTypeOptions() {
      return [
        { value: 'service', label: 'Service' },
        { value: 'bureau', label: 'Bureau' },
        { value: 'entrepot', label: 'Entrepôt' },
        { value: 'salle', label: 'Salle' },
      ];
    },
  },
  methods: {
    async fetchAll() {
      this.loading = true;
      this.fetchError = '';
      try {
        const [c, s, l] = await Promise.all([
          axios.get('/api/categories'), axios.get('/api/suppliers'), axios.get('/api/locations'),
        ]);
        this.categories = c.data.data;
        this.suppliers = s.data.data;
        this.locations = l.data.data;
        this.lastUpdated = new Date();
      } catch (e) {
        this.fetchError = e.response?.data?.message || 'Erreur de chargement des références.';
        showToast({ type: 'error', message: 'Erreur de chargement des références.' });
      } finally {
        this.loading = false;
      }
    },
    async refresh() {
      if (this.refreshing) return;
      this.refreshing = true;
      await this.fetchAll();
      this.refreshing = false;
    },

    resetModalState() {
      this.errors = {};
      this.modalError = '';
    },
    applyServerErrors(e, fallback) {
      const errs = e.response?.data?.errors || {};
      this.errors = Object.fromEntries(
        Object.entries(errs).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value]),
      );
      this.modalError = e.response?.data?.message || fallback;
    },

    openCategoryModal(cat) {
      this.editingCategory = cat;
      this.categoryForm = cat
        ? { name: cat.name, description: cat.description || '', is_active: !!cat.is_active }
        : { name: '', description: '', is_active: true };
      this.resetModalState();
      this.categoryModal = true;
    },
    async saveCategory() {
      if (this.saving) return;
      this.saving = true;
      this.resetModalState();
      try {
        if (this.editingCategory) {
          await axios.put(`/api/categories/${this.editingCategory.id}`, this.categoryForm);
          showToast({ type: 'success', message: 'Catégorie mise à jour.' });
        } else {
          await axios.post('/api/categories', this.categoryForm);
          showToast({ type: 'success', message: 'Catégorie créée.' });
        }
        this.categoryModal = false;
        this.fetchAll();
      } catch (e) {
        this.applyServerErrors(e, "Impossible d'enregistrer la catégorie.");
      } finally {
        this.saving = false;
      }
    },

    openSupplierModal(supplier) {
      this.editingSupplier = supplier;
      this.supplierForm = supplier
        ? {
            name: supplier.name,
            contact_person: supplier.contact_person || '',
            email: supplier.email || '',
            phone: supplier.phone || '',
            is_active: !!supplier.is_active,
          }
        : { name: '', contact_person: '', email: '', phone: '', is_active: true };
      this.resetModalState();
      this.supplierModal = true;
    },
    async saveSupplier() {
      if (this.saving) return;
      this.saving = true;
      this.resetModalState();
      try {
        if (this.editingSupplier) {
          await axios.put(`/api/suppliers/${this.editingSupplier.id}`, this.supplierForm);
          showToast({ type: 'success', message: 'Fournisseur mis à jour.' });
        } else {
          await axios.post('/api/suppliers', this.supplierForm);
          showToast({ type: 'success', message: 'Fournisseur créé.' });
        }
        this.supplierModal = false;
        this.fetchAll();
      } catch (e) {
        this.applyServerErrors(e, "Impossible d'enregistrer le fournisseur.");
      } finally {
        this.saving = false;
      }
    },

    openLocationModal(location) {
      this.editingLocation = location;
      this.locationForm = location
        ? {
            name: location.name,
            type: location.type,
            building: location.building || '',
            floor: location.floor || '',
            is_active: !!location.is_active,
          }
        : { name: '', type: 'service', building: '', floor: '', is_active: true };
      this.resetModalState();
      this.locationModal = true;
    },
    async saveLocation() {
      if (this.saving) return;
      this.saving = true;
      this.resetModalState();
      try {
        if (this.editingLocation) {
          await axios.put(`/api/locations/${this.editingLocation.id}`, this.locationForm);
          showToast({ type: 'success', message: 'Lieu mis à jour.' });
        } else {
          await axios.post('/api/locations', this.locationForm);
          showToast({ type: 'success', message: 'Lieu créé.' });
        }
        this.locationModal = false;
        this.fetchAll();
      } catch (e) {
        this.applyServerErrors(e, "Impossible d'enregistrer le lieu.");
      } finally {
        this.saving = false;
      }
    },

    openDelete(kind, item) {
      this.deleteError = '';
      this.deleteTarget = { kind, item };
    },
    async confirmDelete() {
      if (!this.deleteTarget || this.deleting) return;
      this.deleting = true;
      this.deleteError = '';
      const { kind, item } = this.deleteTarget;
      const endpoint = { category: 'categories', supplier: 'suppliers', location: 'locations' }[kind];
      try {
        await axios.delete(`/api/${endpoint}/${item.id}`);
        showToast({ type: 'success', message: 'Référence supprimée.' });
        this.deleteTarget = null;
        this.fetchAll();
      } catch (e) {
        this.deleteError = e.response?.data?.message || 'Suppression impossible.';
      } finally {
        this.deleting = false;
      }
    },

    locationTypeLabel(type) {
      const map = { service: 'Service', bureau: 'Bureau', entrepot: 'Entrepôt', salle: 'Salle' };
      return map[type] || type;
    },
    formatDate(d) {
      if (!d) return '—';
      const date = new Date(d);
      if (Number.isNaN(date.getTime())) return '—';
      return date.toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
      });
    },
    formatTime(d) {
      if (!d) return '';
      const date = new Date(d);
      if (Number.isNaN(date.getTime())) return '';
      return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    },
  },
  mounted() {
    this.fetchAll();
  },
};
</script>

<style scoped>
.ref-row {
  transition: background-color var(--transition-fast);
}
.ref-row:last-child { border-bottom: 0 !important; }
.ref-row:hover { background: var(--surface-2); }
.ref-row .ref-actions {
  opacity: 0;
  transition: opacity var(--transition-fast);
}
.ref-row:hover .ref-actions,
.ref-row:focus-within .ref-actions { opacity: 1; }
.ref-del:hover {
  color: var(--danger);
  background: var(--danger-soft);
}
@media (hover: none) {
  .ref-row .ref-actions { opacity: 1; }
}
</style>
