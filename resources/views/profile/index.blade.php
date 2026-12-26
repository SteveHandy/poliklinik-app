<x-layouts.app title="Profile">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800">Profile</h2>
        <p class="text-sm text-slate-500 mt-1">Lihat informasi akun dan perbarui password Anda.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <section class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
            <div class="card-body p-6 gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fas fa-user text-xl"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-slate-800">Informasi Akun</h3>
                        <p class="text-sm text-slate-500">Akun Anda saat ini</p>
                    </div>
                </div>
                <div class="border-t border-slate-200 pt-4 space-y-4">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Nama</p>
                        <p class="text-sm font-medium text-slate-800 break-words">{{ $user->nama }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Email</p>
                        <p class="text-sm font-medium text-slate-800 break-all">{{ $user->email }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500 mb-1">Role</p>
                        <span class="inline-flex px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 text-xs font-semibold">{{ ucfirst($user->role) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="lg:col-span-2 card bg-base-100 shadow-md rounded-2xl border border-slate-200">
            <div class="card-body p-6 sm:p-8">
                <h3 class="text-lg font-bold text-slate-800"><i class="fas fa-lock text-indigo-600 mr-2"></i>Ganti Password</h3>
                <p class="text-sm text-slate-500">Gunakan password baru yang berbeda dengan password saat ini.</p>

                <form action="{{ route('profile.password.update') }}" method="POST" class="mt-4 space-y-5">
                    @csrf
                    @method('PUT')

                    @foreach ([
                        'current_password' => ['Password Lama', 'Masukkan password lama', 'current-password'],
                        'password' => ['Password Baru', 'Masukkan password baru', 'new-password'],
                        'password_confirmation' => ['Konfirmasi Password Baru', 'Ulangi password baru', 'new-password'],
                    ] as $field => [$label, $placeholder, $autocomplete])
                        <div>
                            <label for="{{ $field }}" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                {{ $label }} <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="password" id="{{ $field }}" name="{{ $field }}"
                                    autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}"
                                    required @if ($field !== 'current_password') minlength="8" @endif
                                    @error($field) aria-invalid="true" aria-describedby="{{ $field }}_error" @enderror
                                    class="w-full px-4 py-2.5 pr-12 rounded-lg border-2 focus:border-primary focus:outline-none
                                        {{ $errors->has($field) ? 'border-red-500' : 'border-slate-300' }}">
                                <button type="button" data-password-toggle="{{ $field }}"
                                    aria-label="Tampilkan {{ $label }}" aria-pressed="false" aria-controls="{{ $field }}"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-slate-500 hover:text-slate-800 rounded-md">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error($field)
                                <p id="{{ $field }}_error" class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                            @if ($field === 'password')
                                <p class="text-xs text-slate-500 mt-1">Minimal 8 karakter dan berbeda dari password lama.</p>
                            @endif
                        </div>
                    @endforeach

                    <div class="pt-2 flex flex-wrap gap-3">
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary/90 text-white font-semibold text-sm transition">
                            <i class="fas fa-save mr-1"></i> Simpan Password
                        </button>
                        <a href="{{ route($user->role . '.dashboard') }}" class="px-5 py-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition">Batal</a>
                    </div>
                </form>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const input = document.getElementById(button.dataset.passwordToggle);
                    const visible = input.type === 'password';
                    input.type = visible ? 'text' : 'password';
                    button.setAttribute('aria-pressed', String(visible));
                    const label = document.querySelector('label[for="' + input.id + '"]').textContent.trim().replace(/\s*\*$/, '');
                    button.setAttribute('aria-label', (visible ? 'Sembunyikan ' : 'Tampilkan ') + label);
                    button.querySelector('i').className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
                });
            });
        </script>
    @endpush
</x-layouts.app>
