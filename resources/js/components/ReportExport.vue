<template>
  <div>
    <div class="mb-8">
      <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Export de Rapports</h1>
      <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Générez et exportez les rapports de changements de matériel</p>
    </div>

    <div class="card-premium mb-6 overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10 flex items-center justify-between bg-gray-50/50 dark:bg-slate-900/50">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
          </svg>
          <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Filtres</span>
        </div>
      </div>
      <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
          <div>
            <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Du</label>
            <div class="relative">
              <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              <input type="date" v-model="filters.from_date"
                     class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-10 pr-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" />
            </div>
          </div>
          <div>
            <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Au</label>
            <div class="relative">
              <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              <input type="date" v-model="filters.to_date"
                     class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-10 pr-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" />
            </div>
          </div>
          <div>
            <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Type de matériel</label>
            <div class="relative">
              <select v-model="filters.equipment_type" @change="previewData()"
                      class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-3.5 pr-9 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition appearance-none">
                <option value="">Tous les types</option>
                <option v-for="type in types" :key="type" :value="type">{{ type }}</option>
              </select>
              <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
              </svg>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap gap-3">
          <button @click="exportReport('pdf')" :disabled="exporting"
                  class="btn-premium btn-primary-premium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
            </svg>
            PDF
          </button>
          <button @click="exportReport('excel')" :disabled="exporting"
                  class="btn-premium btn-primary-premium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Excel
          </button>
          <button @click="exportReport('csv')" :disabled="exporting"
                  class="btn-premium btn-primary-premium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            CSV
          </button>
        </div>
      </div>
    </div>

    <!-- Aperçu des données -->
    <div class="card-premium overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-100/80 dark:border-white/10 flex items-center justify-between bg-gray-50/50 dark:bg-slate-900/50">
        <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Aperçu des données</h2>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{{ previewDataList.length }} ligne(s)</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[860px]">
          <thead>
            <tr class="border-b border-gray-100 dark:border-white/10 bg-gray-50/80 dark:bg-slate-900/80">
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">ID</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nom</th>
              <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nombre</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Motif</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Technicien</th>
              <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-white/10">
            <tr v-if="previewLoading">
              <td colspan="8" class="py-8">
                <div class="space-y-4">
                  <div v-for="n in 4" :key="n" class="flex gap-6 px-4">
                    <div class="h-4 skeleton-premium w-8"></div>
                    <div class="h-4 skeleton-premium w-20"></div>
                    <div class="h-4 skeleton-premium w-32"></div>
                    <div class="h-4 skeleton-premium w-12"></div>
                    <div class="h-4 skeleton-premium flex-1"></div>
                    <div class="h-4 skeleton-premium w-28"></div>
                    <div class="h-4 skeleton-premium w-24"></div>
                    <div class="h-4 skeleton-premium w-20"></div>
                  </div>
                </div>
              </td>
            </tr>
            <tr v-else-if="previewDataList.length === 0">
              <td colspan="8" class="py-12">
                <div class="flex flex-col items-center justify-center text-center">
                  <svg class="w-12 h-12 text-gray-300 dark:text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                  </svg>
                  <p class="text-sm font-medium text-gray-400 dark:text-gray-500">Aucune donnée pour cette période</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Modifiez les filtres pour afficher des résultats</p>
                </div>
              </td>
            </tr>
            <tr v-for="item in previewDataList" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
              <td class="px-4 py-3 font-mono text-xs text-gray-500 dark:text-gray-400">{{ item.id }}</td>
              <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200">{{ item.equipment_type }}</td>
              <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200">{{ item.equipment_name }}</td>
              <td class="px-4 py-3 text-center">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-gray-100 dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300">{{ item.quantity || 1 }}</span>
              </td>
              <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 max-w-[140px] truncate" :title="item.replacement_reason">{{ item.replacement_reason }}</td>
              <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ formatDate(item.change_date) }}</td>
              <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200">{{ item.changed_by }}</td>
              <td class="px-4 py-3 text-center">
                <span :class="statusBadge(item.status)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold">
                  <span class="w-1.5 h-1.5 rounded-full" :class="statusDot(item.status)"></span>
                  {{ statusLabel(item.status) }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import { showToast } from '../stores/toast';

export default {
  name: 'ReportExport',

  data() {
    return {
      types: ['clavier', 'souris', 'écran', 'imprimante', 'connecteurs', 'casque', 'autre'],
      filters: {
        from_date: '',
        to_date: '',
        equipment_type: '',
      },
      previewDataList: [],
      previewLoading: false,
      exporting: false,
    };
  },

  watch: {
    'filters.from_date'() { this.previewData(); },
    'filters.to_date'() { this.previewData(); },
  },

  created() {
    this.previewData();
  },

  methods: {
    async previewData() {
      this.previewLoading = true;
      try {
        const params = new URLSearchParams();
        if (this.filters.from_date) params.append('from_date', this.filters.from_date);
        if (this.filters.to_date) params.append('to_date', this.filters.to_date);
        if (this.filters.equipment_type) params.append('equipment_type', this.filters.equipment_type);
        params.append('per_page', '50');

        const res = await axios.get('/api/equipment-changes?' + params.toString());
        this.previewDataList = res.data.data.data;
      } catch (error) {
        showToast({ type: 'error', message: 'Erreur lors du chargement des données.' });
      } finally {
        this.previewLoading = false;
      }
    },

    async exportReport(format) {
      this.exporting = true;
      try {
        const params = new URLSearchParams();
        if (this.filters.from_date) params.append('from_date', this.filters.from_date);
        if (this.filters.to_date) params.append('to_date', this.filters.to_date);
        if (this.filters.equipment_type) params.append('equipment_type', this.filters.equipment_type);

        const response = await axios.get(`/api/reports/export/${format}?${params.toString()}`, {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        const ext = format === 'excel' ? 'xlsx' : format;
        link.setAttribute('download', `rapport-changements.${ext}`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);

        showToast({ type: 'success', message: `Rapport exporté au format ${format.toUpperCase()} avec succès.` });
      } catch (error) {
        showToast({ type: 'error', message: 'Erreur lors de l\'export.' });
      } finally {
        this.exporting = false;
      }
    },

    formatDate(date) {
      if (!date) return '-';
      const d = new Date(date);
      return d.toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
      });
    },

    statusBadge(status) {
      // Sobre : pastille neutre, le point porte le sens.
      const badges = {
        pending: 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300',
        approved: 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300',
        rejected: 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300',
      };
      return badges[status] || 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300';
    },

    statusDot(status) {
      const dots = {
        pending: 'bg-orange-500',
        approved: 'bg-green-500',
        rejected: 'bg-red-500',
      };
      return dots[status] || 'bg-gray-500';
    },

    statusLabel(status) {
      const labels = { pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté' };
      return labels[status] || status;
    },
  },
};
</script>
