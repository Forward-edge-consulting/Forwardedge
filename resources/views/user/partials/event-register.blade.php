@php
    use Illuminate\Support\Facades\Crypt;
    use Illuminate\Support\Str;

    $form = $event->ctaForm ?: \App\Support\PageTemplates::registrationForm();
    $formId = 'fe-reg-' . $event->id;
    $consentRequired = (bool) $form->setting('consent_required');
    $left = $event->seatsLeft();
@endphp
<p class="fe-form-help" style="margin-bottom:16px">
    <strong>₦{{ number_format((float) $event->price) }}</strong> per person, paid by bank transfer through Paystack.
    @if ($left !== null && $left <= 10) Only {{ $left }} {{ Str::plural('seat', $left) }} left. @endif
</p>
@if (session('error'))<div class="fe-form-feedback" role="alert" style="margin-bottom:16px">{{ session('error') }}</div>@endif

<form id="{{ $formId }}" class="fe-form" method="POST" action="{{ route('events.register.submit', $event->slug) }}" novalidate>
    @csrf
    <input type="hidden" name="_ts" value="{{ Crypt::encryptString((string) time()) }}">
    <input type="text" name="hp_field" tabindex="-1" autocomplete="off" class="fe-form-hp" aria-hidden="true">

    @foreach ($form->fields as $f)
        @continue($f['type'] === 'slot')
        @php $id = $formId . '_' . $f['key']; $name = 'answers[' . $f['key'] . ']'; $old = old('answers.' . $f['key']); $err = $errors->first('answers.' . $f['key']); @endphp
        <div class="fe-form-field">
            @if (in_array($f['type'], ['radio', 'checkbox'], true))
                <fieldset>
                    <legend class="fe-form-label">{{ $f['label'] }}@if ($f['required']) <span aria-hidden="true">*</span>@endif</legend>
                    @foreach ($f['options'] as $i => $option)
                        <label class="fe-form-choice" for="{{ $id }}_{{ $i }}">
                            <input id="{{ $id }}_{{ $i }}" type="{{ $f['type'] }}" name="{{ $name }}{{ $f['type'] === 'checkbox' ? '[]' : '' }}" value="{{ $option }}"
                                   @checked(is_array($old) ? in_array($option, $old, true) : $old === $option)>
                            <span>{{ $option }}</span>
                        </label>
                    @endforeach
                </fieldset>
            @else
                <label class="fe-form-label" for="{{ $id }}">{{ $f['label'] }}@if ($f['required']) <span aria-hidden="true">*</span>@endif</label>
                @if ($f['type'] === 'textarea')
                    <textarea id="{{ $id }}" name="{{ $name }}" rows="4" maxlength="5000" @required($f['required'])>{{ $old }}</textarea>
                @elseif ($f['type'] === 'select')
                    <select id="{{ $id }}" name="{{ $name }}" class="fe-native" @required($f['required'])>
                        <option value="">Choose…</option>
                        @foreach ($f['options'] as $option)<option value="{{ $option }}" @selected($old === $option)>{{ $option }}</option>@endforeach
                    </select>
                @else
                    <input id="{{ $id }}" type="{{ $f['type'] === 'count' ? 'number' : (in_array($f['type'], ['email', 'tel', 'number', 'date'], true) ? $f['type'] : 'text') }}" name="{{ $name }}"
                           value="{{ is_string($old) ? $old : '' }}" placeholder="{{ $f['placeholder'] ?? '' }}" @required($f['required'])
                           @if ($f['type'] === 'count') min="1" step="1" inputmode="numeric" @endif
                           @if ($f['type'] === 'email') autocomplete="email" inputmode="email" @endif
                           @if ($f['type'] === 'tel') autocomplete="tel" inputmode="tel" @endif>
                @endif
            @endif
            @if (!empty($f['help']))<div class="fe-form-help">{{ $f['help'] }}</div>@endif
            @if ($err)<div class="fe-form-error" role="alert">{{ $err }}</div>@endif
        </div>
    @endforeach

    @if ($consentRequired)
        <div class="fe-form-field">
            <label class="fe-form-choice fe-form-consent">
                <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                <span>{{ $form->setting('consent_text') }}</span>
            </label>
            @if ($errors->has('consent'))<div class="fe-form-error" role="alert">{{ $errors->first('consent') }}</div>@endif
        </div>
    @endif

    <div class="fe-form-field">
        <label class="fe-form-choice">
            <input type="checkbox" name="marketing_optin" value="1" @checked(old('marketing_optin'))>
            <span>{{ \App\Models\EventOrder::MARKETING_TEXT }} (optional)</span>
        </label>
    </div>

    <x-turnstile />

    <button type="submit" class="fe-form-button"><span class="fe-btn-label">{{ $d['button_text'] ?? 'Continue to pay by bank transfer' }}</span></button>
    <p class="fe-form-help" style="margin-top:12px">You will be taken to Paystack to get the account number for your transfer. Your seat is confirmed once the transfer is received.</p>
</form>
