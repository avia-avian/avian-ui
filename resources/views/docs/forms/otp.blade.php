@php
    $props = [
        ['name', 'string|null', 'null', 'Name of the hidden input that submits the whole code.'],
        ['id', 'string|null', 'null', 'Id of the first box (the label points at it).'],
        ['value', 'string|null', 'null', 'Starting code. Old input wins over it.'],
        ['length', 'int', '6', 'Number of boxes, from 1 to 12.'],
        ['type', 'string', "'numeric'", 'numeric (digits only) or alphanumeric (letters, upper-cased, and digits).'],
        ['mask', 'bool', 'false', 'Hides the characters like a password.'],
        ['group', 'int|null', 'null', 'Puts a gap after every so many boxes, e.g. :group="3" for 123 456.'],
        ['label', 'string|null', 'null', 'Field label.'],
        ['hint', 'string|null', 'null', 'Helper text under the boxes.'],
        ['size', 'string|null', 'null', 'sm or lg.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors.'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label; the browser blocks submit until every box is filled.'],
        ['disabled', 'bool', 'false', 'Disables every box; nothing is submitted.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the boxes, without label, hint or error.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'code' => <<<'BLADE'
                <x-avian::otp name="code" label="Verification code" hint="We sent a 6-digit code to your phone." required />

                $request->validate(['code' => ['required', 'digits:6']]);
                BLADE,
        ],
        [
            'title' => 'Submit when complete',
            'text' => 'When the last box is filled the field dispatches aui-otp-complete with { value }.',
            'code' => <<<'BLADE'
                <x-avian::form action="{{ route('verify') }}">
                    <x-avian::otp name="code" label="Verification code" x-on:aui-otp-complete="$el.closest('form').requestSubmit()" />
                </x-avian::form>
                BLADE,
        ],
        [
            'title' => 'Masked PIN and grouped voucher',
            'code' => <<<'BLADE'
                <x-avian::otp name="pin" label="PIN" :length="4" mask />
                <x-avian::otp name="voucher" label="Voucher" :length="8" type="alphanumeric" :group="4" />

                $request->validate(['voucher' => ['required', 'alpha_num:ascii', 'size:8']]);
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'Bind the code and verify as soon as it is complete.',
            'code' => <<<'BLADE'
                public string $code = '';

                public function verify(): void
                {
                    $this->validate(['code' => ['required', 'digits:6']]);
                    // ...
                }

                <x-avian::otp wire:model="code" label="Verification code" x-on:aui-otp-complete="$wire.verify()" />
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'OTP', 'subtitle' => 'One-time code boxes'])
<p class="aui-showcase-lead">
    A one-time code field with one box per character, for SMS or email verification codes, PINs and vouchers.
    The boxes are for typing only; a single hidden input submits the whole code as <code>name</code>.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <div class="aui-stack">
            <x-avian::otp name="otp_code" label="Verification code" hint="We sent a 6-digit code to +62 812-xxxx-1234." />
            <x-avian::otp name="otp_grouped" label="Grouped (3 + 3)" :group="3" value="482" />
            <x-avian::otp name="otp_small" label="Small" size="sm" :length="4" />
            <x-avian::otp name="otp_large" label="Large" size="lg" :length="4" />
        </div>

        <div class="aui-stack">
            <x-avian::otp name="otp_pin" label="PIN (masked)" :length="4" mask required />
            <x-avian::otp name="otp_voucher" label="Voucher code" :length="8" type="alphanumeric" :group="4" value="AVIA2026" />
            <x-avian::otp name="otp_disabled" label="Disabled" :length="4" value="1234" disabled />
            <x-avian::otp name="otp_error" label="Verification code" value="123456" error="The code is invalid or has expired." />
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>Typing moves to the next box, Backspace on an empty box goes back, and the arrow keys move between boxes.</li>
        <li>Pasting a code, or the phone's SMS autofill on the first box (<code>autocomplete="one-time-code"</code>), fills every box at once.</li>
        <li>When the last box is filled the field dispatches <code>aui-otp-complete</code> with <code>{ value }</code>, so a form can submit itself.</li>
        <li>Characters that do not fit <code>type</code> are dropped; alphanumeric codes are upper-cased.</li>
        <li>With Livewire, <code>wire:model</code> binds the code string through Alpine's <code>x-modelable</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
