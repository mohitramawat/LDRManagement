@extends('layouts.public')

@section('title', 'Contact Us - Shri L.D. Ramawat Travels')

@section('content')
    <!-- Contact Header -->
    <section class="py-12 md:py-16 bg-gradient-to-br from-travel-dark via-travel-teal to-travel-dark text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-10 left-10 w-64 h-64 bg-white rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute bottom-10 right-10 w-80 h-80 bg-travel-orange rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 relative z-10 text-center">
            <div class="inline-flex items-center gap-2 bg-white/15 backdrop-blur-sm px-4 py-2 rounded-full mb-4">
                <span class="w-2 h-2 bg-travel-orange rounded-full"></span>
                <span class="text-sm font-bold uppercase tracking-wide">Get In Touch</span>
            </div>
            <h1 class="text-4xl md:text-5xl font-black mb-4">
                Contact <span class="text-travel-orange">Shri L.D. Ramawat Travels</span>
            </h1>
            <p class="text-white/85 text-lg max-w-2xl mx-auto">
                We are here 24/7 to assist you with bus routes, ticket inquiries, and travel support across India.
            </p>
        </div>
    </section>

    <!-- Contact Cards & Inquiry Form -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <!-- Left: Contact Details -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                        <h2 class="text-2xl font-black text-travel-dark mb-6">Direct Support Channels</h2>

                        <div class="space-y-6">
                            <a href="tel:+919876543210" class="flex items-start gap-4 group">
                                <div class="w-12 h-12 bg-gradient-to-br from-travel-orange to-travel-gold rounded-xl flex items-center justify-center flex-shrink-0 shadow-md">
                                    <i class="fas fa-phone text-white text-lg"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Phone Support</div>
                                    <div class="text-lg font-bold text-travel-dark group-hover:text-travel-orange transition">+91 98765 43210</div>
                                    <p class="text-sm text-gray-600 mt-1">Round-the-clock customer assistance for bookings &amp; travel updates.</p>
                                </div>
                            </a>

                            <a href="mailto:info@ldramawat.com" class="flex items-start gap-4 group">
                                <div class="w-12 h-12 bg-gradient-to-br from-travel-dark to-travel-teal rounded-xl flex items-center justify-center flex-shrink-0 shadow-md">
                                    <i class="fas fa-envelope text-white text-lg"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Email Us</div>
                                    <div class="text-lg font-bold text-travel-dark group-hover:text-travel-orange transition">info@ldramawat.com</div>
                                    <p class="text-sm text-gray-600 mt-1">Reach out for group bookings, corporate travel, or route inquiries.</p>
                                </div>
                            </a>

                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 bg-gradient-to-br from-travel-teal to-travel-cyan rounded-xl flex items-center justify-center flex-shrink-0 shadow-md">
                                    <i class="fas fa-route text-white text-lg"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Major Bus Corridors</div>
                                    <div class="text-sm font-semibold text-travel-dark mt-1">
                                        Surat ⇄ Jaipur &bull; Barmer ⇄ Bangalore &bull; Bangalore ⇄ Surat &bull; Biaora ⇄ Jaipur
                                    </div>
                                    <p class="text-sm text-gray-600 mt-1">Trusted daily operations since 1962 across 500+ routes.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gradient-to-r from-travel-dark to-travel-teal text-white p-6 rounded-2xl shadow-lg">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white/15 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-headset text-travel-orange text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-lg">24/7 Passenger Assistance</h3>
                                <p class="text-white/80 text-sm">Dedicated helpline for boarding points, timings, and GPS bus status.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Inquiry Form -->
                <div class="lg:col-span-7 bg-white p-8 md:p-10 rounded-2xl shadow-lg border border-gray-100">
                    <div class="mb-6">
                        <div class="inline-flex items-center gap-2 bg-travel-dark/10 px-3 py-1.5 rounded-full mb-3">
                            <span class="w-2 h-2 bg-travel-orange rounded-full"></span>
                            <span class="text-xs font-bold text-travel-dark uppercase tracking-wide">Send a Message</span>
                        </div>
                        <h2 class="text-2xl md:text-3xl font-black text-travel-dark">Have a Travel Question?</h2>
                        <p class="text-gray-600 text-sm mt-1">Fill out your details below and our travel desk will respond promptly.</p>
                    </div>

                    @if (session('contact_status'))
                        <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-sm text-emerald-800 flex items-center gap-2.5 font-medium">
                            <i class="fas fa-check-circle text-emerald-600"></i>
                            <span>{{ session('contact_status') }}</span>
                        </div>
                    @endif

                    @if ($errors->contact->any())
                        <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-sm text-rose-800">
                            <div class="font-bold mb-1">Please check the form details:</div>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->contact->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.store') }}" class="space-y-5">
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <label for="contact_website">Website</label>
                            <input type="text" id="contact_website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="contact_name" class="block text-sm font-semibold text-travel-dark mb-1.5">Full Name</label>
                                <input type="text" id="contact_name" name="name" value="{{ old('name') }}" placeholder="Enter your full name" required maxlength="120"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-travel-dark focus:ring-1 focus:ring-travel-dark">
                            </div>
                            <div>
                                <label for="contact_phone" class="block text-sm font-semibold text-travel-dark mb-1.5">Phone Number</label>
                                <input type="tel" id="contact_phone" name="phone" value="{{ old('phone') }}" placeholder="+91 xxxxx xxxxx" required maxlength="30"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-travel-dark focus:ring-1 focus:ring-travel-dark">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="contact_email" class="block text-sm font-semibold text-travel-dark mb-1.5">Email Address</label>
                                <input type="email" id="contact_email" name="email" value="{{ old('email') }}" placeholder="your@email.com" required maxlength="150"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-travel-dark focus:ring-1 focus:ring-travel-dark">
                            </div>
                            <div>
                                <label for="contact_route" class="block text-sm font-semibold text-travel-dark mb-1.5">Route / Subject</label>
                                <input type="text" id="contact_route" name="subject" value="{{ old('subject', request('subject')) }}" placeholder="e.g. Surat to Jaipur" maxlength="150"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-travel-dark focus:ring-1 focus:ring-travel-dark">
                            </div>
                        </div>

                        <div>
                            <label for="contact_message" class="block text-sm font-semibold text-travel-dark mb-1.5">Message</label>
                            <textarea id="contact_message" name="message" rows="5" placeholder="Tell us about your travel dates, route, or inquiry..." required maxlength="3000"
                                class="w-full border border-gray-300 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-travel-dark focus:ring-1 focus:ring-travel-dark">{{ old('message') }}</textarea>
                        </div>

                        <button type="submit"
                            class="w-full sm:w-auto bg-gradient-to-r from-travel-orange to-travel-gold hover:from-travel-gold hover:to-travel-orange text-white font-bold px-8 py-3.5 rounded-lg shadow-lg hover:shadow-xl transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-paper-plane"></i>
                            <span>Send Message</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
