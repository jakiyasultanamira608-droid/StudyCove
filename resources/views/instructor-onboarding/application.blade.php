<x-auth-card title="Instructor application" subtitle="Tell us about yourself. An administrator will review your application and CV." :wide="true">
    <form method="POST" action="{{ route('instructor.application.store') }}" enctype="multipart/form-data" novalidate>
        @csrf

        @error('application')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <h2 class="h6 fw-semibold text-uppercase text-body-secondary mb-3">About you</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="full_name" class="form-label">Full name</label>
                <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}"
                       class="form-control @error('full_name') is-invalid @enderror" autocomplete="name" required autofocus>
                @error('full_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="phone" class="form-label">Phone</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                       class="form-control @error('phone') is-invalid @enderror"
                       inputmode="numeric" maxlength="11" placeholder="01XXXXXXXXX" autocomplete="tel" required>
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" value="{{ $email }}" class="form-control" disabled readonly>
                <div class="form-text">This is the email your invitation was sent to. It cannot be changed.</div>
            </div>
            <div class="col-12">
                <label for="bio" class="form-label">Short bio</label>
                <textarea id="bio" name="bio" rows="3" maxlength="500"
                          class="form-control @error('bio') is-invalid @enderror" required>{{ old('bio') }}</textarea>
                <div class="form-text">Up to 500 characters. Students will see this on your courses.</div>
                @error('bio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <h2 class="h6 fw-semibold text-uppercase text-body-secondary mb-3">Qualifications</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="qualification" class="form-label">Highest qualification</label>
                <input type="text" id="qualification" name="qualification" value="{{ old('qualification') }}"
                       class="form-control @error('qualification') is-invalid @enderror" placeholder="e.g. MSc in Computer Science" required>
                @error('qualification')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="institution" class="form-label">Institution</label>
                <input type="text" id="institution" name="institution" value="{{ old('institution') }}"
                       class="form-control @error('institution') is-invalid @enderror" required>
                @error('institution')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-8">
                <label for="skills" class="form-label">Skills</label>
                <input type="text" id="skills" name="skills" value="{{ old('skills') }}"
                       class="form-control @error('skills') is-invalid @enderror" placeholder="e.g. Laravel, MySQL, Teaching" required>
                <div class="form-text">Separate skills with commas.</div>
                @error('skills')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label for="years_experience" class="form-label">Years of experience</label>
                <input type="number" id="years_experience" name="years_experience" value="{{ old('years_experience') }}"
                       class="form-control @error('years_experience') is-invalid @enderror" min="0" max="60" required>
                @error('years_experience')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12">
                <label for="cv" class="form-label">CV / resume</label>
                <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx"
                       class="form-control @error('cv') is-invalid @enderror" required>
                <div class="form-text">PDF, DOC or DOCX, up to 5 MB.</div>
                @error('cv')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Submit application</button>
    </form>
</x-auth-card>
