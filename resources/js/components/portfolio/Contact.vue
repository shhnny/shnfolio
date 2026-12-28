<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { MessageCircle, X } from '@lucide/vue';
import { computed, nextTick, reactive, ref } from 'vue';
import { store as submitContact } from '@/routes/contact';

type ChatStep = 'name' | 'email' | 'message';
type ContactStep = ChatStep | 'complete';

const contactDialog = ref<HTMLDialogElement | null>(null);
const nameInput = ref<HTMLInputElement | null>(null);
const emailInput = ref<HTMLInputElement | null>(null);
const messageInput = ref<HTMLTextAreaElement | null>(null);
const currentStep = ref<ContactStep>('name');
const activeError = ref('');
const submissionError = ref('');
const submissionSuccess = ref('');

const form = useForm({
    name: '',
    email: '',
    message: '',
    website: '',
});

const conversation = reactive<Record<ChatStep, string>>({
    name: '',
    email: '',
    message: '',
});

const conversationTurns = computed(() =>
    (['name', 'email', 'message'] as const)
        .filter((step) => conversation[step] !== '')
        .map((step) => ({
            step,
            question: questionFor(step),
            answer: conversation[step],
        })),
);

const activeQuestion = computed(() =>
    currentStep.value === 'complete' ? '' : questionFor(currentStep.value),
);

const activePlaceholder = computed(() => {
    switch (currentStep.value) {
        case 'name':
            return 'your name';
        case 'email':
            return 'your email address';
        case 'message':
            return 'write your message';
        case 'complete':
            return '';
    }
});

const currentFieldError = computed(() => {
    if (activeError.value) {
        return activeError.value;
    }

    return currentStep.value === 'complete'
        ? ''
        : (form.errors[currentStep.value]?.toLowerCase() ?? '');
});

function questionFor(step: ChatStep): string {
    switch (step) {
        case 'name':
            return 'hello! may i have your name?';
        case 'email':
            return `thank you, ${conversation.name.toLowerCase()}. what is the best email address to reach you?`;
        case 'message':
            return 'how may i assist you? please share a few details about your inquiry or project.';
    }
}

function focusActiveInput() {
    void nextTick(() => {
        const input =
            currentStep.value === 'name'
                ? nameInput.value
                : currentStep.value === 'email'
                  ? emailInput.value
                  : currentStep.value === 'message'
                    ? messageInput.value
                    : null;

        input?.focus();
    });
}

function openContactForm() {
    submissionError.value = '';

    if (submissionSuccess.value) {
        form.reset();
        form.clearErrors();
        conversation.name = '';
        conversation.email = '';
        conversation.message = '';
        currentStep.value = 'name';
        activeError.value = '';
        submissionSuccess.value = '';
    }

    if (!contactDialog.value?.open) {
        contactDialog.value?.showModal();
    }

    focusActiveInput();
}

function closeContactForm() {
    contactDialog.value?.close();
}

function clearCurrentError() {
    activeError.value = '';
    submissionError.value = '';

    if (currentStep.value !== 'complete') {
        form.clearErrors(currentStep.value);
    }
}

function editAnswer(step: ChatStep) {
    if (form.processing || submissionSuccess.value) {
        return;
    }

    currentStep.value = step;
    form[step] = conversation[step];
    form.clearErrors(step);
    activeError.value = '';
    submissionError.value = '';
    focusActiveInput();
}

function validateCurrentAnswer(): boolean {
    if (currentStep.value === 'complete') {
        return false;
    }

    const step = currentStep.value;
    const answer = form[step].trim();

    if (!answer) {
        activeError.value = 'this field is required.';
        return false;
    }

    if (step === 'name' && answer.length > 120) {
        activeError.value = 'please keep your name to 120 characters or fewer.';
        return false;
    }

    if (step === 'email' && !emailInput.value?.checkValidity()) {
        activeError.value = 'please enter a valid email address.';
        return false;
    }

    if (step === 'message' && answer.length > 5000) {
        activeError.value =
            'please keep your message to 5000 characters or fewer.';
        return false;
    }

    form[step] = answer;
    conversation[step] = answer;
    form.clearErrors(step);
    activeError.value = '';

    return true;
}

function advanceConversation() {
    if (form.processing || !validateCurrentAnswer()) {
        return;
    }

    if (currentStep.value === 'name') {
        currentStep.value = 'email';
        focusActiveInput();

        return;
    }

    if (currentStep.value === 'email') {
        currentStep.value = 'message';
        focusActiveInput();

        return;
    }

    submitMessage();
}

function submitMessage() {
    if (form.processing) {
        return;
    }

    submissionError.value = '';

    form.post(submitContact.url(), {
        preserveScroll: true,
        onSuccess: () => {
            submissionSuccess.value =
                'thank you for reaching out! your message has been successfully sent. i appreciate your interest and will get back to you as soon as possible.';
            currentStep.value = 'complete';
        },
        onError: (errors) => {
            const invalidStep = (['name', 'email', 'message'] as const).find(
                (step) => errors[step],
            );

            if (invalidStep) {
                currentStep.value = invalidStep;
                activeError.value = errors[invalidStep]?.toLowerCase() ?? '';
                focusActiveInput();

                return;
            }

            submissionError.value = 'please review your answers and try again.';
        },
        onHttpException: () => {
            submissionError.value =
                'your message could not be sent right now. please try again.';
        },
        onNetworkError: () => {
            submissionError.value =
                'a network error prevented your message from being sent. please try again.';
        },
    });
}
</script>

<template>
    <section id="contact" class="contact" aria-labelledby="contact-title">
        <div class="wrap">
            <h2 id="contact-title" class="contact__title">let's connect !</h2>

            <div class="contact__row">
                <a
                    class="contact__email"
                    href="mailto:crystalabacajen8@gmail.com"
                >
                    crystalabacajen8@gmail.com
                </a>

                <nav class="contact__socials" aria-label="Social media links">
                    <a href="#" target="_blank" rel="noopener noreferrer">
                        Instagram
                    </a>
                    <a href="#" target="_blank" rel="noopener noreferrer">
                        Facebook
                    </a>
                    <a href="#" target="_blank" rel="noopener noreferrer">
                        LinkedIn
                    </a>
                </nav>
            </div>
        </div>

        <button
            class="contact-float"
            type="button"
            aria-label="send me a message"
            @click="openContactForm"
        >
            <MessageCircle :size="22" aria-hidden="true" />
        </button>

        <dialog
            ref="contactDialog"
            class="contact-dialog"
            aria-labelledby="contact-dialog-title"
            @cancel.prevent="closeContactForm"
            @keydown.esc.prevent="closeContactForm"
        >
            <div class="contact-dialog__header">
                <div>
                    <h2 id="contact-dialog-title" class="contact-dialog__title">
                        get in touch
                    </h2>
                </div>
                <button
                    class="contact-dialog__close"
                    type="button"
                    aria-label="close contact form"
                    @click="closeContactForm"
                >
                    <X :size="20" aria-hidden="true" />
                </button>
            </div>

            <div
                class="contact-chat__history"
                role="log"
                aria-label="conversation history"
                aria-live="polite"
                aria-relevant="additions text"
            >
                <div
                    v-for="turn in conversationTurns"
                    :key="turn.step"
                    class="contact-chat__turn"
                >
                    <p class="contact-chat__question">
                        {{ turn.question }}
                    </p>
                    <div class="contact-chat__answer-row">
                        <p class="contact-chat__answer">
                            {{ turn.answer.toLowerCase() }}
                        </p>
                        <button
                            v-if="!submissionSuccess"
                            class="contact-chat__edit"
                            type="button"
                            :disabled="form.processing"
                            :aria-label="`edit your ${turn.step} answer`"
                            @click="editAnswer(turn.step)"
                        >
                            edit
                        </button>
                    </div>
                </div>

                <p
                    v-if="submissionSuccess"
                    class="contact-chat__success"
                    role="status"
                >
                    {{ submissionSuccess }}
                </p>
            </div>

            <form
                v-if="currentStep !== 'complete'"
                class="contact-chat__form"
                novalidate
                aria-labelledby="contact-active-question"
                @submit.prevent="advanceConversation"
            >
                <p
                    id="contact-active-question"
                    class="contact-chat__question contact-chat__active-question"
                >
                    {{ activeQuestion }}
                </p>

                <label
                    class="sr-only"
                    :for="
                        currentStep === 'message'
                            ? 'contact-message'
                            : 'contact-active-input'
                    "
                >
                    {{
                        currentStep === 'name'
                            ? 'name'
                            : currentStep === 'email'
                              ? 'email'
                              : 'message'
                    }}
                </label>

                <div
                    v-if="currentStep !== 'message'"
                    class="contact-chat__input-row"
                >
                    <input
                        v-if="currentStep === 'name'"
                        id="contact-active-input"
                        ref="nameInput"
                        v-model="form.name"
                        class="contact-chat__input"
                        name="name"
                        type="text"
                        autocomplete="name"
                        maxlength="120"
                        required
                        placeholder="your name"
                        :disabled="form.processing"
                        :aria-invalid="Boolean(currentFieldError)"
                        :aria-describedby="
                            currentFieldError
                                ? 'contact-active-error'
                                : undefined
                        "
                        @input="clearCurrentError"
                    />
                    <input
                        v-else
                        id="contact-active-input"
                        ref="emailInput"
                        v-model="form.email"
                        class="contact-chat__input"
                        name="email"
                        type="email"
                        autocomplete="email"
                        maxlength="254"
                        required
                        placeholder="your email address"
                        :disabled="form.processing"
                        :aria-invalid="Boolean(currentFieldError)"
                        :aria-describedby="
                            currentFieldError
                                ? 'contact-active-error'
                                : undefined
                        "
                        @input="clearCurrentError"
                    />
                    <button
                        class="contact-chat__action"
                        type="submit"
                        :disabled="form.processing"
                    >
                        next <span aria-hidden="true">↵</span>
                    </button>
                </div>

                <div v-else class="contact-chat__message-field">
                    <textarea
                        id="contact-message"
                        ref="messageInput"
                        v-model="form.message"
                        class="contact-chat__input contact-chat__textarea"
                        name="message"
                        rows="4"
                        maxlength="5000"
                        required
                        placeholder="write your message"
                        :disabled="form.processing"
                        :aria-invalid="Boolean(currentFieldError)"
                        :aria-describedby="
                            currentFieldError
                                ? 'contact-active-error'
                                : undefined
                        "
                        @input="clearCurrentError"
                        @keydown.ctrl.enter.prevent="advanceConversation"
                        @keydown.meta.enter.prevent="advanceConversation"
                    ></textarea>
                    <button
                        class="contact-chat__action contact-chat__send"
                        type="submit"
                        :disabled="form.processing"
                        :aria-busy="form.processing"
                    >
                        {{ form.processing ? 'sending…' : 'send ↵' }}
                    </button>
                </div>

                <p
                    v-if="currentFieldError"
                    id="contact-active-error"
                    class="contact-chat__error"
                    role="alert"
                >
                    {{ currentFieldError }}
                </p>
                <p
                    v-if="submissionError"
                    class="contact-chat__error"
                    role="alert"
                >
                    {{ submissionError }}
                </p>

                <div class="contact-form__trap" aria-hidden="true">
                    <label for="contact-website">website</label>
                    <input
                        id="contact-website"
                        v-model="form.website"
                        name="website"
                        tabindex="-1"
                        autocomplete="off"
                    />
                </div>
            </form>
        </dialog>
    </section>
</template>
