<div class="form-row">
    <label class="field">Item
        <input type="text" name="name" value="{{ $item->name }}" required maxlength="80" placeholder="e.g. Rice">
    </label>
    <label class="field">Counted in (optional)
        <input type="text" name="unit" value="{{ $item->unit }}" maxlength="30" placeholder="e.g. bags, cartons, packs">
    </label>
</div>
<div class="form-row">
    <label class="field">How many we need
        <input type="number" name="needed" min="1" inputmode="numeric" value="{{ $item->needed }}" placeholder="Empty: always welcome">
    </label>
    <label class="field">Already have
        <input type="number" name="received_extra" min="0" inputmode="numeric" value="{{ $item->received_extra ?: '' }}" placeholder="0"> 
        <span class="field__hint">Brought in without a promise online</span>
    </label>
</div>
<label class="field">Order on the page
    <input type="number" name="position" min="0" max="999" value="{{ $item->position ?? 0 }}">
</label>
<label class="login__remember"><input type="checkbox" name="urgent" value="1" @checked($item->urgent)>Urgent: show it first</label>
<label class="login__remember"><input type="checkbox" name="is_active" value="1" @checked($item->is_active ?? true)>Show it on the Welfare page</label>
