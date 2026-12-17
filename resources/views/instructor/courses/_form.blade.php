{{-- Shared by the create and edit course pages. --}}
<div class="mb-3">
    <label for="title" class="form-label">Title</label>
    <input type="text" id="title" name="title" value="{{ old('title', $course->title) }}"
           class="form-control @error('title') is-invalid @enderror" maxlength="255" required autofocus>
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label">Description</label>
    <textarea id="description" name="description" rows="6"
              class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $course->description) }}</textarea>
    <div class="form-text">What will students learn? Who is this course for?</div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-7">
        <label for="category_id" class="form-label">Category</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Choose a category…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $course->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-5">
        <label for="price" class="form-label">Price (BDT)</label>
        <div class="input-group has-validation">
            <span class="input-group-text">৳</span>
            <input type="number" id="price" name="price" value="{{ old('price', $course->exists ? (float) $course->price : '') }}"
                   class="form-control @error('price') is-invalid @enderror" min="0" step="0.01" required>
            @error('price')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text">Enter 0 for a free course.</div>
    </div>
</div>

<div class="mb-4">
    <label for="thumbnail" class="form-label">Thumbnail <span class="text-body-secondary">(optional)</span></label>
    @if ($course->thumbnail)
        <div class="d-flex align-items-center gap-3 mb-2">
            <div style="width: 8rem;"><x-course-thumbnail :course="$course" /></div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="remove_thumbnail" name="remove_thumbnail">
                <label class="form-check-label small" for="remove_thumbnail">Remove current thumbnail</label>
            </div>
        </div>
    @endif
    <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp"
           class="form-control @error('thumbnail') is-invalid @enderror">
    <div class="form-text">JPG, PNG or WEBP, up to 2 MB. A wide (16:9) image looks best.</div>
    @error('thumbnail')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
