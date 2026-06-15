(function () {
    'use strict';

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showStatus(element, message, type) {
        if (!element) return;
        element.hidden = false;
        element.textContent = message;
        element.classList.remove('is-error', 'is-success');
        element.classList.add(type === 'success' ? 'is-success' : 'is-error');
    }

    function bufferToBase64Url(buffer) {
        var bytes = new Uint8Array(buffer);
        var binary = '';
        for (var i = 0; i < bytes.byteLength; i += 1) {
            binary += String.fromCharCode(bytes[i]);
        }

        return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
    }

    function base64UrlToBuffer(value) {
        var base64 = String(value).replace(/-/g, '+').replace(/_/g, '/');
        while (base64.length % 4) {
            base64 += '=';
        }

        var binary = atob(base64);
        var bytes = new Uint8Array(binary.length);
        for (var i = 0; i < binary.length; i += 1) {
            bytes[i] = binary.charCodeAt(i);
        }

        return bytes.buffer;
    }

    function preparePublicKey(publicKey) {
        publicKey.challenge = base64UrlToBuffer(publicKey.challenge);

        if (publicKey.user && publicKey.user.id) {
            publicKey.user.id = base64UrlToBuffer(publicKey.user.id);
        }

        ['excludeCredentials', 'allowCredentials'].forEach(function (key) {
            if (!Array.isArray(publicKey[key])) return;
            publicKey[key] = publicKey[key].map(function (credential) {
                credential.id = base64UrlToBuffer(credential.id);
                return credential;
            });
        });

        return publicKey;
    }

    function serializeCredential(credential) {
        var response = credential.response;

        return {
            id: credential.id || bufferToBase64Url(credential.rawId),
            rawId: bufferToBase64Url(credential.rawId),
            type: credential.type,
            transports: typeof response.getTransports === 'function' ? response.getTransports() : [],
            response: {
                clientDataJSON: response.clientDataJSON ? bufferToBase64Url(response.clientDataJSON) : null,
                attestationObject: response.attestationObject ? bufferToBase64Url(response.attestationObject) : null,
                authenticatorData: response.authenticatorData ? bufferToBase64Url(response.authenticatorData) : null,
                signature: response.signature ? bufferToBase64Url(response.signature) : null,
                userHandle: response.userHandle ? bufferToBase64Url(response.userHandle) : null
            }
        };
    }

    function fetchJson(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload || {})
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.message || 'Request gagal.');
                }
                return data;
            });
        });
    }

    function ensureSupported() {
        if (!window.PublicKeyCredential || !navigator.credentials) {
            throw new Error('Browser atau device ini belum mendukung passkey/WebAuthn.');
        }
    }

    function bindRegister() {
        var button = document.getElementById('passkeyRegisterButton');
        if (!button) return;

        var status = document.getElementById('passkeyRegisterStatus');
        var nameInput = document.getElementById('passkeyName');

        button.addEventListener('click', function () {
            button.disabled = true;
            showStatus(status, 'Menyiapkan passkey...', 'success');

            try {
                ensureSupported();
            } catch (error) {
                button.disabled = false;
                showStatus(status, error.message, 'error');
                return;
            }

            fetchJson(button.dataset.optionsUrl)
                .then(function (options) {
                    return navigator.credentials.create({ publicKey: preparePublicKey(options.publicKey) });
                })
                .then(function (credential) {
                    var payload = serializeCredential(credential);
                    payload.name = nameInput ? nameInput.value : '';
                    return fetchJson(button.dataset.verifyUrl, payload);
                })
                .then(function (data) {
                    showStatus(status, data.message || 'Passkey berhasil ditambahkan.', 'success');
                    window.setTimeout(function () {
                        window.location.reload();
                    }, 700);
                })
                .catch(function (error) {
                    showStatus(status, error.message || 'Passkey gagal ditambahkan.', 'error');
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    }

    function bindLogin() {
        var button = document.getElementById('passkeyLoginButton');
        if (!button) return;

        var status = document.getElementById('passkeyLoginStatus');
        var emailInput = document.querySelector('input[name="email"]');

        button.addEventListener('click', function () {
            var email = emailInput ? emailInput.value.trim() : '';
            if (!email) {
                showStatus(status, 'Isi email terlebih dahulu.', 'error');
                emailInput && emailInput.focus();
                return;
            }

            button.disabled = true;
            showStatus(status, 'Meminta verifikasi passkey...', 'success');

            try {
                ensureSupported();
            } catch (error) {
                button.disabled = false;
                showStatus(status, error.message, 'error');
                return;
            }

            fetchJson(button.dataset.optionsUrl, { email: email })
                .then(function (options) {
                    return navigator.credentials.get({ publicKey: preparePublicKey(options.publicKey) });
                })
                .then(function (credential) {
                    return fetchJson(button.dataset.verifyUrl, serializeCredential(credential));
                })
                .then(function (data) {
                    showStatus(status, data.message || 'Login berhasil.', 'success');
                    window.location.href = data.redirect || '/dashboard';
                })
                .catch(function (error) {
                    showStatus(status, error.message || 'Login passkey gagal.', 'error');
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindRegister();
        bindLogin();
    });
})();
