<label class="field">What it's for
    <input type="text" name="title" value="{{ $need->title }}" required maxlength="120" placeholder="e.g. Hospital bill for a member's surgery">
</label>
<label class="field">A little more (never anyone's name)
    <textarea name="description" maxlength="600" rows="3" placeholder="e.g. A mother of three needs help with a hospital bill after an operation.">{{ $need->description }}</textarea>
</label>
<div class="form-row">
    <label class="field">Target in naira (optional)
        <input type="number" name="target" min="1" inputmode="numeric" value="{{ $need->target ? intdiv($need->target, 100) : '' }}" placeholder="e.g. 250000">
    </label>
    <label class="field">Given by cash or transfer
        <input type="number" name="received_offline" min="0" inputmode="numeric" value="{{ intdiv((int) $need->received_offline, 100) ?: '' }}" placeholder="0">
    </label>
</div>
<div class="form-row">
    <label class="field">Status
        <select name="status">
            @foreach (\App\Models\WelfareNeed::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(($need->status ?? 'open') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Order on the page
        <input type="number" name="position" min="0" max="999" value="{{ $need->position ?? 0 }}">
    </label>
</div>
