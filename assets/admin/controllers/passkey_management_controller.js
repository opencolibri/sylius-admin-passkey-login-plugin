import { Controller } from '@hotwired/stimulus';
import { isCancellation, isWebauthnSupported, postJson, showError } from '../passkey/webauthn';

/**
 * Passkey section of the admin user page: adds and deletes the passkeys of the logged-in admin.
 */
export default class extends Controller {
    static targets = ['name', 'add', 'error'];

    static values = {
        optionsUrl: String,
        resultUrl: String,
        messageUnsupported: String,
        messageCancelled: String,
        messageAlreadyRegistered: String,
        messageGeneric: String,
    };

    connect() {
        if (isWebauthnSupported() || !this.hasAddTarget) {
            return;
        }

        this.addTargets.forEach((button) => {
            button.disabled = true;
        });
        this.showError(this.messageUnsupportedValue);
    }

    async add(event) {
        event.preventDefault();

        const button = event.currentTarget;
        button.disabled = true;
        this.showError('');

        try {
            const optionsJson = await postJson(this.optionsUrlValue, {});
            const publicKey = PublicKeyCredential.parseCreationOptionsFromJSON(optionsJson);
            const credential = await navigator.credentials.create({ publicKey });
            await postJson(this.resultUrlValue, { ...credential.toJSON(), name: this.hasNameTarget ? this.nameTarget.value : '' });

            window.location.reload();
        } catch (error) {
            this.showError(this.errorMessageFor(error));
            button.disabled = false;
        }
    }

    /** Enter in the name field adds the passkey instead of submitting the admin user form. */
    addOnEnter(event) {
        event.preventDefault();

        if (this.hasAddTarget && !this.addTarget.disabled) {
            this.addTarget.click();
        }
    }

    async delete(event) {
        event.preventDefault();

        const { url, csrfToken, confirm } = event.params;
        if (!window.confirm(confirm)) {
            return;
        }

        const button = event.currentTarget;
        button.disabled = true;
        this.showError('');

        try {
            const body = new FormData();
            body.append('_csrf_token', csrfToken);

            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body,
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            window.location.reload();
        } catch (error) {
            this.showError(`${this.messageGenericValue} ${error.message}`);
            button.disabled = false;
        }
    }

    errorMessageFor(error) {
        if (isCancellation(error)) {
            return this.messageCancelledValue;
        }
        if (error.name === 'InvalidStateError') {
            return this.messageAlreadyRegisteredValue;
        }

        return `${this.messageGenericValue} ${error.message}`;
    }

    showError(message) {
        if (this.hasErrorTarget) {
            showError(this.errorTarget, message);
        }
    }
}
