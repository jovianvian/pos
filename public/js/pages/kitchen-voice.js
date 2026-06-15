(function () {
    const panel = document.querySelector('[data-kitchen-voice]');
    if (!panel) {
        return;
    }

    const feedUrl = panel.dataset.feedUrl || '';
    const voiceLang = (panel.dataset.voiceLang || document.documentElement.lang || 'id-ID').replace('_', '-');
    const enabledKey = `kitchen-voice-enabled:${feedUrl || 'default'}`;
    const seenKey = `kitchen-voice-seen:${feedUrl || 'default'}`;
    const enableButton = panel.querySelector('[data-kitchen-voice-enable]');
    const readButton = panel.querySelector('[data-kitchen-voice-read]');
    const stopButton = panel.querySelector('[data-kitchen-voice-stop]');
    const statusNode = panel.querySelector('[data-kitchen-voice-status]');
    const cardSelector = '[data-kitchen-order-card]';

    const supportsSpeech = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
    let enabled = localStorage.getItem(enabledKey) === '1';
    let speaking = false;
    let queue = [];
    let pollTimer = null;
    let voices = [];

    function setStatus(message, tone = 'muted') {
        if (statusNode) {
            statusNode.textContent = message;
            statusNode.dataset.tone = tone;
        }
    }

    function readSeenMap() {
        try {
            return JSON.parse(localStorage.getItem(seenKey) || '{}') || {};
        } catch (error) {
            return {};
        }
    }

    function saveSeenMap(map) {
        localStorage.setItem(seenKey, JSON.stringify(map));
    }

    function signatureFor(order) {
        return `${order.id}:${order.updated_at || ''}:${order.status || ''}`;
    }

    function rememberOrder(order) {
        const map = readSeenMap();
        map[String(order.id)] = signatureFor(order);
        saveSeenMap(map);
    }

    function hasSeenOrder(order) {
        const map = readSeenMap();
        return map[String(order.id)] === signatureFor(order);
    }

    function markVisibleOrdersAsSeen() {
        panel.querySelectorAll(cardSelector).forEach((card) => {
            const order = {
                id: card.dataset.orderId || '',
                updated_at: card.dataset.orderUpdated || '',
                status: card.dataset.orderStatus || '',
            };

            if (order.id) {
                rememberOrder(order);
            }
        });
    }

    function normalizeText(text) {
        return String(text || '')
            .replace(/\s+/g, ' ')
            .replace(/\s+([,.!?;:])/g, '$1')
            .trim();
    }

    function chooseVoice() {
        if (!voices.length) {
            voices = window.speechSynthesis.getVoices();
        }

        const exact = voices.find((voice) => voice.lang && voice.lang.toLowerCase() === voiceLang.toLowerCase());
        if (exact) {
            return exact;
        }

        const samePrefix = voices.find((voice) => voice.lang && voice.lang.toLowerCase().startsWith(voiceLang.slice(0, 2).toLowerCase()));
        if (samePrefix) {
            return samePrefix;
        }

        return voices[0] || null;
    }

    function speak(text) {
        if (!enabled || !supportsSpeech) {
            return;
        }

        const message = normalizeText(text);
        if (!message) {
            return;
        }

        queue.push(message);
        drainQueue();
    }

    function drainQueue() {
        if (!enabled || speaking || !queue.length || !supportsSpeech) {
            return;
        }

        const utterance = new SpeechSynthesisUtterance(queue.shift());
        const voice = chooseVoice();

        utterance.lang = voice?.lang || voiceLang;
        utterance.rate = 0.98;
        utterance.pitch = 1;
        utterance.volume = 1;

        if (voice) {
            utterance.voice = voice;
        }

        speaking = true;
        setStatus('Membacakan order kitchen...', 'active');

        utterance.onend = () => {
            speaking = false;
            if (queue.length) {
                drainQueue();
            } else if (enabled) {
                setStatus('Suara aktif dan menunggu order baru.', 'ready');
            }
        };

        utterance.onerror = () => {
            speaking = false;
            if (queue.length) {
                drainQueue();
            } else {
                setStatus('Suara dapur gagal dibacakan. Coba aktifkan ulang.', 'error');
            }
        };

        window.speechSynthesis.speak(utterance);
    }

    function stopVoice() {
        queue = [];
        speaking = false;

        if (supportsSpeech) {
            window.speechSynthesis.cancel();
        }

        setStatus('Suara dihentikan.', 'muted');
    }

    function speakCard(card) {
        if (!card) {
            return;
        }

        if (!enabled) {
            enableVoice();
        }

        speak(card.dataset.ttsText || '');
    }

    function readVisibleOrders() {
        const cards = Array.from(panel.parentElement?.querySelectorAll(cardSelector) || []);
        const texts = cards
            .map((card) => card.dataset.ttsText || '')
            .map(normalizeText)
            .filter(Boolean);

        if (!texts.length) {
            setStatus('Tidak ada order untuk dibacakan.', 'muted');
            return;
        }

        texts.forEach((text) => speak(text));
    }

    async function pollOrders() {
        if (!enabled || !feedUrl) {
            return;
        }

        try {
            const response = await fetch(feedUrl, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            const orders = Array.isArray(payload.orders) ? payload.orders : [];

            orders.forEach((order) => {
                if (!order || !order.id || order.status !== 'pending' || !order.speech_text) {
                    return;
                }

                if (hasSeenOrder(order)) {
                    return;
                }

                rememberOrder(order);
                speak(order.speech_text);
            });
        } catch (error) {
            console.warn('Kitchen voice poll failed:', error);
        }
    }

    function startPolling() {
        stopPolling();
        pollOrders();
        pollTimer = window.setInterval(pollOrders, 7000);
    }

    function stopPolling() {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function enableVoice() {
        if (!supportsSpeech) {
            enabled = false;
            localStorage.removeItem(enabledKey);
            setStatus('Browser ini tidak mendukung text-to-speech.', 'error');
            return;
        }

        enabled = true;
        localStorage.setItem(enabledKey, '1');
        markVisibleOrdersAsSeen();
        setStatus('Suara aktif dan menunggu order baru.', 'ready');
        startPolling();
    }

    function disableVoice() {
        enabled = false;
        localStorage.removeItem(enabledKey);
        stopPolling();
        stopVoice();
    }

    function refreshVoices() {
        if (supportsSpeech) {
            voices = window.speechSynthesis.getVoices();
        }
    }

    if (supportsSpeech) {
        refreshVoices();
        if ('onvoiceschanged' in window.speechSynthesis) {
            window.speechSynthesis.onvoiceschanged = refreshVoices;
        }
    } else {
        setStatus('Browser ini tidak mendukung text-to-speech.', 'error');
    }

    enableButton?.addEventListener('click', enableVoice);
    readButton?.addEventListener('click', () => {
        if (!enabled) {
            enableVoice();
        }

        readVisibleOrders();
    });
    stopButton?.addEventListener('click', disableVoice);
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-kitchen-voice-speak]');
        if (!button) {
            return;
        }

        speakCard(button.closest(cardSelector));
    });

    if (enabled && !supportsSpeech) {
        enabled = false;
        localStorage.removeItem(enabledKey);
        setStatus('Browser ini tidak mendukung text-to-speech.', 'error');
    } else if (enabled) {
        markVisibleOrdersAsSeen();
        setStatus('Suara siap. Klik aktifkan jika browser meminta interaksi.', 'ready');
        startPolling();
    } else {
        setStatus('Suara belum aktif.', 'muted');
    }
})();
