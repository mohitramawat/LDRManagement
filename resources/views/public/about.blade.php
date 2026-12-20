@extends('layouts.public')

@section('title', 'About Us - Shri L.D. Ramawat Travels')

@push('head')
<style>
    /* Hero Image Custom Cut */
    .hero-image-cut {
        clip-path: polygon(
            8% 0%,
            92% 0%,
            100% 8%,
            100% 75%,
            95% 88%,
            85% 100%,
            15% 100%,
            5% 92%,
            0% 80%,
            0% 12%
        );
        transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .hero-image-cut:hover {
        clip-path: polygon(
            5% 0%,
            95% 0%,
            100% 5%,
            100% 85%,
            97% 95%,
            90% 100%,
            10% 100%,
            3% 95%,
            0% 85%,
            0% 5%
        );
        transform: scale(1.02);
    }
</style>
@endpush

@section('content')
    <!-- Founder Section -->
    <section class="py-8 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <div class="inline-flex items-center gap-2 bg-travel-dark/10 px-4 py-2 rounded-full mb-4">
                    <span class="w-2 h-2 bg-travel-orange rounded-full"></span>
                    <span class="text-sm font-bold text-travel-dark uppercase tracking-wide">Our Legacy</span>
                </div>
                <h2 class="text-4xl md:text-5xl font-black text-travel-dark">
                    Founded By <span class="text-travel-orange">Visionary Leader</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="relative">
                    <div class="absolute inset-0 bg-gradient-to-br from-travel-orange/20 to-travel-dark/20 rounded-3xl transform -rotate-3"></div>
                    <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?w=600&h=700&fit=crop"
                         alt="Founder"
                         class="relative z-10 w-full h-[450px] object-cover rounded-3xl shadow-2xl bg-gray-50">
                </div>

                <div class="space-y-6">
                    <h3 class="text-3xl md:text-4xl font-black text-travel-dark">
                        Late. Lal Das Ramawat
                    </h3>
                    <p class="text-xl font-semibold text-travel-teal">Founder &amp; Visionary (1962)</p>

                    <div class="h-1 w-20 bg-gradient-to-r from-travel-orange to-travel-gold rounded-full"></div>

                    <p class="text-gray-700 leading-relaxed text-lg">
                        <span class="font-bold text-travel-dark">Late. Lal Das Ramawat</span> established Shri L.D. Ramawat Travels in 1962 with a vision to revolutionize the travel industry in India. His dedication to providing safe, comfortable, and affordable transportation solutions laid the foundation for what has become one of India's most trusted travel service providers.
                    </p>

                    <p class="text-gray-700 leading-relaxed">
                        His core values of integrity, customer satisfaction, and innovation continue to guide our operations today. Under his leadership, the company grew from a small local service to a pan-India travel solution provider, touching the lives of millions of travelers.
                    </p>

                    <div class="bg-gradient-to-r from-travel-dark/5 to-travel-orange/5 p-6 rounded-2xl border-l-4 border-travel-orange">
                        <p class="text-travel-dark italic font-medium">
                            "Travel is not just about reaching a destination, it's about the journey and the trust people place in us to get them there safely."
                        </p>
                        <p class="text-sm text-gray-600 mt-2">- Late. Lal Das Ramawat</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Values -->
    <section class="py-16 bg-gradient-to-br from-gray-50 to-blue-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-4xl md:text-5xl font-black text-travel-dark mb-4">
                    Our Core <span class="text-travel-orange">Values</span>
                </h2>
                <p class="text-gray-600 text-lg">Principles that guide everything we do</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                    <div class="w-16 h-16 bg-gradient-to-br from-travel-orange to-travel-gold rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-shield-alt text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-black text-travel-dark mb-3">Safety First</h3>
                    <p class="text-gray-600">Your safety is our top priority with GPS-tracked vehicles and trained drivers.</p>
                </div>

                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                    <div class="w-16 h-16 bg-gradient-to-br from-travel-dark to-travel-teal rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-heart text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-black text-travel-dark mb-3">Customer Care</h3>
                    <p class="text-gray-600">24/7 support and dedicated customer service for a seamless experience.</p>
                </div>

                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                    <div class="w-16 h-16 bg-gradient-to-br from-travel-orange to-travel-dark rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-award text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-black text-travel-dark mb-3">Excellence</h3>
                    <p class="text-gray-600">Committed to delivering the highest quality service on every journey.</p>
                </div>

                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                    <div class="w-16 h-16 bg-gradient-to-br from-travel-teal to-travel-gold rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-lightbulb text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-black text-travel-dark mb-3">Innovation</h3>
                    <p class="text-gray-600">Continuously improving with modern technology and customer feedback.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="py-12 relative overflow-hidden mb-8">
        <!-- Gradient Background -->
        <div class="absolute inset-0 bg-gradient-to-br from-travel-dark via-travel-teal to-travel-dark"></div>

        <!-- Animated Background Shapes -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-10 left-10 w-64 h-64 bg-white rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute bottom-10 right-10 w-96 h-96 bg-travel-orange rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 relative z-10">
            <!-- Section Header -->
            <div class="text-center mb-8">
                <h2 class="text-3xl md:text-4xl font-black text-white mb-2">
                    Our Journey in <span class="text-travel-orange">Numbers</span>
                </h2>
                <p class="text-white/80">Building trust through dedication and excellence</p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <!-- Stat 1 -->
                <div class="text-center">
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6 border border-white/20">
                        <div class="text-4xl md:text-5xl font-black text-white mb-2">
                            63+
                        </div>
                        <div class="text-white/90 text-sm font-semibold">Years of Service</div>
                        <div class="h-1 w-12 bg-gradient-to-r from-travel-orange to-travel-gold mx-auto mt-3 rounded-full"></div>
                    </div>
                </div>

                <!-- Stat 2 -->
                <div class="text-center">
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6 border border-white/20">
                        <div class="text-4xl md:text-5xl font-black text-white mb-2">
                            1M+
                        </div>
                        <div class="text-white/90 text-sm font-semibold">Happy Customers</div>
                        <div class="h-1 w-12 bg-gradient-to-r from-travel-orange to-travel-gold mx-auto mt-3 rounded-full"></div>
                    </div>
                </div>

                <!-- Stat 3 -->
                <div class="text-center">
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6 border border-white/20">
                        <div class="text-4xl md:text-5xl font-black text-white mb-2">
                            500+
                        </div>
                        <div class="text-white/90 text-sm font-semibold">Routes Covered</div>
                        <div class="h-1 w-12 bg-gradient-to-r from-travel-orange to-travel-gold mx-auto mt-3 rounded-full"></div>
                    </div>
                </div>

                <!-- Stat 4 -->
                <div class="text-center">
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6 border border-white/20">
                        <div class="text-4xl md:text-5xl font-black text-white mb-2">
                            200+
                        </div>
                        <div class="text-white/90 text-sm font-semibold">Modern Buses</div>
                        <div class="h-1 w-12 bg-gradient-to-r from-travel-orange to-travel-gold mx-auto mt-3 rounded-full"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
