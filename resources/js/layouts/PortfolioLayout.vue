<script setup lang="ts">
import { usePortfolioTheme } from '@/composables/usePortfolioTheme';

import '../../css/shnfolio.css';

const { theme } = usePortfolioTheme();
</script>

<template>
    <div class="shnfolio" :data-theme="theme">
        <slot />
    </div>
</template>
