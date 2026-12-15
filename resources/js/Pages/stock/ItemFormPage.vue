<template>
  <Head><title>{{ isEdit ? 'Modifier' : 'Nouvelle' }} entrée — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <template #header>
      <button
        @click="$inertia.visit('/stock/items')"
        class="icon-btn"
        title="Retour aux équipements"
        aria-label="Retour aux équipements"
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
          <p class="dash-overline">Opérations · Stock</p>
          <h1 class="dash-title">{{ isEdit ? "Modifier l'équipement" : 'Nouvelle entrée' }}</h1>
          <p class="dash-subtitle">
            {{ isEdit
              ? 'Mettez à jour les informations de cet équipement du patrimoine.'
              : 'Enregistrez un nouvel équipement et définissez son classement dans le parc.' }}
          </p>
        </div>
        <div class="dash-head-actions">
          <Link href="/stock/items" class="btn btn-secondary btn-sm">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5m7-7l-7 7 7 7" />
            </svg>
            Retour aux équipements
          </Link>
        </div>
      </header>

      <BaseAlert
        v-if="formError"
        variant="danger"
        title="Enregistrement impossible."
      >
        {{ formError }}
      </BaseAlert>

      <!-- Formulaire -->
      <form @submit.prevent="submit" novalidate class="flex flex-col gap-4">
        <!-- Identification -->
        <section class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Identification</h2>
              <p class="dash-panel-sub">Références uniques et descriptif de l'équipement.</p>
            </div>
            <span class="dash-chip">Section 1 / 4</span>
          </header>
          <div class="dash-panel-body grid grid-cols-1 sm:grid-cols-2 gap-4">
            <BaseInput
              v-model="form.item_code"
              label="Code interne"
              placeholder="Optionnel — ex : INF-001"
              :error="errors.item_code"
              autocomplete="off"
            />
            <BaseInput
              v-model="form.serial_number"
              label="N° de série"
              placeholder="Optionnel — ex : SN-2026-0001"
              :error="errors.serial_number"
              autocomplete="off"
            />
            <div class="sm:col-span-2">
              <BaseInput
                v-model="form.name"
                label="Nom de l'équipement *"
                placeholder="Ex : Clavier Logitech K120"
                :error="errors.name"
                required
                autocomplete="off"
              />
            </div>
            <BaseInput
              v-model="form.brand"
              label="Marque"
              placeholder="Ex : Logitech"
              :error="errors.brand"
              autocomplete="off"
            />
            <BaseInput
              v-model="form.model"
              label="Modèle"
              placeholder="Ex : K120"
              :error="errors.model"
              autocomplete="off"
            />
          </div>
        </section>

        <!-- Classement & origine -->
        <section class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Classement & origine</h2>
              <p class="dash-panel-sub">Catégorie, fournisseur et localisation de l'équipement.</p>
            </div>
            <span class="dash-chip">Section 2 / 4</span>
          </header>
          <div class="dash-panel-body grid grid-cols-1 sm:grid-cols-2 gap-4">
            <BaseSelect
              v-model="form.category_id"
              label="Catégorie *"
              :options="categories.map(c => ({ value: c.id, label: c.name }))"
              placeholder="Sélectionner une catégorie"
              :error="errors.category_id"
            />
            <BaseSelect
              v-model="form.supplier_id"
              label="Fournisseur"
              :options="suppliers.map(s => ({ value: s.id, label: s.name }))"
              placeholder="Non renseigné"
              :error="errors.supplier_id"
            />
            <div class="sm:col-span-2">
              <BaseSelect
                v-model="form.location_id"
                label="Lieu de stockage"
                :options="locations.map(l => ({ value: l.id, label: l.name }))"
                placeholder="Non renseigné"
                :error="errors.location_id"
              />
            </div>
          </div>
        </section>

        <!-- Stock & entrée -->
        <section class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Stock & entrée</h2>
              <p class="dash-panel-sub">Quantité initiale en stock et date d'entrée dans le parc.</p>
            </div>
            <span class="dash-chip">Section 3 / 4</span>
          </header>
          <div class="dash-panel-body grid grid-cols-1 sm:grid-cols-2 gap-4">
            <BaseInput
              label="Nombre d'unités"
              type="number"
              min="1"
              step="1"
              :model-value="form.quantity"
              :error="errors.quantity"
              hint="Quantité disponible en stock à la création."
              @update:model-value="form.quantity = $event === '' ? '' : Number($event)"
            />
            <BaseDatePicker
              v-model="form.purchase_date"
              label="Date d'entrée"
              :error="errors.purchase_date"
            />
          </div>
        </section>

        <!-- Notes -->
        <section class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Notes</h2>
              <p class="dash-panel-sub">Informations complémentaires (état, accessoires, observations…).</p>
            </div>
            <span class="dash-chip">Section 4 / 4</span>
          </header>
          <div class="dash-panel-body">
            <BaseTextarea
              v-model="form.notes"
              label="Observations"
              placeholder="Ajoutez une note facultative…"
              :rows="4"
              :error="errors.notes"
            />
          </div>
        </section>

        <!-- Actions -->
        <div class="card flex flex-wrap items-center justify-between gap-3 px-5 py-4">
          <p class="text-xs m-0" style="color: var(--ink-3)">
            Les champs marqués d'un astérisque (*) sont obligatoires.
          </p>
          <div class="flex flex-wrap items-center gap-2">
            <Link href="/stock/items" class="btn btn-secondary">Annuler</Link>
            <BaseButton type="submit" variant="primary" :loading="saving">
              <svg v-if="!saving" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
              {{ saving ? 'Enregistrement…' : isEdit ? 'Mettre à jour' : "Créer l'entrée" }}
            </BaseButton>
          </div>
        </div>
      </form>
    </div>
    <ToastNotification />
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import ToastNotification from '../../components/ToastNotification.vue';
import BaseInput from '../../components/ui/BaseInput.vue';
import BaseSelect from '../../components/ui/BaseSelect.vue';
import BaseTextarea from '../../components/ui/BaseTextarea.vue';
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseAlert from '../../components/ui/BaseAlert.vue';
import { showToast } from '../../stores/toast';

export default {
  components: {
    AppLayout, ToastNotification, Link,
    BaseInput, BaseSelect, BaseTextarea, BaseDatePicker, BaseButton, BaseAlert,
  },
  props: ['item'],
  data() {
    return {
      categories: [],
      suppliers: [],
      locations: [],
      form: {
        item_code: '', serial_number: '', name: '', brand: '', model: '',
        category_id: '', supplier_id: '', location_id: '',
        purchase_date: '',
        quantity: 1,
        notes: '',
      },
      errors: {},
      formError: '',
      saving: false,
    };
  },
  computed: {
    isEdit() { return !!this.item; },
  },
  methods: {
    async fetchRefs() {
      try {
        const [cat, sup, loc] = await Promise.all([
          axios.get('/api/categories?active_only=1'),
          axios.get('/api/suppliers?active_only=1'),
          axios.get('/api/locations?active_only=1'),
        ]);
        this.categories = cat.data.data;
        this.suppliers = sup.data.data;
        this.locations = loc.data.data;
      } catch {
        showToast({ type: 'error', message: 'Erreur de chargement des références.' });
      }
    },
    async submit() {
      if (this.saving) return;
      this.errors = {};
      this.formError = '';
      this.saving = true;
      try {
        if (this.isEdit) {
          await axios.put(`/api/items/${this.item.id}`, this.form);
          showToast({ type: 'success', message: 'Équipement mis à jour.' });
        } else {
          await axios.post('/api/items', this.form);
          showToast({ type: 'success', message: 'Équipement créé.' });
        }
        this.$inertia.visit('/stock/items');
      } catch (e) {
        if (e.response?.status === 422 && e.response?.data?.errors) {
          const flat = {};
          Object.entries(e.response.data.errors).forEach(([key, messages]) => {
            flat[key] = Array.isArray(messages) ? messages[0] : String(messages);
          });
          this.errors = flat;
        }
        const msg = e.response?.data?.message || "Erreur lors de l'enregistrement.";
        this.formError = msg;
        showToast({ type: 'error', message: msg });
      } finally {
        this.saving = false;
      }
    },
  },
  mounted() {
    this.fetchRefs();
    if (this.isEdit && this.item) {
      this.form = {
        item_code: this.item.item_code || '',
        serial_number: this.item.serial_number || '',
        name: this.item.name || '',
        brand: this.item.brand || '',
        model: this.item.model || '',
        category_id: this.item.category_id || '',
        supplier_id: this.item.supplier_id || '',
        location_id: this.item.location_id || '',
        purchase_date: this.item.purchase_date || '',
        quantity: this.item.quantity || 1,
        notes: this.item.notes || '',
      };
    }
  },
};
</script>
