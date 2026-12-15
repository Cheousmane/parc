<template>
  <form @submit.prevent="submitForm" class="flex flex-col gap-4" novalidate>
    <BaseAlert v-if="formError" variant="danger" title="Enregistrement impossible.">
      {{ formError }}
    </BaseAlert>

    <!-- Section 1 : matériel -->
    <section class="card dash-panel">
      <header class="dash-panel-head">
        <div>
          <h2 class="dash-panel-title">Informations sur le matériel</h2>
          <p class="dash-panel-sub">Identifiez l'équipement concerné par le changement.</p>
        </div>
        <span class="dash-chip">Section 1 / 2</span>
      </header>

      <div class="dash-panel-body grid grid-cols-1 sm:grid-cols-2 gap-4">
        <BaseSelect
          v-model="form.equipment_type"
          label="Type d'équipement *"
          :options="typeOptions"
          placeholder="Sélectionner un type"
          :error="form.equipment_type === 'autre' ? '' : fieldError('equipment_type')"
        />

        <BaseInput
          v-if="form.equipment_type === 'autre'"
          v-model="customType"
          label="Précisez le type *"
          placeholder="Ex : station d'accueil"
          :error="fieldError('equipment_type')"
        />

        <BaseInput
          v-model="form.equipment_name"
          label="Nom du matériel *"
          placeholder="Ex : Clavier Logitech MX Keys"
          :error="fieldError('equipment_name')"
          autocomplete="off"
        />

        <BaseInput
          label="Nombre *"
          type="number"
          min="1"
          step="1"
          placeholder="1"
          :model-value="form.quantity"
          :error="fieldError('quantity')"
          hint="Quantité concernée (entier positif)."
          @update:model-value="form.quantity = $event === '' ? '' : Number($event)"
        />

        <div class="sm:col-span-2">
          <p class="field-label">
            Photo du matériel
            <span class="muted">(facultatif)</span>
          </p>
          <div
            class="dropzone"
            :class="{ 'dropzone-active': dragActive, 'dropzone-error': !!fieldError('photo') }"
            @dragenter.prevent="dragActive = true"
            @dragover.prevent="dragActive = true"
            @dragleave.prevent="onDragLeave"
            @drop.prevent="onDrop"
            @click="triggerPhotoInput"
            @keydown.enter.prevent="triggerPhotoInput"
            @keydown.space.prevent="triggerPhotoInput"
            tabindex="0"
            role="button"
            aria-label="Ajouter une photo du matériel"
          >
            <input ref="photoInput" type="file" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" class="sr-only" @change="onPhotoSelected" />
            <div v-if="!photoPreview" class="dropzone-empty">
              <div class="dropzone-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
              </div>
              <div>
                <p class="dropzone-main"><span class="dropzone-link">Glissez-déposez</span> une image ou parcourez</p>
                <p class="dropzone-sub">JPEG, PNG, GIF ou WebP — 5 Mo max.</p>
              </div>
            </div>
            <div v-else class="dropzone-preview">
              <img :src="photoPreview" alt="Aperçu du matériel" class="preview-img" />
              <div class="preview-meta">
                <p class="preview-name" :title="photoFileName">{{ photoFileName }}</p>
                <p class="preview-size">{{ photoFileSize }}</p>
                <div class="preview-actions">
                  <button type="button" class="link-action" @click.stop="triggerPhotoInput">Remplacer</button>
                  <span class="preview-sep">·</span>
                  <button type="button" class="link-action link-action-danger" @click.stop="removePhoto">Supprimer</button>
                </div>
              </div>
            </div>
          </div>
          <p v-if="fieldError('photo')" class="field-error">{{ fieldError('photo') }}</p>
        </div>
      </div>
    </section>

    <!-- Section 2 : intervention -->
    <section class="card dash-panel">
      <header class="dash-panel-head">
        <div>
          <h2 class="dash-panel-title">Informations sur l'intervention</h2>
          <p class="dash-panel-sub">Précisez le contexte du remplacement et sa traçabilité.</p>
        </div>
        <span class="dash-chip">Section 2 / 2</span>
      </header>

      <div class="dash-panel-body grid grid-cols-1 sm:grid-cols-2 gap-4">
        <BaseInput
          label="Technicien responsable"
          :model-value="displayTechnician"
          disabled
          hint="Renseigné automatiquement à partir du compte connecté."
        />

        <BaseInput
          v-model="form.change_date"
          label="Date et heure *"
          type="datetime-local"
          :error="fieldError('change_date')"
        />

        <BaseInput
          v-model="form.location"
          label="Lieu / Bureau"
          placeholder="Ex : Bureau 204, salle serveur"
          :error="fieldError('location')"
          autocomplete="off"
        />

        <BaseSelect
          v-model="replacementReasonTemp"
          label="Motif du remplacement *"
          :options="reasonOptions"
          placeholder="Sélectionner un motif"
          :error="replacementReasonTemp === 'autre' ? '' : fieldError('replacement_reason')"
        />

        <div v-if="replacementReasonTemp === 'autre'" class="sm:col-span-2">
          <BaseTextarea
            v-model="form.replacement_reason"
            label="Précisez le motif *"
            placeholder="Décrivez le motif du remplacement…"
            :rows="3"
            :error="fieldError('replacement_reason')"
          />
        </div>

        <div class="sm:col-span-2">
          <BaseTextarea
            v-model="form.notes"
            label="Notes"
            placeholder="Observations complémentaires…"
            :rows="3"
            :error="fieldError('notes')"
            hint="Facultatif."
          />
        </div>
      </div>
    </section>

    <!-- Actions -->
    <div class="card flex flex-wrap items-center justify-between gap-3 px-5 py-4">
      <p class="text-xs m-0" style="color: var(--ink-3)">
        Les champs marqués d'un astérisque (*) sont obligatoires.
      </p>
      <div class="flex flex-wrap items-center gap-2">
        <BaseButton variant="secondary" :disabled="loading" @click="handleCancel">
          {{ isEditing ? 'Fermer' : 'Annuler' }}
        </BaseButton>
        <BaseButton type="submit" variant="primary" :loading="loading">
          <svg v-if="!loading" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
          </svg>
          {{ loading ? 'Enregistrement…' : (isEditing ? 'Mettre à jour' : 'Soumettre') }}
        </BaseButton>
      </div>
    </div>
  </form>
</template>

<script>
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { showToast } from '../stores/toast';
import BaseInput from './ui/BaseInput.vue';
import BaseSelect from './ui/BaseSelect.vue';
import BaseTextarea from './ui/BaseTextarea.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseAlert from './ui/BaseAlert.vue';

export default {
  name: 'EquipmentChangeForm',
  components: { BaseInput, BaseSelect, BaseTextarea, BaseButton, BaseAlert },
  props: { change: { type: Object, default: null } },
  emits: ['close'],
  data() {
    return {
      types: ['clavier', 'souris', 'écran', 'imprimante', 'connecteurs', 'casque', 'autre'],
      reasons: ['défaut', 'usure', 'besoin nouveau', 'autre'],
      reasonLabels: { 'défaut': 'Défaut', 'usure': 'Usure', 'besoin nouveau': 'Besoin nouveau', 'autre': 'Autre' },
      replacementReasonTemp: '',
      customType: '',
      photoPreview: null,
      photoFile: null,
      photoRemoved: false,
      dragActive: false,
      form: {
        equipment_type: '',
        equipment_name: '',
        quantity: 1,
        replacement_reason: '',
        change_date: '',
        changed_by: '',
        location: '',
        notes: '',
      },
      errors: {},
      formError: '',
      loading: false,
      initialSnapshot: '',
    };
  },
  computed: {
    isEditing() { return !!this.change; },
    typeOptions() {
      return this.types.map(t => ({ value: t, label: t.charAt(0).toUpperCase() + t.slice(1) }));
    },
    reasonOptions() {
      return this.reasons.map(r => ({ value: r, label: this.reasonLabels[r] || (r.charAt(0).toUpperCase() + r.slice(1)) }));
    },
    displayTechnician() { return this.$page?.props?.auth?.user || 'Technicien'; },
    photoFileName() {
      if (this.photoFile) return this.photoFile.name;
      if (this.photoPreview && this.isEditing && !this.photoRemoved) return 'Photo actuelle';
      return 'Image sélectionnée';
    },
    photoFileSize() {
      if (this.photoFile) return this.formatBytes(this.photoFile.size);
      return this.photoPreview ? 'Fichier existant' : '';
    },
    isDirty() { return this.snapshot() !== this.initialSnapshot; },
  },
  watch: {
    replacementReasonTemp(val) {
      if (val && val !== 'autre') this.form.replacement_reason = val;
      else if (val === 'autre') this.form.replacement_reason = '';
    },
  },
  created() {
    if (this.change) {
      const { equipment_type, equipment_name, quantity, replacement_reason, change_date, changed_by, location, notes, brand, model, serial_number } = this.change;
      this.form = { equipment_type, equipment_name, quantity: quantity ?? 1, replacement_reason, change_date, changed_by, location, notes, brand, model, serial_number };
      if (this.form.change_date) this.form.change_date = this.formatDateForInput(this.form.change_date);
      if (this.reasons.includes(this.form.replacement_reason)) this.replacementReasonTemp = this.form.replacement_reason;
      else if (this.form.replacement_reason) {
        // custom reason (not in predefined list) -> show as "autre"
        this.replacementReasonTemp = 'autre';
      }
      if (this.change.photo_url) this.photoPreview = this.change.photo_url;
      // if type is not in list, treat as custom
      if (this.form.equipment_type && !this.types.includes(this.form.equipment_type)) {
        this.customType = this.form.equipment_type;
        this.form.equipment_type = 'autre';
      }
    }
    const userName = this.$page?.props?.auth?.user;
    if (userName) this.form.changed_by = userName;
    this.$nextTick(() => { this.initialSnapshot = this.snapshot(); });
  },
  methods: {
    fieldError(key) {
      const value = this.errors?.[key];
      if (!value) return '';
      return Array.isArray(value) ? (value[0] || '') : String(value);
    },
    snapshot() {
      return JSON.stringify({
        ...this.form,
        replacementReasonTemp: this.replacementReasonTemp,
        customType: this.customType,
        hasFile: !!this.photoFile,
        photoRemoved: this.photoRemoved,
      });
    },
    goBack() { router.visit('/changements'); },
    formatDateForInput(date) {
      if (!date) return '';
      const d = new Date(date);
      if (Number.isNaN(d.getTime())) return '';
      const pad = (n) => String(n).padStart(2, '0');
      return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    },
    formatBytes(bytes) {
      if (!bytes && bytes !== 0) return '';
      if (bytes < 1024) return bytes + ' o';
      if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' Ko';
      return (bytes / 1048576).toFixed(2) + ' Mo';
    },
    triggerPhotoInput() { this.$refs.photoInput?.click(); },
    onDragLeave(e) { if (!e.currentTarget.contains(e.relatedTarget)) this.dragActive = false; },
    onDrop(e) {
      this.dragActive = false;
      const file = e.dataTransfer?.files?.[0];
      if (file) this.handlePhotoFile(file);
    },
    onPhotoSelected(event) {
      const file = event.target.files[0];
      if (!file) return;
      this.handlePhotoFile(file);
    },
    handlePhotoFile(file) {
      const allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
      if (!allowed.includes(file.type)) {
        this.errors = { ...this.errors, photo: ['Format non accepté. Utilisez JPEG, PNG, GIF ou WebP.'] };
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        this.errors = { ...this.errors, photo: ['La photo ne doit pas dépasser 5 Mo.'] };
        return;
      }
      const next = { ...this.errors }; delete next.photo; this.errors = next;
      this.photoFile = file;
      this.photoRemoved = false;
      const reader = new FileReader();
      reader.onload = (e) => { this.photoPreview = e.target.result; };
      reader.readAsDataURL(file);
    },
    removePhoto() {
      this.photoFile = null;
      this.photoPreview = null;
      this.photoRemoved = true;
      if (this.$refs.photoInput) this.$refs.photoInput.value = '';
      const next = { ...this.errors }; delete next.photo; this.errors = next;
    },
    handleCancel() {
      if (this.loading) return;
      if (this.isDirty && !window.confirm('Des modifications ne sont pas enregistrées. Voulez-vous vraiment quitter ?')) return;
      if (this.isEditing) this.$emit('close'); else this.goBack();
    },
    validateClient() {
      const e = {};
      const type = this.form.equipment_type === 'autre' ? this.customType.trim() : this.form.equipment_type;
      if (!type) e.equipment_type = ["Le type d'équipement est requis."];
      if (!String(this.form.equipment_name || '').trim()) e.equipment_name = ['Le nom du matériel est requis.'];
      const q = Number(this.form.quantity);
      if (!Number.isInteger(q) || q < 1) e.quantity = ['Le nombre doit être un entier supérieur ou égal à 1.'];
      if (!this.form.change_date) e.change_date = ["La date et l'heure sont requises."];
      const reason = this.replacementReasonTemp === 'autre' ? String(this.form.replacement_reason || '').trim() : this.replacementReasonTemp;
      if (!reason) e.replacement_reason = ['Le motif du remplacement est requis.'];
      this.errors = e;
      return Object.keys(e).length === 0;
    },
    buildFormData() {
      const data = new FormData();
      const payload = { ...this.form };
      if (payload.equipment_type === 'autre' && this.customType.trim()) payload.equipment_type = this.customType.trim();
      Object.entries(payload).forEach(([key, val]) => {
        if (val !== null && val !== undefined) data.append(key, val);
      });
      if (this.photoFile) data.append('photo', this.photoFile);
      return data;
    },
    async submitForm() {
      if (this.loading) return;
      this.errors = {};
      this.formError = '';
      if (!this.validateClient()) {
        this.formError = 'Veuillez corriger les erreurs signalées dans le formulaire.';
        showToast({ type: 'error', message: 'Veuillez corriger les erreurs du formulaire.' });
        return;
      }
      this.loading = true;
      try {
        const hasFile = this.photoFile || this.photoRemoved;
        if (hasFile) {
          const formData = this.buildFormData();
          if (this.isEditing) {
            formData.append('_method', 'PUT');
            await axios.post('/api/equipment-changes/' + this.change.id, formData, { headers: { 'Content-Type': 'multipart/form-data' } });
          } else {
            await axios.post('/api/equipment-changes', formData, { headers: { 'Content-Type': 'multipart/form-data' } });
          }
        } else {
          const payload = { ...this.form };
          if (payload.equipment_type === 'autre' && this.customType.trim()) payload.equipment_type = this.customType.trim();
          if (this.isEditing) await axios.put('/api/equipment-changes/' + this.change.id, payload);
          else await axios.post('/api/equipment-changes', payload);
        }
        showToast({ type: 'success', message: this.isEditing ? 'Changement mis à jour avec succès.' : 'Changement enregistré avec succès.' });
        if (this.isEditing) { this.$emit('close'); }
        else { this.resetForm(); router.visit('/changements'); }
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors || {};
          this.formError = 'Certains champs sont invalides. Vérifiez les informations saisies.';
          showToast({ type: 'error', message: 'Veuillez corriger les erreurs du formulaire.' });
        } else {
          this.formError = error.response?.data?.message || 'Une erreur est survenue. Veuillez réessayer.';
          showToast({ type: 'error', message: 'Une erreur est survenue. Veuillez réessayer.' });
        }
      } finally {
        this.loading = false;
      }
    },
    resetForm() {
      this.form = { equipment_type: '', equipment_name: '', quantity: 1, replacement_reason: '', change_date: '', changed_by: this.displayTechnician, location: '', notes: '' };
      this.replacementReasonTemp = '';
      this.customType = '';
      this.errors = {};
      this.formError = '';
      this.photoPreview = null;
      this.photoFile = null;
      this.photoRemoved = false;
      if (this.$refs.photoInput) this.$refs.photoInput.value = '';
      this.initialSnapshot = this.snapshot();
    },
  },
};
</script>

<style scoped>
.muted { color: var(--ink-3); font-weight: 500; }

/* Zone photo */
.dropzone {
  border: 1px dashed var(--line-strong);
  background: var(--surface-2);
  border-radius: 12px;
  min-height: 118px;
  padding: 16px;
  cursor: pointer;
  outline: none;
  transition: border-color var(--transition-base), background-color var(--transition-base), box-shadow var(--transition-base);
}
.dropzone:hover { border-color: var(--brand-line); background: var(--surface); }
.dropzone:focus-visible { border-color: var(--brand-2); box-shadow: 0 0 0 3px var(--focus); }
.dropzone-active { border-color: var(--brand-2); background: var(--brand-soft); box-shadow: 0 0 0 3px var(--focus); }
.dropzone-error { border-color: var(--danger); }
.dropzone-empty { display: flex; align-items: center; gap: 14px; min-height: 84px; }
.dropzone-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft);
  color: var(--brand);
}
.dropzone-icon svg { width: 20px; height: 20px; }
.dropzone-main { margin: 0; font-size: 13px; color: var(--ink-2); }
.dropzone-link { color: var(--brand-2); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
.dropzone-sub { margin: 5px 0 0; font-size: 12px; color: var(--ink-3); }

.dropzone-preview { display: flex; align-items: center; gap: 16px; }
.preview-img {
  width: 84px;
  height: 84px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid var(--line);
  background: var(--surface);
  flex-shrink: 0;
}
.preview-meta { min-width: 0; }
.preview-name {
  margin: 0;
  font-size: 13px;
  font-weight: 600;
  color: var(--ink);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 320px;
}
.preview-size { margin: 4px 0 0; font-size: 12px; color: var(--ink-3); }
.preview-actions { margin-top: 10px; display: flex; align-items: center; gap: 8px; font-size: 12px; }
.link-action {
  border: 0;
  background: none;
  padding: 0;
  color: var(--brand-2);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}
.link-action:hover { text-decoration: underline; }
.link-action-danger { color: var(--danger); }
.preview-sep { color: var(--ink-3); }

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

@media (max-width: 640px) {
  .dropzone-empty { flex-direction: column; align-items: flex-start; }
  .dropzone-preview { flex-direction: column; align-items: flex-start; }
  .preview-name { max-width: 100%; }
}
</style>
