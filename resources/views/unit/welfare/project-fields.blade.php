<label class="field">Name
    <input type="text" name="title" value="{{ $project->title }}" required maxlength="120" placeholder="e.g. Christmas outreach to the community">
</label>
<label class="field">About it
    <textarea name="summary" maxlength="1000" rows="3">{{ $project->summary }}</textarea>
</label>
<div class="form-row">
    <label class="field">Starts <input type="date" name="starts_on" value="{{ $project->starts_on?->toDateString() }}"></label>
    <label class="field">Ends (optional) <input type="date" name="ends_on" value="{{ $project->ends_on?->toDateString() }}"></label>
</div>
<div class="form-row">
    <label class="field">Status
        <select name="status">
            @foreach (\App\Models\WelfareProject::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(($project->status ?? 'upcoming') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Photo album (optional)
        <select name="gallery_album_id">
            <option value="">None</option>
            @foreach ($albums as $album)
                <option value="{{ $album->id }}" @selected($project->gallery_album_id === $album->id)>{{ $album->title }}</option>
            @endforeach
        </select>
    </label>
</div>
<label class="field">Photo (optional)
    <input type="file" name="photo" accept="image/*">
</label>
@if ($project->photo_path)
    <label class="login__remember"><input type="checkbox" name="remove_photo" value="1">Remove the photo</label>
@endif
<label class="login__remember"><input type="checkbox" name="is_published" value="1" @checked($project->is_published ?? true)>Show it on the Welfare page</label>
