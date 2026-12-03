<label class="field">What's needed
    <input type="text" name="title" value="{{ $need->title }}" required maxlength="120" placeholder="e.g. 100 plastic chairs for the main hall">
</label>
<label class="field">A little more (optional)
    <textarea name="description" maxlength="800" rows="2" placeholder="Why it's needed, and what it will do">{{ $need->description }}</textarea>
</label>
<div class="form-row">
    <label class="field">Gifts go to
        <select name="fund_id" required>
            @foreach ($funds as $f)
                <option value="{{ $f->id }}" @selected($need->fund_id === $f->id)>{{ $f->name }}{{ $f->online ? '' : ' (transfer only)' }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Target in naira (optional)
        <input type="number" name="target" min="1" inputmode="numeric" value="{{ $need->target ? intdiv($need->target, 100) : '' }}" placeholder="e.g. 750000">
    </label>
</div>
<label class="field">Given by cash or transfer, in naira
    <input type="number" name="received_offline" min="0" inputmode="numeric" value="{{ intdiv((int) $need->received_offline, 100) ?: '' }}" placeholder="0">
</label>
<label class="login__remember"><input type="checkbox" name="accepts_items" value="1" @checked($need->accepts_items)>People can provide the item itself</label>
<div class="form-row">
    <label class="field">How many (optional)
        <input type="number" name="quantity" min="1" inputmode="numeric" value="{{ $need->quantity }}" placeholder="e.g. 100">
    </label>
    <label class="field">Counted in (optional)
        <input type="text" name="unit" value="{{ $need->unit }}" maxlength="30" placeholder="e.g. chairs">
    </label>
</div>
<div class="form-row">
    <label class="field">Status
        <select name="status">
            @foreach (\App\Models\ChurchNeed::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(($need->status ?? 'open') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Order on the page
        <input type="number" name="position" min="0" max="999" value="{{ $need->position ?? 0 }}">
    </label>
</div>
<label class="field">Photo (optional)
    <input type="file" name="photo" accept="image/*">
</label>
@if ($need->photo_path)
    <label class="login__remember"><input type="checkbox" name="remove_photo" value="1">Remove the photo</label>
@endif
