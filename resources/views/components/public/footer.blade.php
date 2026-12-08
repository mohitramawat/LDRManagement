<!-- Footer -->
<footer class="bg-gray-900 text-white pt-16 pb-8 relative overflow-hidden">
    <!-- Animated Gradient Background -->
    <div class="absolute inset-0 bg-gradient-to-br from-gray-900 via-slate-800 to-gray-900"></div>

    <!-- Decorative Elements with Animation -->
    <div class="absolute top-0 left-0 w-96 h-96 bg-travel-orange/10 rounded-full blur-3xl animate-pulse"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-travel-teal/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1.5s;"></div>
    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-gradient-to-r from-travel-orange/5 to-travel-teal/5 rounded-full blur-3xl"></div>

    <!-- Dot Pattern Overlay -->
    <div class="absolute inset-0 opacity-5" style="background-image: radial-gradient(circle, #ffffff 1px, transparent 1px); background-size: 30px 30px;"></div>

    <div class="max-w-7xl mx-auto px-4 relative z-10">
        <!-- Main Footer Content -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
            <!-- Company Info -->
            <div class="lg:col-span-1">
                <div class="flex items-center gap-3 mb-4 bg-white/5 backdrop-blur-sm p-3 rounded-xl border border-white/10">
                    <div class="w-14 h-14 bg-gradient-to-br from-travel-orange to-travel-gold rounded-xl flex items-center justify-center shadow-lg">
                        <span class="text-white text-2xl font-black">LD</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-black text-white drop-shadow-lg">Shree LD.Ramawat</h3>
                        <p class="text-xs text-travel-orange font-semibold">TRAVELS</p>
                    </div>
                </div>
                <p class="text-gray-300 text-sm mb-6 leading-relaxed">Your trusted travel partner since 1962. Connecting destinations with comfort and reliability.</p>

                <!-- Social Links -->
                <div class="flex gap-3">
                    <a href="#" aria-label="Facebook" class="w-10 h-10 bg-gradient-to-br from-white/10 to-white/5 hover:from-travel-orange hover:to-travel-gold rounded-lg flex items-center justify-center transition-all duration-300 hover:scale-110 border border-white/10">
                        <i class="fab fa-facebook text-lg text-white"></i>
                    </a>
                    <a href="#" aria-label="Instagram" class="w-10 h-10 bg-gradient-to-br from-white/10 to-white/5 hover:from-travel-orange hover:to-travel-gold rounded-lg flex items-center justify-center transition-all duration-300 hover:scale-110 border border-white/10">
                        <i class="fab fa-instagram text-lg text-white"></i>
                    </a>
                    <a href="#" aria-label="Twitter" class="w-10 h-10 bg-gradient-to-br from-white/10 to-white/5 hover:from-travel-orange hover:to-travel-gold rounded-lg flex items-center justify-center transition-all duration-300 hover:scale-110 border border-white/10">
                        <i class="fab fa-twitter text-lg text-white"></i>
                    </a>
                    <a href="#" aria-label="LinkedIn" class="w-10 h-10 bg-gradient-to-br from-white/10 to-white/5 hover:from-travel-orange hover:to-travel-gold rounded-lg flex items-center justify-center transition-all duration-300 hover:scale-110 border border-white/10">
                        <i class="fab fa-linkedin text-lg text-white"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="text-lg font-black text-white mb-6 relative inline-block">
                    Quick Links
                    <span class="absolute bottom-0 left-0 w-12 h-1 bg-gradient-to-r from-travel-orange to-travel-gold rounded-full"></span>
                </h4>
                <ul class="space-y-3">
                    <li>
                        <a href="{{ route('home') }}" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-chevron-right text-xs text-travel-orange group-hover:translate-x-1 transition-transform"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#destinations" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-chevron-right text-xs text-travel-orange group-hover:translate-x-1 transition-transform"></i>
                            <span>Tour Packages</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('about') }}" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-chevron-right text-xs text-travel-orange group-hover:translate-x-1 transition-transform"></i>
                            <span>About Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('contact') }}" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-chevron-right text-xs text-travel-orange group-hover:translate-x-1 transition-transform"></i>
                            <span>Contact</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('login') }}" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-chevron-right text-xs text-travel-orange group-hover:translate-x-1 transition-transform"></i>
                            <span>Staff Login</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Popular Routes -->
            <div>
                <h4 class="text-lg font-black text-white mb-6 relative inline-block">
                    Popular Routes
                    <span class="absolute bottom-0 left-0 w-12 h-1 bg-gradient-to-r from-travel-orange to-travel-gold rounded-full"></span>
                </h4>
                <ul class="space-y-3">
                    <li>
                        <a href="{{ route('home') }}#destinations" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-route text-xs text-travel-orange"></i>
                            <span>Surat ⇄ Jaipur</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#destinations" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-route text-xs text-travel-orange"></i>
                            <span>Barmer ⇄ Bangalore</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#destinations" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-route text-xs text-travel-orange"></i>
                            <span>Bangalore ⇄ Surat</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#destinations" class="text-gray-300 hover:text-travel-orange transition-colors duration-300 flex items-center gap-2 group">
                            <i class="fas fa-route text-xs text-travel-orange"></i>
                            <span>Biaora ⇄ Jaipur</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div>
                <h4 class="text-lg font-black text-white mb-6 relative inline-block">
                    Get In Touch
                    <span class="absolute bottom-0 left-0 w-12 h-1 bg-gradient-to-r from-travel-orange to-travel-gold rounded-full"></span>
                </h4>
                <ul class="space-y-4">
                    <li>
                        <a href="tel:+919876543210" class="flex items-start gap-3 text-gray-300 hover:text-travel-orange transition-colors group">
                            <div class="w-10 h-10 bg-gradient-to-br from-white/10 to-white/5 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:bg-travel-orange/20 transition-colors border border-white/10">
                                <i class="fas fa-phone text-travel-orange"></i>
                            </div>
                            <div>
                                <div class="text-xs text-gray-400 mb-1">Call Us</div>
                                <div class="text-sm font-semibold text-white">+91 98765 43210</div>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="mailto:info@ldramawat.com" class="flex items-start gap-3 text-gray-300 hover:text-travel-orange transition-colors group">
                            <div class="w-10 h-10 bg-gradient-to-br from-white/10 to-white/5 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:bg-travel-orange/20 transition-colors border border-white/10">
                                <i class="fas fa-envelope text-travel-orange"></i>
                            </div>
                            <div>
                                <div class="text-xs text-gray-400 mb-1">Email Us</div>
                                <div class="text-sm font-semibold text-white">info@ldramawat.com</div>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="border-t border-white/10 pt-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <p class="text-gray-300 text-sm">
                    &copy; 2024 <span class="text-white font-bold">Shree LD.Ramawat Travels</span>. All rights reserved.
                </p>
                <div class="flex items-center gap-6 text-sm">
                    <a href="#" class="text-gray-300 hover:text-travel-orange transition-colors">Privacy Policy</a>
                    <span class="text-gray-600">•</span>
                    <a href="#" class="text-gray-300 hover:text-travel-orange transition-colors">Terms of Service</a>
                    <span class="text-gray-600">•</span>
                    <a href="#" class="text-gray-300 hover:text-travel-orange transition-colors">Refund Policy</a>
                </div>
            </div>
        </div>
    </div>
</footer>
