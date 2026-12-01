<x-guest-layout>
    <h1 class="text-lg font-semibold text-gray-900">Student registration</h1>
    <p class="mt-1 text-sm text-gray-600">Create your account to apply for a hall seat.</p>

    @php($select = 'block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm')

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <x-input-label for="name" value="Full name" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="student_no" value="Student ID" />
                <x-text-input id="student_no" class="block mt-1 w-full" type="text" name="student_no" :value="old('student_no')" required placeholder="2022-1-60-001" />
                <x-input-error :messages="$errors->get('student_no')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="session" value="Session" />
                <x-text-input id="session" class="block mt-1 w-full" type="text" name="session" :value="old('session')" required placeholder="2022-23" />
                <x-input-error :messages="$errors->get('session')" class="mt-2" />
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="department_id" value="Department" />
                <select id="department_id" name="department_id" required class="{{ $select }}">
                    <option value="">Select…</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->code }} — {{ $department->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="gender" value="Gender" />
                <select id="gender" name="gender" required class="{{ $select }}">
                    <option value="">Select…</option>
                    <option value="male" @selected(old('gender') === 'male')>Male</option>
                    <option value="female" @selected(old('gender') === 'female')>Female</option>
                </select>
                <x-input-error :messages="$errors->get('gender')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="phone" value="Phone" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="guardian_name" value="Guardian name" />
                <x-text-input id="guardian_name" class="block mt-1 w-full" type="text" name="guardian_name" :value="old('guardian_name')" required />
                <x-input-error :messages="$errors->get('guardian_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="guardian_phone" value="Guardian phone" />
                <x-text-input id="guardian_phone" class="block mt-1 w-full" type="tel" name="guardian_phone" :value="old('guardian_phone')" required />
                <x-input-error :messages="$errors->get('guardian_phone')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="address" value="Home address (optional)" />
            <x-text-input id="address" class="block mt-1 w-full" type="text" name="address" :value="old('address')" autocomplete="street-address" />
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end pt-2">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                Already registered?
            </a>

            <x-primary-button class="ms-4">
                Register
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
