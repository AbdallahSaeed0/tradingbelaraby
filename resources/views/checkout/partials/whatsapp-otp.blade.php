{{--
    WhatsApp code step under the phone field at checkout. The pay button stays usable: while the
    number is not confirmed it leads here (the server checks again when the order is placed).
    Needs: $user, $pendingOtp (code already sent in this session, or null)
--}}
<div class="col-12 mb-3" id="waOtp">
    <div class="alert alert-success py-2 mb-0 d-none" data-wa-verified tabindex="-1">
        <i class="fab fa-whatsapp me-1" aria-hidden="true"></i>{{ custom_trans('Your WhatsApp number has been verified.', 'front') }}
    </div>
    <div class="border rounded-3 p-3" data-wa-pending>
        <p class="small mb-2">{{ custom_trans('Confirm your WhatsApp number with a code before you pay.', 'front') }}</p>
        <button type="button" class="btn btn-success" data-wa-send>
            <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true" data-wa-spinner></span>
            <i class="fab fa-whatsapp me-1" aria-hidden="true"></i><span data-wa-send-text>{{ custom_trans('Send the code', 'front') }}</span>
        </button>
        <div class="mt-3 d-none" data-wa-code-row>
            <label for="wa_code" class="form-label">{{ custom_trans('Verification Code', 'front') }}</label>
            <div class="input-group" style="max-width: 320px;">
                <input type="text" id="wa_code" class="form-control text-center" dir="ltr"
                    inputmode="numeric" autocomplete="one-time-code" placeholder="000000" aria-describedby="wa_message">
                <button type="button" class="btn btn-primary" data-wa-verify>
                    <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true" data-wa-spinner></span>{{ custom_trans('Confirm', 'front') }}
                </button>
            </div>
        </div>
        <div class="small mt-2" id="wa_message" data-wa-message role="status"></div>
    </div>
</div>

@php
    $waOtp = [
        'verified' => (string) $user->whatsapp_verified_phone,
        'pending' => $pendingOtp,
        'send' => route('checkout.whatsapp.send'),
        'verify' => route('checkout.whatsapp.verify'),
        'status' => route('checkout.whatsapp.status'),
        'token' => csrf_token(),
        'sendLabel' => custom_trans('Send the code', 'front'),
        'resendLabel' => custom_trans('Send a new code', 'front'),
        'confirmFirst' => custom_trans('Confirm your WhatsApp number with a code before you pay.', 'front'),
        'sentLabel' => custom_trans('We sent a 6-digit code to your WhatsApp. It is valid for 10 minutes.', 'front'),
        'badNumber' => custom_trans('Please enter a valid phone number for the selected country.', 'front'),
        'badCode' => custom_trans('Please enter the 6-digit code.', 'front'),
        'error' => custom_trans('An unexpected error occurred. Please try again later.', 'front'),
        'late' => custom_trans('No code yet? Make sure this number is on WhatsApp, or contact us on 201027254087.', 'front'),
    ];
@endphp
@push('styles')
    <style>
        #phone, #waOtp .btn, #waOtp .form-control { min-height: 44px; }
    </style>
@endpush
@push('scripts')
    <script>
        (function () {
            const cfg = @json($waOtp);
            const box = document.getElementById('waOtp');
            const phone = document.getElementById('phone');
            const payHint = document.getElementById('waPayHint');
            if (!box || !phone || !phone.form) return;

            const el = name => box.querySelector('[data-wa-' + name + ']');
            const sendBtn = el('send'), sendText = el('send-text'), verifyBtn = el('verify');
            const codeRow = el('code-row'), message = el('message'), code = document.getElementById('wa_code');
            const latin = text => text.replace(/[\u0660-\u0669\u06F0-\u06F9]/g, d => d.charCodeAt(0) & 15);
            const digits = text => latin(text).replace(/\D/g, '');

            let verified = cfg.verified, busy = false, statusTimer = null;
            let sentTo = null, waitUntil = 0;      // the number the last code went to
            let messageFor = null;                 // messages are about one number: hidden once it changes

            const picker = () => window.intlTelInputGlobals && window.intlTelInputGlobals.getInstance(phone);

            // Full international number from the country picker (or what was typed if it did not load)
            function number() {
                const typed = latin(phone.value).trim();
                return typed && picker() ? picker().getNumber() : typed;
            }

            function say(text, ok) {
                messageFor = digits(number());
                message.textContent = text || '';
                message.className = 'small mt-2 ' + (ok ? 'text-success' : 'text-danger');
                const field = codeRow.classList.contains('d-none') ? phone : code;
                [phone, code].forEach(f => f.removeAttribute('aria-invalid'));
                if (text && !ok) field.setAttribute('aria-invalid', 'true');
            }

            function refresh() {
                const current = digits(number());
                const ok = current !== '' && current === verified;
                const sent = sentTo !== null && sentTo === current;
                el('verified').classList.toggle('d-none', !ok);
                el('pending').classList.toggle('d-none', ok);
                if (payHint) payHint.classList.toggle('d-none', ok);
                codeRow.classList.toggle('d-none', !sent);
                if (message.textContent && messageFor !== current) say('');

                const left = sent ? Math.ceil((waitUntil - Date.now()) / 1000) : 0;
                sendBtn.disabled = busy || left > 0;
                verifyBtn.disabled = busy;
                sendText.textContent = (sent ? cfg.resendLabel : cfg.sendLabel) + (left > 0 ? ' (' + left + ')' : '');
                return ok;
            }

            function goToStep() {
                const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                box.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
                const target = !codeRow.classList.contains('d-none') ? code : (sendBtn.disabled ? phone : sendBtn);
                target.focus({ preventScroll: true });
            }

            async function post(url, body) {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token },
                    body: JSON.stringify(body),
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) return data;
                const first = data.errors && Object.values(data.errors)[0];
                throw new Error((first && first[0]) || (response.status === 422 && data.message) || cfg.error);
            }

            function watchDelivery() {
                clearInterval(statusTimer);
                let checks = 0;
                statusTimer = setInterval(async function () {
                    const waiting = sentTo && sentTo === digits(number()) && sentTo !== verified;
                    if (++checks > 10 || !sentTo) {
                        clearInterval(statusTimer);
                        if (waiting && !code.value) say(cfg.late);
                        return;
                    }
                    try {
                        const data = await (await fetch(cfg.status, { headers: { 'Accept': 'application/json' } })).json();
                        if (data.failed && waiting) {
                            clearInterval(statusTimer);
                            sentTo = null;
                            refresh();
                            say(data.message);
                        }
                    } catch (e) { /* next check */ }
                }, 4000);
            }

            async function run(button, action) {
                if (busy) return;
                const spinner = button.querySelector('[data-wa-spinner]');
                busy = true;
                spinner.classList.remove('d-none');
                button.setAttribute('aria-busy', 'true');
                refresh();
                try { await action(); } catch (e) { say(e instanceof TypeError ? cfg.error : e.message); }
                busy = false;
                spinner.classList.add('d-none');
                button.removeAttribute('aria-busy');
                refresh();
            }

            sendBtn.addEventListener('click', function () {
                const to = number();
                // Obvious typing mistakes never reach the server (it checks as well)
                if (to && window.intlTelInputUtils && picker() && !picker().isValidNumber()) {
                    say(cfg.badNumber);
                    phone.focus();
                    return;
                }
                run(sendBtn, async function () {
                    const data = await post(cfg.send, { phone: to });
                    if (data.verified) { verified = digits(to); return; }
                    sentTo = digits(to);
                    waitUntil = Date.now() + data.wait * 1000;
                    code.value = '';
                    refresh();
                    say(data.message, true);
                    code.focus();
                    watchDelivery();
                });
            });

            function verify() {
                if (code.value.length !== 6) {
                    say(cfg.badCode);
                    code.focus();
                    return;
                }
                run(verifyBtn, async function () {
                    const to = number();
                    await post(cfg.verify, { phone: to, code: code.value });
                    clearInterval(statusTimer);
                    verified = digits(to);
                    refresh();
                    el('verified').focus({ preventScroll: true });
                });
            }
            verifyBtn.addEventListener('click', verify);
            code.addEventListener('input', function () {
                // Arabic digits and pasted spaces are fine; keep the first six digits
                const clean = digits(code.value).slice(0, 6);
                if (clean !== code.value) code.value = clean;
                if (code.getAttribute('aria-invalid')) say('');
            });
            code.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); verify(); }
            });

            // Paying before the number is confirmed leads to this step instead
            phone.form.addEventListener('submit', function (e) {
                if (refresh()) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                say(cfg.confirmFirst);
                goToStep();
            }, true);
            if (payHint) payHint.addEventListener('click', function (e) { e.preventDefault(); goToStep(); });

            phone.setAttribute('aria-describedby', 'phone-error wa_message');
            if (cfg.pending) {
                sentTo = digits(cfg.pending.phone);
                waitUntil = Date.now() + cfg.pending.wait * 1000;
                if (sentTo === digits(number())) say(cfg.sentLabel, true);
                watchDelivery();
            }
            refresh();
            setInterval(refresh, 500); // the country picker loads later and changes the number by itself
        })();
    </script>
@endpush
