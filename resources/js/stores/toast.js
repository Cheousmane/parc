import { reactive } from 'vue';

const state = reactive({
  visible: false,
  type: 'success',
  message: '',
  timeout: null,
});

export function showToast({ type = 'success', message = '', duration = 4000 }) {
  if (state.timeout) clearTimeout(state.timeout);
  state.type = type;
  state.message = message;
  state.visible = true;
  state.timeout = setTimeout(() => {
    state.visible = false;
  }, duration);
}

export function hideToast() {
  state.visible = false;
  if (state.timeout) clearTimeout(state.timeout);
}

export function useToast() {
  return { state, showToast, hideToast };
}
