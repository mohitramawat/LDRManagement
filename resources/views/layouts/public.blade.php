<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Shri L.D. Ramawat Travels - Your Journey, Our Passion')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <!-- Tailwind CSS (Public Site Preserved Config) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Custom CSS (Preserved from Original Website) -->
    <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">

    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'travel-blue': '#442E3A',
                        'travel-orange': '#D4A574',
                        'travel-teal': '#8B6F7E',
                        'travel-dark': '#442E3A',
                        'travel-cyan': '#B8967D',
                        'travel-gold': '#D4A574',
                        'travel-light': '#F5F5F5'
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Open Sans', sans-serif;
        }

        h1,
        h2,
        h3,
        h4,
        h5 {
            font-family: 'Montserrat', sans-serif;
        }
    </style>

    @stack('head')
</head>

<body class="bg-gray-50">
    <x-public.top-bar />
    <x-public.navbar />

    @yield('content')

    <x-public.footer />

    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom JS (Preserved from Original Website, Cache-Busted) -->
    <script src="{{ asset('assets/js/script.js') }}?v={{ filemtime(public_path('assets/js/script.js')) }}"></script>

    @if (session('contact_status') || session('newsletter_status') || $errors->contact->any() || $errors->newsletter->any())
        @php
            $swalTitle = session('contact_status')
                ? 'Inquiry Received!'
                : (session('newsletter_status')
                    ? (str_contains((string) session('newsletter_status'), 'already') ? 'Already Subscribed' : 'Subscribed!')
                    : 'Please Check Form');
            $swalIcon = (session('contact_status') || session('newsletter_status'))
                ? (str_contains((string) session('newsletter_status'), 'already') ? 'info' : 'success')
                : 'error';
            $swalText = session('contact_status')
                ?? session('newsletter_status')
                ?? ($errors->contact->first() ?: $errors->newsletter->first());
        @endphp
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: @js($swalIcon),
                        title: @js($swalTitle),
                        text: @js($swalText),
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#442E3A',
                        iconColor: @js($swalIcon === 'success' ? '#10B981' : ($swalIcon === 'info' ? '#B6844E' : '#E11D48')),
                        background: '#FDF6EE',
                        color: '#442E3A',
                        timer: 5000,
                        timerProgressBar: true,
                        customClass: {
                            popup: 'rounded-2xl shadow-2xl border border-[#D4A574]/50',
                            confirmButton: 'rounded-xl px-8 py-2.5 font-bold',
                        },
                    });
                }
            });
        </script>
    @endif

    @stack('scripts')
</body>

</html>
