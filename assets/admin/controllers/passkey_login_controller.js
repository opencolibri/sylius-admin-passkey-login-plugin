import { Controller } from '@hotwired/stimulus';
import { isCancellation, isWebauthnSupported, postJson, showError } from '../passkey/webauthn';

/**
 * "Sign in with a passkey" button of the admin login page.
 */
export default class extends Controller {
    static targets = ['button', 'error'];

    static values = {
        optionsUrl: String,
        resultUrl: String,
        messageCancelled: String,
        messageFailed: String,
    };

    connect() {
        // The block is rendered hidden, so browsers without passkey support never see the button.
        this.element.classList.toggle('d-none', !isWebauthnSupported());
    }

    async login(event) {
        event.preventDefault();

        const button = this.hasButtonTarget ? this.buttonTarget : event.currentTarget;
        button.disabled = true;
        this.showError('');

        try {
            const optionsJson = await postJson(this.optionsUrlValue, {});
            const publicKey = PublicKeyCredential.parseRequestOptionsFromJSON(optionsJson);
            const credential = await navigator.credentials.get({ publicKey });
            const result = await postJson(this.resultUrlValue, credential.toJSON());

            window.location.assign(result.redirect);
        } catch (error) {
            this.showError(isCancellation(error) ? this.messageCancelledValue : this.messageFailedValue);
            button.disabled = false;
        }
    }

    showError(message) {
        if (this.hasErrorTarget) {
            showError(this.errorTarget, message);
        }
    }
}
