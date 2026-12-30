{{--
    WhatsApp code step under the phone field at checkout. The pay button stays locked until the
    number is confirmed (the server checks it again when the order is placed).
    Needs: $user
--}}
<div class="col-12 mb-3" id="waOtp">
    <div class="alert alert-success py-2 mb-0 d-none" data-wa-verified>
        <i class="fab fa-whatsapp me-1"></i>{{ custom_trans('Your WhatsApp number has been verified.', 'front') }}
    </div>
    <div class="border rounded-3 p-3" data-wa-pending>
        <p class="small mb-2">{{ custom_trans('Confirm your WhatsApp number with a code to open the payment button.', 'front') }}</p>
        <button type="button" class="btn btn-success" data-wa-send>
            <i class="fab fa-whatsapp me-1"></i><span>{{ custom_trans('Send the code', 'front') }}</span>
        </button>
        <div class="mt-3 d-none" data-wa-code-row>
            <label for="wa_code" class="form-label">{{ custom_trans('Verification Code', 'front') }}</label>
            <div class="input-group" style="max-width: 320px;">
                <input type="text" id="wa_code" class="form-control text-center" dir="ltr" maxlength="6"
                    inputmode="numeric" autocomplete="one-time-code" placeholder="000000">
                <button type="button" class="btn btn-primary" data-wa-verify>{{ custom_trans('Confirm', 'front') }}</button>
            </div>
        </div>
        <div class="small mt-2" data-wa-message role="status"></div>
    </div>
</div>

@php
    $waOtp = [
        'verified' => (string) $user->whatsapp_verified_phone,
        'send' => route('checkout.whatsapp.send'),
        'verify' => route('checkout.whatsapp.verify'),
        'status' => route('checkout.whatsapp.status'),
        'token' => csrf_token(),
        'sendLabel' => custom_trans('Send the code', 'front'),
        'resendLabel' => custom_trans('Send a new code', 'front'),
        'error' => custom_trans('An unexpected error occurred. Please try again later.', 'front'),
        'late' => custom_trans('No code yet? Make sure this number is on WhatsApp, or contact us on 201027254087.', 'front'),
    ];
@endphp
@push('scripts')
    <script>
        (function () {
            const cfg = @json($waOtp);
            const box = document.getElementById('waOtp');
            const phone = document.getElementById('phone');
            const payBtn = document.querySelector('.complete-purchase-btn');
            const payHint = document.getElementById('waPayHint');
            if (!box || !phone || !payBtn) return;

            const el = name => box.querySelector('[data-wa-' + name + ']');
            const sendBtn = el('send'), sendText = sendBtn.querySelector('span'), verifyBtn = el('verify');
            const codeRow = el('code-row'), message = el('message'), code = document.getElementById('wa_code');
            let verified = cfg.verified, sentTo = null, waitUntil = 0, statusTimer = null, busy = false;

            // Full international number from the country picker (or what was typed if it did not load)
            function number() {
                const picker = window.intlTelInputGlobals && window.intlTelInputGlobals.getInstance(phone);
                return phone.value.trim() ? (picker ? picker.getNumber() : phone.value.trim()) : '';
            }
            const digits = value => value.replace(/\D/g, '');

            function say(text, ok) {
                message.textContent = text || '';
                message.className = 'small mt-2 ' + (ok ? 'text-success' : 'text-danger');
            }

            function refresh() {
                const current = digits(number());
                const ok = current !== '' && current === verified;
                el('verified').classList.toggle('d-none', !ok);
                el('pending').classList.toggle('d-none', ok);
                if (payHint) payHint.classList.toggle('d-none', ok);
                if (payBtn.dataset.waLocked !== String(!ok)) {
                    payBtn.dataset.waLocked = String(!ok);
                    payBtn.disabled = !ok;
                }
                // Number changed after a code was sent: that code belongs to the old number
                if (sentTo && sentTo !== current) {
                    sentTo = null;
                    waitUntil = 0;
                    clearInterval(statusTimer);
                    codeRow.classList.add('d-none');
                    code.value = '';
                    say('');
                }
                const left = Math.ceil((waitUntil - Date.now()) / 1000);
                sendBtn.disabled = busy || left > 0;
                sendText.textContent = (sentTo ? cfg.resendLabel : cfg.sendLabel) + (left > 0 ? ' (' + left + ')' : '');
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
                    if (++checks > 10 || !sentTo) {
                        clearInterval(statusTimer);
                        if (sentTo && digits(number()) !== verified && !code.value) say(cfg.late);
                        return;
                    }
                    try {
                        const data = await (await fetch(cfg.status, { headers: { 'Accept': 'application/json' } })).json();
                        if (data.failed && sentTo) {
                            clearInterval(statusTimer);
                            codeRow.classList.add('d-none');
                            waitUntil = 0;
                            say(data.message);
                        }
                    } catch (e) { /* next check */ }
                }, 4000);
            }

            async function run(action) {
                if (busy) return;
                busy = true;
                refresh();
                try { await action(); } catch (e) { say(e instanceof TypeError ? cfg.error : e.message); }
                busy = false;
                refresh();
            }

            sendBtn.addEventListener('click', () => run(async function () {
                const to = number();
                say('');
                const data = await post(cfg.send, { phone: to });
                if (data.verified) { verified = digits(to); return; }
                sentTo = digits(to);
                waitUntil = Date.now() + 60000;
                codeRow.classList.remove('d-none');
                code.value = '';
                code.focus();
                say(data.message, true);
                watchDelivery();
            }));

            const verify = () => run(async function () {
                const to = number();
                await post(cfg.verify, { phone: to, code: code.value.trim() });
                clearInterval(statusTimer);
                verified = digits(to);
            });
            verifyBtn.addEventListener('click', verify);
            code.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); verify(); }
            });

            refresh();
            setInterval(refresh, 500); // the country picker loads later and changes the number by itself
        })();
    </script>
@endpush
