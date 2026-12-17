<x-layouts.panel title="Edit category" :heading="'Edit '.$category->name">
    <a href="{{ route('admin.categories.index') }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> Categories
    </a>

    <div class="card border-0" style="max-width: 36rem;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" novalidate>
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $category->name) }}"
                           class="form-control @error('name') is-invalid @enderror" maxlength="100" required autofocus>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-4">
                    <label for="description" class="form-label">Description <span class="text-body-secondary">(optional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="500"
                              class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary">Save category</button>
            </form>
        </div>
    </div>
</x-layouts.panel>
