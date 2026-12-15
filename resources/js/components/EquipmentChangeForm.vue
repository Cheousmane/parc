<template>
  <div class="change-form">
    <div class="form-hero">
      <div class="form-hero-icon">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
        </svg>
      </div>
      <div class="form-hero-copy">
        <p class="form-overline">{{ isEditing ? 'Modification' : 'Nouvelle opération' }}</p>
        <h2 class="form-title">{{ isEditing ? 'Modifier le changement de matériel' : 'Nouveau changement de matériel' }}</h2>
        <p class="form-desc">{{ isEditing ? 'Mettez à jour les informations de cette opération de changement.' : 'Enregistrez une nouvelle opération de remplacement ou de changement de matériel.' }}</p>
      </div>
    </div>

    <form @submit.prevent="submitForm" class="form-body" novalidate>
      <!-- Section A -->
      <section class="form-section">
        <div class="section-head">
          <div class="section-head-icon">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
          </div>
          <div>
            <h3 class="section-title">Informations sur le matériel</h3>
            <p class="section-desc">Identifiez l'équipement concerné par le changement.</p>
          </div>
        </div>

        <div class="field-grid">
          <div class="field">
            <label class="field-label" for="equipment_type">Type d'équipement <span class="req">*</span></label>
            <AppSelect
              id="equipment_type"
              :modelValue="form.equipment_type"
              @update:modelValue="val => form.equipment_type = val"
              :options="typeOptions"
              placeholder="Sélectionnez un type"
              :error="!!errors.equipment_type"
            />
            <transition name="field-fade">
              <input v-if="form.equipment_type === 'autre'" type="text" v-model="customType" placeholder="Précisez le type d'équipement" class="input-modern mt-2" :class="{ 'input-error': !!errors.equipment_type }" />
            </transition>
            <p v-if="errors.equipment_type" class="field-error">{{ errors.equipment_type[0] }}</p>
          </div>

          <div class="field">
            <label class="field-label" for="equipment_name">Nom du matériel <span class="req">*</span></label>
            <input id="equipment_name" type="text" v-model="form.equipment_name" placeholder="Ex : Clavier Logitech MX Keys" class="input-modern" :class="{ 'input-error': !!errors.equipment_name }" />
            <p v-if="errors.equipment_name" class="field-error">{{ errors.equipment_name[0] }}</p>
          </div>

          <div class="field">
            <label class="field-label" for="quantity">Nombre <span class="req">*</span></label>
            <input id="quantity" type="number" v-model.number="form.quantity" min="1" step="1" placeholder="1" class="input-modern" :class="{ 'input-error': !!errors.quantity }" />
            <p class="field-hint">Quantité concernée (entier positif).</p>
            <p v-if="errors.quantity" class="field-error">{{ errors.quantity[0] }}</p>
          </div>

          <div class="field">
            <label class="field-label">Photo du matériel <span class="muted">(facultatif)</span></label>
            <div
              class="dropzone"
              :class="{ 'dropzone-active': dragActive, 'dropzone-has-file': !!photoPreview, 'input-error': !!errors.photo }"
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
                <div class="dropzone-icon">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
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
            <p v-if="errors.photo" class="field-error">{{ errors.photo[0] }}</p>
          </div>
        </div>
      </section>

      <!-- Section B -->
      <section class="form-section">
        <div class="section-head">
          <div class="section-head-icon" style="background:#ecfdf5;color:#059669">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
          </div>
          <div>
            <h3 class="section-title">Informations sur l'intervention</h3>
            <p class="section-desc">Précisez le contexte du remplacement.</p>
          </div>
        </div>

        <div class="field-grid">
          <div class="field">
            <label class="field-label" for="changed_by">Technicien responsable</label>
            <input id="changed_by" type="text" :value="displayTechnician" disabled class="input-modern input-disabled" />
            <p class="field-hint">Renseigné automatiquement à partir du compte connecté.</p>
          </div>

          <div class="field">
            <label class="field-label" for="change_date">Date et heure <span class="req">*</span></label>
            <input id="change_date" type="datetime-local" v-model="form.change_date" class="input-modern" :class="{ 'input-error': !!errors.change_date }" />
            <p v-if="errors.change_date" class="field-error">{{ errors.change_date[0] }}</p>
          </div>

          <div class="field">
            <label class="field-label" for="location">Lieu / Bureau</label>
            <input id="location" type="text" v-model="form.location" placeholder="Ex : Bureau 204, salle serveur" class="input-modern" :class="{ 'input-error': !!errors.location }" />
            <p v-if="errors.location" class="field-error">{{ errors.location[0] }}</p>
          </div>

          <div class="field">
            <label class="field-label" for="reason_select">Motif du remplacement <span class="req">*</span></label>
            <AppSelect
              id="reason_select"
              :modelValue="replacementReasonTemp"
              @update:modelValue="val => replacementReasonTemp = val"
              :options="reasonOptions"
              placeholder="Sélectionnez un motif"
              :error="!!errors.replacement_reason"
            />
            <p v-if="errors.replacement_reason && replacementReasonTemp !== 'autre'" class="field-error">{{ errors.replacement_reason[0] }}</p>
          </div>

          <div class="field field-full" v-if="replacementReasonTemp === 'autre'">
            <label class="field-label" for="replacement_reason">Précisez le motif <span class="req">*</span></label>
            <textarea id="replacement_reason" v-model="form.replacement_reason" rows="3" placeholder="Décrivez le motif du remplacement..." class="input-modern textarea" :class="{ 'input-error': !!errors.replacement_reason }"></textarea>
            <p v-if="errors.replacement_reason" class="field-error">{{ errors.replacement_reason[0] }}</p>
          </div>

          <div class="field field-full">
            <label class="field-label" for="notes">Notes <span class="muted">(facultatif)</span></label>
            <textarea id="notes" v-model="form.notes" rows="3" placeholder="Observations complémentaires..." class="input-modern textarea" :class="{ 'input-error': !!errors.notes }"></textarea>
            <p v-if="errors.notes" class="field-error">{{ errors.notes[0] }}</p>
          </div>
        </div>
      </section>

      <div class="form-footer">
        <p class="footer-note"><span class="req">*</span> Champs obligatoires</p>
        <div class="form-actions">
          <button type="button" @click="handleCancel" class="btn btn-secondary" :disabled="loading">
            {{ isEditing ? 'Fermer' : 'Annuler' }}
          </button>
          <button type="submit" class="btn btn-primary" :disabled="loading">
            <svg v-if="loading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/></svg>
            {{ loading ? 'Enregistrement...' : (isEditing ? 'Mettre à jour' : 'Soumettre') }}
          </button>
        </div>
      </div>
    </form>
  </div>
</template>
<script>
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { showToast } from '../stores/toast';
import AppSelect from './AppSelect.vue';

export default {
  name: 'EquipmentChangeForm',
  components: { AppSelect },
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
      if (!this.validateClient()) {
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
          showToast({ type: 'error', message: 'Veuillez corriger les erreurs du formulaire.' });
        } else {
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
.change-form { max-width: 100%; }
.form-hero { display: flex; gap: 16px; padding: 4px 0 24px; border-bottom: 1px solid #edf1f5; margin-bottom: 24px; }
.form-hero-icon { width: 48px; height: 48px; border-radius: 14px; background: #eff6ff; color: #2563eb; display: grid; place-items: center; flex-shrink: 0; }
.form-overline { margin: 0 0 4px; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ink-3); }
.form-title { margin: 0; font-size: 24px; line-height: 1.2; font-weight: 700; color: var(--ink); letter-spacing: -.02em; }
.form-desc { margin: 6px 0 0; font-size: 13px; color: var(--ink-3); line-height: 1.5; }

.form-section { padding: 0 0 24px; margin-bottom: 24px; border-bottom: 1px solid #edf1f5; }
.form-section:last-of-type { margin-bottom: 0; border-bottom: 0; padding-bottom: 0; }
.section-head { display: flex; gap: 12px; margin-bottom: 18px; }
.section-head-icon { width: 34px; height: 34px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: grid; place-items: center; flex-shrink: 0; margin-top: 1px; }
.section-title { margin: 0; font-size: 15px; font-weight: 700; color: var(--ink); }
.section-desc { margin: 4px 0 0; font-size: 12px; color: var(--ink-3); }

.field-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap: 18px 20px; }
.field { min-width: 0; }
.field-full { grid-column: 1 / -1; }
.field-label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: #334155; }
.req { color: #dc2626; }
.muted { color: var(--ink-3); font-weight: 500; }
.field-hint { margin: 6px 0 0; font-size: 12px; color: var(--ink-3); line-height: 1.45; }
.field-error { margin: 6px 0 0; font-size: 12px; color: #dc2626; line-height: 1.45; }

.select-wrap { position: relative; }
.select-input { appearance: none; -webkit-appearance: none; padding-right: 38px; cursor: pointer; }
.select-caret { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #64748b; pointer-events: none; }
.input-error { border-color: #fca5a5 !important; background: #fff !important; }
.input-error:focus { box-shadow: 0 0 0 3px rgba(239,68,68,.08) !important; }
.input-disabled { background: #f8fafc !important; color: #94a3b8 !important; cursor: not-allowed; }
.textarea { min-height: 96px; resize: vertical; line-height: 1.55; }
.mt-2 { margin-top: 8px; }

/* Dropzone */
.dropzone { border: 1px dashed #cbd5e1; background: #fbfcfd; border-radius: 14px; min-height: 118px; padding: 16px; cursor: pointer; transition: border-color 180ms ease, background-color 180ms ease, box-shadow 180ms ease; outline: none; }
.dropzone:hover { border-color: #93b4fd; background: #f8fbff; }
.dropzone:focus-visible { box-shadow: 0 0 0 3px rgba(59,130,246,.12); border-color: #93b4fd; }
.dropzone-active { border-color: #3b82f6; background: #eff6ff; box-shadow: 0 0 0 3px rgba(59,130,246,.08); }
.dropzone-has-file { border-style: solid; border-color: #dbe3ec; background: #fff; }
.dropzone-empty { display: flex; align-items: center; gap: 14px; min-height: 84px; }
.dropzone-icon { width: 44px; height: 44px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: grid; place-items: center; flex-shrink: 0; }
.dropzone-main { margin: 0; font-size: 13px; color: var(--ink-2); }
.dropzone-link { color: #2563eb; font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
.dropzone-sub { margin: 5px 0 0; font-size: 12px; color: var(--ink-3); }
.dropzone-preview { display: flex; align-items: center; gap: 16px; }
.preview-img { width: 84px; height: 84px; object-fit: cover; border-radius: 12px; border: 1px solid #e5eaf0; background: #f8fafc; flex-shrink: 0; }
.preview-meta { min-width: 0; }
.preview-name { margin: 0; font-size: 13px; font-weight: 600; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 320px; }
.preview-size { margin: 4px 0 0; font-size: 12px; color: var(--ink-3); }
.preview-actions { margin-top: 10px; display: flex; align-items: center; gap: 8px; font-size: 12px; }
.link-action { border: 0; background: none; padding: 0; color: #2563eb; font: inherit; font-weight: 600; cursor: pointer; }
.link-action:hover { text-decoration: underline; }
.link-action-danger { color: #dc2626; }
.preview-sep { color: #cbd5e1; }

.form-footer { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 22px; margin-top: 24px; border-top: 1px solid #edf1f5; flex-wrap: wrap; }
.footer-note { margin: 0; font-size: 12px; color: var(--ink-3); }
.form-actions { display: flex; align-items: center; gap: 10px; margin-left: auto; }

.field-fade-enter-active, .field-fade-leave-active { transition: opacity 180ms ease, transform 180ms ease; }
.field-fade-enter-from, .field-fade-leave-to { opacity: 0; transform: translateY(-4px); }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,1px,1px,0); white-space: nowrap; border: 0; }

@media (max-width: 760px) {
  .field-grid { grid-template-columns: 1fr; }
  .field-full { grid-column: auto; }
  .form-hero { flex-direction: column; gap: 12px; }
  .form-title { font-size: 22px; }
  .dropzone-empty { flex-direction: column; align-items: flex-start; }
  .dropzone-preview { flex-direction: column; align-items: flex-start; }
  .form-footer { flex-direction: column; align-items: flex-start; }
  .form-actions { width: 100%; margin-left: 0; }
  .form-actions .btn { flex: 1; justify-content: center; }
}
</style>
