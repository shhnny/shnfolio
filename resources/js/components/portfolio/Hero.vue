<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

const isVisible = ref(false);
let animationFrame: number | undefined;

onMounted(() => {
    animationFrame = window.requestAnimationFrame(() => {
        isVisible.value = true;
    });
});

onUnmounted(() => {
    if (animationFrame !== undefined) {
        window.cancelAnimationFrame(animationFrame);
    }
});
</script>

<template>
    <header id="top" class="hero">
        <div class="hero__wrap">
            <div class="hero__center" :class="{ 'is-in': isVisible }">
                <div class="hero__identity">
                    <div class="hero__portrait">
                        <div class="hero__portrait-ring"></div>

                        <div class="hero__portrait-photo">
                            <img
                                src="/images/portrait.jpg"
                                alt="Portrait of Crystal Sheen Abacajen"
                            />
                        </div>

                        <span
                            class="hero__verify"
                            title="Verified"
                            aria-label="Verified"
                        >
                            <img
                                src="https://img.icons8.com/?size=100&id=59733&format=png&color=000000"
                                alt=""
                            />
                        </span>
                    </div>

                    <div class="hero__details">
                        <div class="hero__name-row">
                            <h1 class="hero__name">Crystal Sheen A.</h1>
                        </div>

                        <div class="hero__socials">
                            <a
                                class="hero__social"
                                href="https://github.com/shhnny"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="GitHub"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        fill="currentColor"
                                        d="M12 .5C5.73.5.5 5.74.5 12.02c0 5.02 3.26 9.28 7.78 10.78.57.1.78-.25.78-.55 0-.27-.01-1.16-.02-2.1-3.17.69-3.84-1.35-3.84-1.35-.52-1.32-1.27-1.67-1.27-1.67-1.04-.71.08-.7.08-.7 1.15.08 1.75 1.18 1.75 1.18 1.02 1.75 2.68 1.24 3.33.95.1-.74.4-1.24.72-1.53-2.53-.29-5.19-1.27-5.19-5.64 0-1.25.44-2.26 1.18-3.06-.12-.29-.51-1.46.11-3.05 0 0 .97-.31 3.17 1.17a10.9 10.9 0 0 1 5.78 0c2.2-1.48 3.17-1.17 3.17-1.17.62 1.59.23 2.76.11 3.05.74.8 1.18 1.81 1.18 3.06 0 4.38-2.67 5.34-5.21 5.63.41.35.77 1.04.77 2.11 0 1.53-.01 2.75-.01 3.13 0 .3.2.66.79.55A10.53 10.53 0 0 0 23.5 12.02C23.5 5.74 18.27.5 12 .5z"
                                    />
                                </svg>
                            </a>

                            <a
                                class="hero__social"
                                href="https://www.linkedin.com/in/crystal-sheen-a-57b0803a9/"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="LinkedIn"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        fill="currentColor"
                                        d="M20.45 20.45h-3.55v-5.57c0-1.33-.02-3.03-1.85-3.03-1.85 0-2.14 1.45-2.14 2.94v5.66H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.8 0 0 .78 0 1.75v20.5C0 23.22.8 24 1.77 24h20.45C23.2 24 24 .78 24 1.75v20.5C24 .78 23.2 0 22.22 0z"
                                    />
                                </svg>
                            </a>

                            <a
                                class="hero__social"
                                href="mailto:crystalabacajen8@gmail.com"
                                aria-label="Email"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        fill="currentColor"
                                        d="M12 13.2 1.6 5.6C1.9 4.7 2.7 4 3.7 4h16.6c1 0 1.8.7 2.1 1.6L12 13.2z"
                                    />
                                    <path
                                        fill="currentColor"
                                        d="M22.4 6.9V18c0 1.1-.9 2-2 2H3.6c-1.1 0-2-.9-2-2V6.9L12 14.7l10.4-7.8z"
                                    />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <h2 class="hero__title">a little collection of my work.</h2>

                <p class="hero__intro">
                    this is where i keep the things i’ve worked on, and decided were
                    worth putting here.
                    <br />
                    <br />
                    <span class="pixel-shine">might as well say hi. :)</span>
                </p>
            </div>

            <div class="hero__scroll" aria-hidden="true">
                <span class="dot"></span>
                <span>Scroll</span>
            </div>
        </div>
    </header>
</template>
