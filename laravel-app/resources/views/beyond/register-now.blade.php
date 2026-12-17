@extends('beyond.layout')

@section('title', 'Register Now')
@section('meta_description', 'Register for Beyond Enterprise training programs and courses.')

@section('content')

<div class="min-h-screen bg-gray-50 flex flex-col">
    <div class="relative w-full bg-brand-blue overflow-hidden py-5 sm:py-6">
        <div class="absolute inset-0 bg-cover bg-center opacity-40 mix-blend-overlay" style="background-image:url('https://images.unsplash.com/photo-1693045181224-9fc2f954f054');"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-brand-blue via-transparent to-transparent"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col justify-center text-white z-10">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mb-1">Register Now</h1>
            <p class="text-sm sm:text-base text-blue-100 max-w-2xl">
                Join Beyond Enterprise and elevate your skills with our premium courses. Select your courses below to get started.
            </p>
        </div>
    </div>

    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-4 z-20 pb-16 w-full" x-data="registerForm()">
        <div class="bg-white rounded-xl shadow-xl border p-6 md:p-8">

            @if ($errors->any())
                <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('training.register') }}" @submit="onSubmit" class="flex flex-col lg:flex-row gap-8">
                @csrf
                <div class="flex-1 space-y-4">
                    <h2 class="text-xl font-bold text-brand-blue">Select Courses</h2>
                    <input type="search" x-model="search" placeholder="Search courses..."
                           class="w-full rounded-md border border-gray-200 px-3 py-2 focus:border-brand-blue outline-none">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-[520px] overflow-y-auto pr-1">
                        @foreach ($courses as $course)
                            <label x-show="matches(@js($course->name))"
                                   class="flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-all"
                                   :class="selected.map(String).includes(String(@js($course->id))) ? 'border-brand-gold bg-amber-50 shadow-md' : 'border-gray-100 hover:border-blue-200'">
                                <input type="checkbox" name="course_ids[]" class="mt-1" value="{{ $course->id }}"
                                       @change="toggle(@js($course->id))"
                                       :checked="selected.map(String).includes(String(@js($course->id)))">
                                <div>
                                    <p class="font-bold text-brand-blue">{{ $course->name }}</p>
                                    <p class="text-sm text-gray-500">{{ $course->duration }} · {{ $course->delivery_mode }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="w-full lg:w-[380px] space-y-4">
                    <h2 class="text-xl font-bold text-brand-blue">Your Details</h2>
                    <p class="text-sm text-gray-500">Enter your WhatsApp number first. If you are already in our records — or on mobile money — your name will appear. Otherwise type it yourself.</p>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Phone *</label>
                        <div class="flex gap-2 mt-1">
                            <select name="country_code" id="reg-country" class="rounded-md border border-gray-200 px-2 py-2 w-36 shrink-0 bg-white">
                                @foreach($countryCodes as $code => $label)
                                    <option value="{{ $code }}" @if(old('country_code', '+237') === $code) selected @endif>{{ $code }}</option>
                                @endforeach
                            </select>
                            <input required name="client_phone" id="reg-phone" value="{{ old('client_phone') }}" type="tel" inputmode="numeric"
                                   class="flex-1 rounded-md border border-gray-200 px-3 py-2" placeholder="675321739">
                        </div>
                        <p id="reg-phone-status" class="text-xs mt-1" style="display:none;"></p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Full Name *</label>
                        <input required name="client_name" id="reg-name" value="{{ old('client_name') }}" type="text" class="w-full mt-1 rounded-md border border-gray-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Email *</label>
                        <input required name="client_email" id="reg-email" value="{{ old('client_email') }}" type="email" class="w-full mt-1 rounded-md border border-gray-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Company (optional)</label>
                        <input name="company_name" value="{{ old('company_name') }}" type="text" class="w-full mt-1 rounded-md border border-gray-200 px-3 py-2">
                    </div>
                    <p class="text-sm text-gray-600" x-show="selected.length > 0">
                        <span class="font-semibold" x-text="selected.length"></span> course(s) selected
                    </p>
                    <p class="text-sm text-red-600" x-show="error" x-text="error"></p>
                    <button type="submit" class="w-full bg-brand-blue hover:bg-brand-dark text-white font-bold py-3 rounded-md flex items-center justify-center gap-2">
                        <i data-lucide="send" class="w-5 h-5"></i> Submit Registration
                    </button>
                    <p class="text-xs text-gray-400 text-center">You'll receive a WhatsApp confirmation with your reference number.</p>
                </div>
            </form>
        </div>
    </main>
</div>

@endsection

@push('scripts')
<script>
function registerForm() {
    const params = new URLSearchParams(window.location.search);
    const preselectName = (params.get('module') || '').trim();
    const courseMap = @json($courses->pluck('name', 'id'));
    let initial = [];
    const wanted = preselectName.toLowerCase();
    if (wanted) {
        for (const [id, name] of Object.entries(courseMap)) {
            if (String(name).trim().toLowerCase() === wanted) initial.push(String(id));
        }
    }
    return {
        search: preselectName,
        selected: initial,
        error: '',
        matches(name) {
            if (!this.search) return true;
            return name.toLowerCase().includes(this.search.toLowerCase());
        },
        toggle(id) {
            id = String(id);
            if (this.selected.map(String).includes(id)) {
                this.selected = this.selected.filter(x => String(x) !== id);
            } else {
                this.selected.push(id);
            }
        },
        onSubmit(e) {
            this.error = '';
            if (this.selected.length === 0) {
                e.preventDefault();
                this.error = 'Please select at least one course.';
            }
        }
    };
}
</script>
@endpush

@push('scripts')
<script src="{{ asset('public/js/phone-name-lookup.js') }}"></script>
<script>
attachPhoneNameLookup({
    url: @json(route('directory.phone-lookup')),
    phone: '#reg-phone',
    code: '#reg-country',
    name: '#reg-name',
    email: '#reg-email',
    status: '#reg-phone-status'
});
</script>
@endpush
