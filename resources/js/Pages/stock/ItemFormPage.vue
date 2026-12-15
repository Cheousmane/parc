<template>
  <Head><title>{{ isEdit ? 'Modifier' : 'Nouvelle' }} entrée — Stock</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/stock/items')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500" title="Retour aux équipements" aria-label="Retour aux équipements">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>
    <template #actions>
      <Link v-if="isEdit" href="/stock/items" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-700 text-white text-[13px] font-semibold hover:bg-blue-800 transition shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Voir le stock</Link>
    </template>

    <div class="w-full min-w-0">
      <div class="card-premium overflow-hidden">
        <form @submit.prevent="submit" class="p-6 sm:p-8 space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Code interne</label>
              <input v-model="form.item_code" placeholder="Optionnel" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">N° de série</label>
              <input v-model="form.serial_number" placeholder="Optionnel" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Nom *</label>
            <input v-model="form.name" required placeholder="Ex: Clavier Logitech K120" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Catégorie *</label>
              <select v-model="form.category_id" required class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200">
                <option value="">Sélectionner...</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Fournisseur</label>
              <select v-model="form.supplier_id" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200">
                <option value="">—</option>
                <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Marque</label>
              <input v-model="form.brand" placeholder="Ex: Logitech" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Modèle</label>
              <input v-model="form.model" placeholder="Ex: K120" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Lieu</label>
            <select v-model="form.location_id" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200">
              <option value="">—</option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
            </select>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Nombre</label>
              <input type="number" v-model.number="form.quantity" min="1" value="1" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Date d'entrée</label>
              <input type="date" v-model="form.purchase_date" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1.5">Notes</label>
            <textarea v-model="form.notes" rows="3" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200 resize-none"></textarea>
          </div>
          <div class="flex justify-end gap-3 pt-5 border-t border-gray-100 dark:border-white/10">
            <Link href="/stock/items" class="btn-premium btn-secondary-premium">Annuler</Link>
            <button type="submit" class="btn-premium btn-primary-premium" :disabled="saving">
              <span v-if="saving" class="flex items-center gap-2">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                Enregistrement...
              </span>
              <span v-else>{{ isEdit ? 'Mettre à jour' : "Créer l'entrée" }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
    <ToastNotification />
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import ToastNotification from '../../components/ToastNotification.vue';
import { showToast } from '../../stores/toast';

export default {
  components: { AppLayout, ToastNotification, Link },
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
      } catch { showToast({ type: 'error', message: 'Erreur de chargement des références.' }); }
    },
    async submit() {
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
        const msg = e.response?.data?.message || 'Erreur lors de l\'enregistrement.';
        showToast({ type: 'error', message: msg });
      } finally { this.saving = false; }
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
