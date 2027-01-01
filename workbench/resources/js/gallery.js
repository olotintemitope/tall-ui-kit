import '../../../resources/js/index.js';
import '../../../resources/js/editor.js';

/* $demoDelay(ms): a promise that resolves after ms, for examples that stand in for a Livewire call. */
document.addEventListener('alpine:init', () => {
    window.Alpine.magic('demoDelay', () => (ms) => new Promise((resolve) => setTimeout(resolve, ms)));
});
