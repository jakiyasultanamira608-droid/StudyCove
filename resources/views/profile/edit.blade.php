<x-layouts.panel title="Profile">
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-semibold mb-4">Personal details</h2>

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="d-flex align-items-center gap-3 mb-4">
                            <span id="avatar-preview">
                                <x-avatar :user="$user" size="lg" />
                            </span>
                            <div>
                                <label for="profile_picture" class="btn btn-light btn-sm mb-1">
                                    <i class="bi bi-camera me-1"></i> Change picture
                                </label>
                                <input type="file" id="profile_picture" name="profile_picture"
                                       accept="image/jpeg,image/png,image/webp" class="visually-hidden"
                                       data-cropper-input>
                                <div class="small text-body-secondary">JPG, PNG or WEBP, up to 2 MB.</div>
                                @if ($user->profile_picture)
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" value="1" id="remove_profile_picture" name="remove_profile_picture">
                                        <label class="form-check-label small" for="remove_profile_picture">Remove current picture</label>
                                    </div>
                                @endif
                                @error('profile_picture')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full name</label>
                            <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}"
                                   class="form-control @error('full_name') is-invalid @enderror" autocomplete="name" required>
                            @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" value="{{ $user->email }}" class="form-control" disabled readonly>
                            <div class="form-text">Your email address cannot be changed.</div>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone <span class="text-body-secondary">(optional)</span></label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   inputmode="numeric" maxlength="11" placeholder="01XXXXXXXXX" autocomplete="tel">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="bio" class="form-label">Bio <span class="text-body-secondary">(optional)</span></label>
                            <textarea id="bio" name="bio" rows="4" maxlength="500"
                                      class="form-control @error('bio') is-invalid @enderror">{{ old('bio', $user->bio) }}</textarea>
                            <div class="form-text">Up to 500 characters.</div>
                            @error('bio')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-semibold mb-4">Change password</h2>

                    <form method="POST" action="{{ route('profile.password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current password</label>
                            <input type="password" id="current_password" name="current_password"
                                   class="form-control @error('current_password', 'updatePassword') is-invalid @enderror"
                                   autocomplete="current-password" required>
                            @error('current_password', 'updatePassword')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">New password</label>
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password', 'updatePassword') is-invalid @enderror"
                                   autocomplete="new-password" required>
                            <div class="form-text">At least 8 characters.</div>
                            @error('password', 'updatePassword')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">Confirm new password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                   class="form-control" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-dark">Update password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Crop dialog for the profile picture --}}
    <div class="modal fade" id="crop-modal" tabindex="-1" aria-labelledby="crop-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-xl border-0">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-semibold" id="crop-modal-title">Crop your picture</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <p class="small text-body-secondary">Drag the picture to move it. Use the slider to zoom.</p>
                    <canvas id="crop-canvas" width="400" height="400" class="crop-canvas"></canvas>
                    <div class="d-flex align-items-center gap-2 mt-3">
                        <i class="bi bi-zoom-out"></i>
                        <input type="range" class="form-range" id="crop-zoom" min="1" max="3" step="0.01" value="1" aria-label="Zoom">
                        <i class="bi bi-zoom-in"></i>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="crop-apply">Use this picture</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.panel>
