<label class="field">Name
    <input type="text" name="name" value="{{ $course->name }}" required maxlength="80" placeholder="e.g. Marriage class">
</label>
<label class="field">About it (optional)
    <textarea name="description" maxlength="500" rows="2">{{ $course->description }}</textarea>
</label>
<label class="login__remember"><input type="checkbox" name="is_active" value="1" @checked($course->is_active)>Running: new classes can use it</label>
