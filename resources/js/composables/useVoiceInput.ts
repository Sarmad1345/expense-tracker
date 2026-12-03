import { onBeforeUnmount, ref } from 'vue';

interface SpeechRecognitionAlternativeLike {
    transcript: string;
}

interface SpeechRecognitionResultLike {
    isFinal: boolean;
    0: SpeechRecognitionAlternativeLike;
}

interface SpeechRecognitionEventLike {
    results: ArrayLike<SpeechRecognitionResultLike>;
}

interface SpeechRecognitionErrorEventLike {
    error: string;
}

interface SpeechRecognitionLike {
    lang: string;
    interimResults: boolean;
    continuous: boolean;
    maxAlternatives: number;
    onstart: (() => void) | null;
    onend: (() => void) | null;
    onerror: ((event: SpeechRecognitionErrorEventLike) => void) | null;
    onresult: ((event: SpeechRecognitionEventLike) => void) | null;
    start(): void;
    stop(): void;
    abort(): void;
}

type SpeechRecognitionConstructor = new () => SpeechRecognitionLike;

function getSpeechRecognition(): SpeechRecognitionConstructor | null {
    if (typeof window === 'undefined') return null;
    const win = window as unknown as {
        SpeechRecognition?: SpeechRecognitionConstructor;
        webkitSpeechRecognition?: SpeechRecognitionConstructor;
    };
    return win.SpeechRecognition ?? win.webkitSpeechRecognition ?? null;
}

export function useVoiceInput(options: { lang?: string; onResult?: (transcript: string, isFinal: boolean) => void } = {}) {
    const supported = getSpeechRecognition() !== null;
    const listening = ref(false);
    const error = ref<string | null>(null);
    const lang = ref(options.lang ?? 'en-PK');
    let recognition: SpeechRecognitionLike | null = null;

    function stop() {
        recognition?.stop();
        listening.value = false;
    }

    function start() {
        const Ctor = getSpeechRecognition();
        if (!Ctor) {
            error.value = 'Voice input is not supported in this browser.';
            return;
        }

        error.value = null;
        recognition?.abort();

        const instance = new Ctor();
        instance.lang = lang.value;
        instance.interimResults = true;
        instance.continuous = false;
        instance.maxAlternatives = 1;

        instance.onstart = () => {
            listening.value = true;
        };

        instance.onend = () => {
            listening.value = false;
        };

        instance.onerror = (event) => {
            listening.value = false;
            if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                error.value = 'Microphone permission was denied.';
            } else if (event.error === 'no-speech') {
                error.value = 'No speech detected. Try again.';
            } else if (event.error !== 'aborted') {
                error.value = 'Could not capture voice input.';
            }
        };

        instance.onresult = (event) => {
            let transcript = '';
            let isFinal = false;

            for (let i = 0; i < event.results.length; i++) {
                transcript += event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    isFinal = true;
                }
            }

            options.onResult?.(transcript.trim(), isFinal);
        };

        recognition = instance;
        instance.start();
    }

    function toggle() {
        if (listening.value) {
            stop();
        } else {
            start();
        }
    }

    onBeforeUnmount(() => {
        recognition?.abort();
    });

    return {
        supported,
        listening,
        error,
        lang,
        start,
        stop,
        toggle,
    };
}
