<template>
  <div class="report-export">
    <!-- Filtres -->
    <section class="report-block" aria-label="Filtres du rapport">
      <div class="report-block-head">
        <span class="report-block-icon" aria-hidden="true">
          <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
          </svg>
        </span>
        <div class="min-w-0">
          <h2 class="report-block-title">Période &amp; périmètre</h2>
          <p class="report-block-sub">Les filtres s'appliquent à l'aperçu et à tous les exports.</p>
        </div>
      </div>

      <div class="report-filters">
        <BaseDatePicker v-model="filters.from_date" label="Du" />
        <BaseDatePicker v-model="filters.to_date" label="Au" />
        <BaseSelect
          v-model="filters.equipment_type"
          label="Type de matériel"
          :options="typeOptions"
          placeholder="Tous les types"
        />
        <div class="flex items-end">
          <BaseButton
            variant="secondary"
            class="w-full"
            title="Réinitialiser les filtres"
            @click="resetFilters"
          >
            <svg fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
            Réinitialiser
          </BaseButton>
        </div>
      </div>
    </section>

    <!-- Formats d'export -->
    <section class="export-grid" aria-label="Formats d'export">
      <article v-for="fmt in exportFormats" :key="fmt.key" class="export-tile">
        <span class="export-icon" :style="{ background: fmt.bg, color: fmt.color }" aria-hidden="true">
          <svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" :d="fmt.icon" />
          </svg>
        </span>
        <div class="min-w-0">
          <h3 class="export-title">{{ fmt.label }}</h3>
          <p class="export-desc">{{ fmt.desc }}</p>
        </div>
        <BaseButton
          :variant="fmt.key === 'pdf' ? 'primary' : 'secondary'"
          size="sm"
          class="w-full"
          :loading="exportingFormat === fmt.key"
          :disabled="!!exportingFormat && exportingFormat !== fmt.key"
          @click="exportReport(fmt.key)"
        >
          {{ exportingFormat === fmt.key ? 'Export…' : 'Télécharger' }}
        </BaseButton>
      </article>
    </section>

    <!-- Aperçu des données -->
    <section class="report-preview" aria-label="Aperçu des données">
      <header class="preview-head">
        <div class="min-w-0">
          <h2 class="report-block-title">Aperçu des données</h2>
          <p class="report-block-sub">Les 50 derniers changements correspondant aux filtres.</p>
        </div>
        <BaseBadge variant="brand" dot>
          {{ previewDataList.length }} ligne{{ previewDataList.length > 1 ? 's' : '' }}
        </BaseBadge>
      </header>

      <div class="overflow-x-auto">
        <table class="table-modern min-w-[860px]">
          <thead>
            <tr>
              <th>ID</th>
              <th>Type</th>
              <th>Nom</th>
              <th style="text-align:center">Nombre</th>
              <th>Motif</th>
              <th>Date</th>
              <th>Technicien</th>
              <th style="text-align:center">Statut</th>
            </tr>
          </thead>
          <tbody>
            <template v-if="previewLoading">
              <tr v-for="n in 5" :key="'sk' + n">
                <td v-for="c in 8" :key="c">
                  <BaseSkeleton :width="skeletonWidths[(n + c) % skeletonWidths.length]" height="12px" />
                </td>
              </tr>
            </template>

            <tr v-else-if="!previewDataList.length">
              <td colspan="8" class="!py-0">
                <BaseEmptyState
                  title="Aucune donnée pour cette période"
                  description="Modifiez la période ou le type de matériel pour afficher des résultats."
                >
                  <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                  </template>
                  <template #action>
                    <BaseButton variant="secondary" size="sm" @click="resetFilters">Réinitialiser les filtres</BaseButton>
                  </template>
                </BaseEmptyState>
              </td>
            </tr>

            <tr v-for="item in previewDataList" :key="item.id">
              <td class="font-mono text-xs whitespace-nowrap" style="color: var(--ink-3)">{{ item.id }}</td>
              <td class="whitespace-nowrap" style="color: var(--ink)">{{ item.equipment_type || '—' }}</td>
              <td>
                <span class="truncate font-medium" style="color: var(--ink)">{{ item.equipment_name || '—' }}</span>
              </td>
              <td style="text-align:center">
                <span class="qty-chip">{{ item.quantity || 1 }}</span>
              </td>
              <td class="max-w-[180px] truncate" style="color: var(--ink-2)" :title="item.replacement_reason">
                {{ item.replacement_reason || '—' }}
              </td>
              <td class="whitespace-nowrap" style="color: var(--ink-2)">{{ formatDate(item.change_date) }}</td>
              <td style="color: var(--ink)">{{ item.changed_by || '—' }}</td>
              <td style="text-align:center">
                <BaseBadge :variant="statusVariant(item.status)" dot>
                  {{ statusLabel(item.status) }}
                </BaseBadge>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script>
import axios from 'axios';
import { showToast } from '../stores/toast';
import BaseDatePicker from './ui/BaseDatePicker.vue';
import BaseSelect from './ui/BaseSelect.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseBadge from './ui/BaseBadge.vue';
import BaseSkeleton from './ui/BaseSkeleton.vue';
import BaseEmptyState from './ui/BaseEmptyState.vue';

export default {
  name: 'ReportExport',
  components: { BaseDatePicker, BaseSelect, BaseButton, BaseBadge, BaseSkeleton, BaseEmptyState },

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
      exportingFormat: '',
      skeletonWidths: ['38%', '72%', '58%', '44%', '80%', '52%', '66%', '40%'],
      exportFormats: [
        {
          key: 'pdf',
          label: 'Rapport PDF',
          desc: 'Document prêt à imprimer ou à archiver.',
          bg: 'var(--danger-soft)',
          color: 'var(--danger)',
          icon: 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z',
        },
        {
          key: 'excel',
          label: 'Classeur Excel',
          desc: 'Tableau structuré pour vos analyses.',
          bg: 'var(--success-soft)',
          color: 'var(--success)',
          icon: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        },
        {
          key: 'csv',
          label: 'Fichier CSV',
          desc: 'Données brutes compatibles avec tout outil.',
          bg: 'var(--info-soft)',
          color: 'var(--info)',
          icon: 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        },
      ],
    };
  },

  computed: {
    typeOptions() {
      return [
        { value: '', label: 'Tous les types' },
        ...this.types.map(t => ({ value: t, label: t })),
      ];
    },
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

    resetFilters() {
      this.filters.from_date = '';
      this.filters.to_date = '';
      this.filters.equipment_type = '';
      this.previewData();
    },

    async exportReport(format) {
      if (this.exportingFormat) return;
      this.exportingFormat = format;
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
        this.exportingFormat = '';
      }
    },

    formatDate(date) {
      if (!date) return '—';
      const d = new Date(date);
      if (Number.isNaN(d.getTime())) return '—';
      return d.toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
      });
    },

    statusVariant(status) {
      const variants = { pending: 'warning', approved: 'success', rejected: 'danger' };
      return variants[status] || 'neutral';
    },

    statusLabel(status) {
      const labels = { pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté' };
      return labels[status] || status || '—';
    },
  },
};
</script>

<style scoped>
.report-export { display: flex; flex-direction: column; gap: 16px; min-width: 0; }

.report-block {
  border: 1px solid var(--line);
  border-radius: var(--radius-panel);
  background: var(--surface-2);
  padding: 14px 16px 16px;
}
.report-block-head { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
.report-block-icon {
  width: 30px;
  height: 30px;
  border-radius: 9px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--surface);
  border: 1px solid var(--line);
  color: var(--ink-2);
}
.report-block-icon svg { width: 15px; height: 15px; }
.report-block-title { margin: 0; font-size: 13px; font-weight: 650; color: var(--ink); }
.report-block-sub { margin: 2px 0 0; font-size: 11.5px; color: var(--ink-3); }

.report-filters {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr));
  gap: 12px;
  align-items: end;
}

.export-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
  gap: 12px;
}
.export-tile {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: var(--radius-panel);
  background: var(--surface);
  min-width: 0;
  transition: border-color var(--transition-base), box-shadow var(--transition-base), transform var(--transition-base);
}
.export-tile:hover {
  border-color: var(--line-strong);
  box-shadow: var(--shadow-card);
  transform: translateY(-1px);
}
.export-icon {
  width: 38px;
  height: 38px;
  border-radius: 11px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.export-icon svg { width: 19px; height: 19px; }
.export-title { margin: 0; font-size: 13px; font-weight: 650; color: var(--ink); }
.export-desc { margin: 3px 0 0; font-size: 11.5px; line-height: 1.45; color: var(--ink-3); }
.export-tile > .btn { margin-top: auto; }

.report-preview {
  border: 1px solid var(--line);
  border-radius: var(--radius-panel);
  overflow: hidden;
  background: var(--surface);
}
.preview-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 14px;
  border-bottom: 1px solid var(--line);
  background: var(--surface-2);
}
.qty-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 26px;
  height: 24px;
  padding: 0 7px;
  border-radius: 7px;
  background: var(--surface-3);
  color: var(--ink-2);
  font-size: 12px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
</style>
