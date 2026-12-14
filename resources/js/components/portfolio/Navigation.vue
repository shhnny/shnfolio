<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { usePortfolioTheme } from '@/composables/usePortfolioTheme';

const { theme, toggleTheme } = usePortfolioTheme();

const isMenuOpen = ref(false);
const isScrolled = ref(false);

const navigationLinks = [
    { label: 'Work', href: '#work' },
    { label: 'About', href: '#about' },
    { label: 'Contact', href: '#contact' },
];

function updateScrollState() {
    isScrolled.value = window.scrollY > 15;
}

function closeMenu() {
    isMenuOpen.value = false;
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        closeMenu();
    }
}

function handleResize() {
    if (window.innerWidth > 720) {
        closeMenu();
    }
}

onMounted(() => {
    updateScrollState();

    window.addEventListener('scroll', updateScrollState, {
        passive: true,
    });
    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('resize', handleResize);
});

onUnmounted(() => {
    window.removeEventListener('scroll', updateScrollState);
    window.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('resize', handleResize);
});
</script>

<template>
    <div
        class="nav-glass"
        :class="{ 'is-scrolled': isScrolled }"
        aria-hidden="true"
    ></div>

    <nav
        class="nav"
        :class="{ 'is-scrolled': isScrolled }"
        aria-label="Main navigation"
    >
        <a class="nav__name" href="#top" @click="closeMenu">
            crystopia
        </a>

        <div class="nav__links">
            <a
                v-for="link in navigationLinks"
                :key="link.href"
                :href="link.href"
            >
                {{ link.label }}
            </a>
        </div>

        <button
            class="theme-toggle"
            type="button"
            :aria-label="`Switch to ${theme === 'light' ? 'dark' : 'light'} mode`"
            title="Switch theme"
            @click="toggleTheme"
        >
            {{ theme === 'light' ? '☾' : '☀' }}
        </button>

        <button
            class="nav__toggle"
            :class="{ 'is-active': isMenuOpen }"
            type="button"
            :aria-label="isMenuOpen ? 'Close menu' : 'Open menu'"
            aria-controls="portfolio-mobile-menu"
            :aria-expanded="isMenuOpen"
            @click="isMenuOpen = !isMenuOpen"
        >
            <span></span>
            <span></span>
        </button>
    </nav>

    <div
        id="portfolio-mobile-menu"
        class="menu-overlay"
        :class="{ 'is-open': isMenuOpen }"
        :inert="!isMenuOpen"
    >
        <div class="menu-overlay__links">
            <a
                v-for="link in navigationLinks"
                :key="link.href"
                :href="link.href"
                @click="closeMenu"
            >
                {{ link.label.toLowerCase() }}
            </a>
        </div>
    </div>
</template>
