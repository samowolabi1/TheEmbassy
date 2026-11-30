{{-- Name and phone on each Welfare page form, ready filled for people who are signed in. --}}
@php($mine = old('_form') === $form)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="welfare-form__row">
    <label class="field">Your name
        <input type="text" name="name" maxlength="100" autocomplete="name" value="{{ $mine ? old('name') : $you['name'] }}" required>
    </label>
    <label class="field">Phone
        <input type="tel" name="phone" maxlength="40" autocomplete="tel" inputmode="tel" value="{{ $mine ? old('phone') : $you['phone'] }}" required>
    </label>
</div>
<label class="field">Email (optional)
    <input type="email" name="email" maxlength="255" autocomplete="email" value="{{ $mine ? old('email') : $you['email'] }}">
</label>
