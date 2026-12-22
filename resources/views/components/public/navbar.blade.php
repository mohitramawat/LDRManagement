<!-- Navigation -->
<nav class="sticky top-0 w-full bg-white/95 backdrop-blur-sm shadow-lg z-50" id="navbar">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">
            <!-- Logo -->
            <div class="flex items-center">
                <a href="{{ route('home') }}" class="flex items-center space-x-3">
                    <img src="{{ asset('assets/images/sldr-logo-web.png') }}" alt="Shri L.D. Ramawat Travels"
                         class="w-12 h-12 rounded-full object-contain bg-white shadow-md">
                    <div>
                        <h1 class="text-2xl font-display font-bold text-travel-dark">Shri L.D. Ramawat</h1>
                        <p class="text-xs text-travel-teal">Travels</p>
                    </div>
                </a>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-8">
                <a href="{{ route('home') }}"
                    class="nav-link {{ request()->routeIs('home') ? 'text-travel-dark font-semibold' : 'text-gray-700' }} hover:text-travel-blue transition">Home</a>
                {{-- Future: restore when Top Destinations / Tour Packages section is enabled
                <a href="{{ route('home') }}#destinations"
                    class="nav-link text-gray-700 hover:text-travel-blue transition">Tour Packages</a>
                --}}
                <a href="{{ route('about') }}"
                    class="nav-link {{ request()->routeIs('about') ? 'text-travel-blue font-semibold' : 'text-gray-700' }} hover:text-travel-blue transition">About Us</a>
                <a href="{{ route('contact') }}"
                    class="nav-link {{ request()->routeIs('contact') ? 'text-travel-blue font-semibold' : 'text-gray-700' }} hover:text-travel-blue transition">Contact</a>
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="nav-link text-travel-dark hover:text-travel-orange font-semibold transition flex items-center gap-1.5">
                        <i class="fas fa-th-large text-xs"></i>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="nav-link text-gray-700 hover:text-travel-orange font-semibold transition flex items-center gap-1.5">
                        <i class="fas fa-user-lock text-xs"></i>
                        <span>Login</span>
                    </a>
                @endauth
                <a href="{{ route('contact') }}"
                    class="btn-book bg-travel-orange text-white px-6 py-2 rounded-full hover:bg-orange-600 transition font-semibold">
                    Book Now
                </a>
            </div>

            <!-- Mobile Menu Button -->
            <button class="md:hidden text-2xl text-travel-dark" id="mobileMenuBtn" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div class="md:hidden hidden bg-white border-t" id="mobileMenu">
        <div class="px-4 py-6 space-y-4">
            <a href="{{ route('home') }}"
                class="block {{ request()->routeIs('home') ? 'text-travel-dark font-semibold' : 'text-gray-700 hover:text-travel-blue' }}">Home</a>
            {{-- Future: <a href="{{ route('home') }}#destinations" class="block text-gray-700 hover:text-travel-blue">Tour Packages</a> --}}
            <a href="{{ route('about') }}"
                class="block {{ request()->routeIs('about') ? 'text-travel-blue font-semibold' : 'text-gray-700 hover:text-travel-blue' }}">About Us</a>
            <a href="{{ route('contact') }}"
                class="block {{ request()->routeIs('contact') ? 'text-travel-blue font-semibold' : 'text-gray-700 hover:text-travel-blue' }}">Contact</a>
            @auth
                <a href="{{ route('dashboard') }}" class="block text-travel-dark font-semibold hover:text-travel-orange">
                    <i class="fas fa-th-large mr-1.5"></i>Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="block text-gray-700 font-semibold hover:text-travel-orange">
                    <i class="fas fa-user-lock mr-1.5"></i>Staff Login
                </a>
            @endauth
            <a href="{{ route('contact') }}"
                class="block bg-travel-orange text-white px-6 py-2 rounded-full text-center font-semibold">Book Now</a>
        </div>
    </div>
</nav>
