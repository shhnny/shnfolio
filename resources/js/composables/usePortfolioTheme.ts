import { onMounted, ref } from 'vue';

export type PortfolioTheme = 'light' | 'dark';

const STORAGE_KEY = 'shnfolio-theme';

const theme = ref<PortfolioTheme>('light');

export function usePortfolioTheme() {
    onMounted(() => {
        const savedTheme = localStorage.getItem(STORAGE_KEY);

        if (savedTheme === 'light' || savedTheme === 'dark') {
            theme.value = savedTheme;
        }
    });

    function toggleTheme() {
        theme.value = theme.value === 'light' ? 'dark' : 'light';

        localStorage.setItem(STORAGE_KEY, theme.value);
    }

    return {
        theme,
        toggleTheme,
    };
}
