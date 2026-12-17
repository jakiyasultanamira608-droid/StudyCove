<x-layouts.panel title="Categories">
    <div class="row g-4">
        <div class="col-xl-4 order-xl-2">
            <div class="card border-0 surface-sand">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">Add a category</h2>
                    <form method="POST" action="{{ route('admin.categories.store') }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   class="form-control @error('name') is-invalid @enderror" maxlength="100" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description <span class="text-body-secondary">(optional)</span></label>
                            <textarea id="description" name="description" rows="3" maxlength="500"
                                      class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Add category</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8 order-xl-1">
            <div class="card border-0">
                <div class="card-body p-0">
                    @if ($categories->isEmpty())
                        <div class="text-center text-body-secondary p-5">
                            <i class="bi bi-tags fs-1 d-block mb-2"></i>
                            No categories yet. Add the first one.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-soft">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Category</th>
                                        <th class="text-center">Courses</th>
                                        <th class="pe-4"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($categories as $category)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-semibold">{{ $category->name }}</div>
                                                @if ($category->description)
                                                    <div class="small text-body-secondary">{{ $category->description }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ $category->courses_count }}</td>
                                            <td class="text-end pe-4">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="{{ route('admin.categories.edit', $category) }}" class="icon-button" title="Edit" aria-label="Edit {{ $category->name }}">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    @if ($category->courses_count === 0)
                                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                                              onsubmit="return confirm({{ Js::from('Delete the category "'.$category->name.'"?') }});">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="icon-button" title="Delete" aria-label="Delete {{ $category->name }}">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="icon-button opacity-25" title="Categories with courses cannot be deleted"><i class="bi bi-trash"></i></span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="mt-4">{{ $categories->links() }}</div>
        </div>
    </div>
</x-layouts.panel>
