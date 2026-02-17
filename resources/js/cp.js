import Utility from './components/Utility.vue';

Statamic.booting(() => {
    Statamic.$inertia.register('google-reviews::Utility', Utility);
});