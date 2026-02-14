<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ translate('welcome') }} - {{ translate('platform_name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo/logo-icon.svg') }}?v=2">
    <link rel="alternate icon" type="image/png" href="{{ asset('images/logo/logo-icon.png') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Theme Store -->
    <script>
            document.addEventListener('alpine:init', () => {
            Alpine.store('theme', {
                init() {
                    const savedTheme = localStorage.getItem('theme');
                    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                    this.theme = savedTheme || systemTheme;
                    this.updateTheme();
                },
                theme: 'light',
                toggle() {
                    this.theme = this.theme === 'light' ? 'dark' : 'light';
                    localStorage.setItem('theme', this.theme);
                    this.updateTheme();
                },
                updateTheme() {
                    const html = document.documentElement;
                    const body = document.body;
                    if (!html || !body) return;
                    if (this.theme === 'dark') {
                        html.classList.add('dark');
                        body.classList.add('dark', 'bg-gray-900');
                    } else {
                        html.classList.remove('dark');
                        body.classList.remove('dark', 'bg-gray-900');
                    }
                }
            });
        });
    </script>

    <script>
        (function() {
            const html = document.documentElement;
            const body = document.body;
            if (!html || !body) return;
            const savedTheme = localStorage.getItem('theme');
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            const theme = savedTheme || systemTheme;
            if (theme === 'dark') {
                html.classList.add('dark');
                body.classList.add('dark', 'bg-gray-900');
            }
        })();
    </script>

    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }
        .animate-fade-in {
            animation: fadeIn 0.8s ease-out forwards;
        }
        .animate-slide-in-left {
            animation: slideInLeft 0.6s ease-out forwards;
        }
        .animate-slide-in-right {
            animation: slideInRight 0.6s ease-out forwards;
        }
        .delay-100 { animation-delay: 0.1s; opacity: 0; }
        .delay-200 { animation-delay: 0.2s; opacity: 0; }
        .delay-300 { animation-delay: 0.3s; opacity: 0; }
        .delay-400 { animation-delay: 0.4s; opacity: 0; }
        .delay-500 { animation-delay: 0.5s; opacity: 0; }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900" x-data="{
    activeTab: 'home',
    signInDropdownOpen: false,
    mobileMenuOpen: false
}">
    @php
        $isRTL = app()->getLocale() === 'ar';
    @endphp

    <!-- Header Navigation -->
    <header class="bg-white dark:bg-gray-800 shadow-md sticky top-0 z-50 backdrop-blur-sm bg-white/95 dark:bg-gray-800/95">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center py-3 lg:py-0 lg:h-20 xl:h-24 gap-3 lg:gap-0">
                <!-- Logo and Actions Row -->
                <div class="flex justify-between items-center w-full lg:w-auto">
                    <!-- Logo -->
                    <div class="flex items-center space-x-3 md:space-x-4 {{ $isRTL ? 'space-x-reverse' : '' }}">
                        <a href="{{ route('welcome') }}" class="flex items-center space-x-3 md:space-x-4 {{ $isRTL ? 'space-x-reverse' : '' }} group">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16 bg-gradient-to-br  from-brand-50 to-brand-100 dark:from-gray-300 dark:to-gray-500 rounded-xl md:rounded-2xl flex items-center justify-center shadow-lg group-hover:shadow-xl transition-all duration-300 transform group-hover:scale-105">
                                @if(file_exists(public_path('images/logo/logo-icon.png')))
                                    <img src="/images/logo/logo-icon.png" alt="Trust Tender" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12" />
                                @else
                                    <svg class="w-8 h-8 sm:w-9 sm:h-9 md:w-11 md:h-11 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                @endif
                            </div>
                            <div>
                                <span style="margin-right: 10px; margin-left: 10px; " class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold bg-gradient-to-r text-gray-800 dark:text-white from-brand-600 to-brand-700 dark:from-brand-400 dark:to-brand-500 bg-clip-text ">
                                    {{ translate('platform_name') }}
                                </span>
                            </div>
                        </a>
                    </div>

                    <!-- Actions -->

                </div>

                <!-- Navigation Tabs - Always Visible -->
                <div class="flex items-center space-x-2 sm:space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} overflow-x-auto scrollbar-hide w-full lg:w-auto pb-2 lg:pb-0">
                    <button @click="activeTab = 'home'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                            :class="activeTab === 'home' ? 'bg-brand-500 text-white shadow-lg' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'"
                            class="px-3 sm:px-4 md:px-5 py-2 sm:py-2.5 rounded-lg transition-all duration-300 font-medium text-sm sm:text-base whitespace-nowrap transform hover:scale-105">
                        {{ translate('home') }}
                    </button>
                    <button @click="activeTab = 'features'; document.getElementById('features').scrollIntoView({ behavior: 'smooth' })"
                            :class="activeTab === 'features' ? 'bg-brand-500 text-white shadow-lg' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'"
                            class="px-3 sm:px-4 md:px-5 py-2 sm:py-2.5 rounded-lg transition-all duration-300 font-medium text-sm sm:text-base whitespace-nowrap transform hover:scale-105">
                        {{ translate('features') }}
                    </button>
                    <button @click="activeTab = 'how_it_works'; document.getElementById('how-it-works').scrollIntoView({ behavior: 'smooth' })"
                            :class="activeTab === 'how_it_works' ? 'bg-brand-500 text-white shadow-lg' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'"
                            class="px-3 sm:px-4 md:px-5 py-2 sm:py-2.5 rounded-lg transition-all duration-300 font-medium text-sm sm:text-base whitespace-nowrap transform hover:scale-105">
                        {{ translate('how_it_works') }}
                    </button>
                    <button @click="activeTab = 'about'; document.getElementById('about').scrollIntoView({ behavior: 'smooth' })"
                            :class="activeTab === 'about' ? 'bg-brand-500 text-white shadow-lg' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'"
                            class="px-3 sm:px-4 md:px-5 py-2 sm:py-2.5 rounded-lg transition-all duration-300 font-medium text-sm sm:text-base whitespace-nowrap transform hover:scale-105">
                        {{ translate('about') }}
                    </button>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-2  space-x-2 sm:space-x-3 md:space-x-4 {{ $isRTL ? 'space-x-reverse' : '' }}">



                    <!-- Language Switcher -->
                    <div>
                        <x-header.language-switcher />
                </div>

                    <!-- Theme Toggle -->
                    <button
                        class="relative  flex items-center justify-center text-gray-500 transition-colors bg-white border border-gray-200 rounded-full hover:text-dark-900 h-11 w-11 hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
                        @click="$store.theme.toggle()">
                        <svg class="hidden dark:block" width="20" height="20" viewBox="0 0 20 20" fill="none"
                             xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" clip-rule="evenodd"
                                  d="M9.99998 1.5415C10.4142 1.5415 10.75 1.87729 10.75 2.2915V3.5415C10.75 3.95572 10.4142 4.2915 9.99998 4.2915C9.58577 4.2915 9.24998 3.95572 9.24998 3.5415V2.2915C9.24998 1.87729 9.58577 1.5415 9.99998 1.5415ZM10.0009 6.79327C8.22978 6.79327 6.79402 8.22904 6.79402 10.0001C6.79402 11.7712 8.22978 13.207 10.0009 13.207C11.772 13.207 13.2078 11.7712 13.2078 10.0001C13.2078 8.22904 11.772 6.79327 10.0009 6.79327ZM5.29402 10.0001C5.29402 7.40061 7.40135 5.29327 10.0009 5.29327C12.6004 5.29327 14.7078 7.40061 14.7078 10.0001C14.7078 12.5997 12.6004 14.707 10.0009 14.707C7.40135 14.707 5.29402 12.5997 5.29402 10.0001ZM15.9813 5.08035C16.2742 4.78746 16.2742 4.31258 15.9813 4.01969C15.6884 3.7268 15.2135 3.7268 14.9207 4.01969L14.0368 4.90357C13.7439 5.19647 13.7439 5.67134 14.0368 5.96423C14.3297 6.25713 14.8045 6.25713 15.0974 5.96423L15.9813 5.08035ZM18.4577 10.0001C18.4577 10.4143 18.1219 10.7501 17.7077 10.7501H16.4577C16.0435 10.7501 15.7077 10.4143 15.7077 10.0001C15.7077 9.58592 16.0435 9.25013 16.4577 9.25013H17.7077C18.1219 9.25013 18.4577 9.58592 18.4577 10.0001ZM14.9207 15.9806C15.2135 16.2735 15.6884 16.2735 15.9813 15.9806C16.2742 15.6877 16.2742 15.2128 15.9813 14.9199L15.0974 14.036C14.8045 13.7431 14.3297 13.7431 14.0368 14.036C13.7439 14.3289 13.7439 14.8038 14.0368 15.0967L14.9207 15.9806ZM9.99998 15.7088C10.4142 15.7088 10.75 16.0445 10.75 16.4588V17.7088C10.75 18.123 10.4142 18.4588 9.99998 18.4588C9.58577 18.4588 9.24998 18.123 9.24998 17.7088V16.4588C9.24998 16.0445 9.58577 15.7088 9.99998 15.7088ZM5.96356 15.0972C6.25646 14.8043 6.25646 14.3295 5.96356 14.0366C5.67067 13.7437 5.1958 13.7437 4.9029 14.0366L4.01902 14.9204C3.72613 15.2133 3.72613 15.6882 4.01902 15.9811C4.31191 16.274 4.78679 16.274 5.07968 15.9811L5.96356 15.0972ZM4.29224 10.0001C4.29224 10.4143 3.95645 10.7501 3.54224 10.7501H2.29224C1.87802 10.7501 1.54224 10.4143 1.54224 10.0001C1.54224 9.58592 1.87802 9.25013 2.29224 9.25013H3.54224C3.95645 9.25013 4.29224 9.58592 4.29224 10.0001ZM4.9029 5.9637C5.1958 6.25659 5.67067 6.25659 5.96356 5.9637C6.25646 5.6708 6.25646 5.19593 5.96356 4.90303L5.07968 4.01915C4.78679 3.72626 4.31191 3.72626 4.01902 4.01915C3.72613 4.31204 3.72613 4.78692 4.01902 5.07981L4.9029 5.9637Z"
                                  fill="currentColor" />
                        </svg>
                        <svg class="dark:hidden" width="20" height="20" viewBox="0 0 20 20" fill="none"
                             xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M17.4547 11.97L18.1799 12.1611C18.265 11.8383 18.1265 11.4982 17.8401 11.3266C17.5538 11.1551 17.1885 11.1934 16.944 11.4207L17.4547 11.97ZM8.0306 2.5459L8.57989 3.05657C8.80718 2.81209 8.84554 2.44682 8.67398 2.16046C8.50243 1.8741 8.16227 1.73559 7.83948 1.82066L8.0306 2.5459ZM12.9154 13.0035C9.64678 13.0035 6.99707 10.3538 6.99707 7.08524H5.49707C5.49707 11.1823 8.81835 14.5035 12.9154 14.5035V13.0035ZM16.944 11.4207C15.8869 12.4035 14.4721 13.0035 12.9154 13.0035V14.5035C14.8657 14.5035 16.6418 13.7499 17.9654 12.5193L16.944 11.4207ZM16.7295 11.7789C15.9437 14.7607 13.2277 16.9586 10.0003 16.9586V18.4586C13.9257 18.4586 17.2249 15.7853 18.1799 12.1611L16.7295 11.7789ZM10.0003 16.9586C6.15734 16.9586 3.04199 13.8433 3.04199 10.0003H1.54199C1.54199 14.6717 5.32892 18.4586 10.0003 18.4586V16.9586ZM3.04199 10.0003C3.04199 6.77289 5.23988 4.05695 8.22173 3.27114L7.83948 1.82066C4.21532 2.77574 1.54199 6.07486 1.54199 10.0003H3.04199ZM6.99707 7.08524C6.99707 5.52854 7.5971 4.11366 8.57989 3.05657L7.48132 2.03522C6.25073 3.35885 5.49707 5.13487 5.49707 7.08524H6.99707Z"
                                fill="currentColor" />
                        </svg>
                    </button>


                    <!-- Sign In Dropdown -->
                    <div class="relative" x-data="{ dropdownOpen: false }" @click.away="dropdownOpen = false">
                        <button @click="dropdownOpen = !dropdownOpen"
                                class="px-4 md:px-5 py-2 md:py-2.5 text-gray-700 dark:text-gray-300 hover:text-brand-500 dark:hover:text-brand-400 font-medium transition-all duration-300 flex items-center space-x-2 {{ $isRTL ? 'space-x-reverse' : '' }}">
                            <span class="text-sm md:text-base">{{ translate('get_started') }}</span>
                        <svg class="w-4 h-4 md:w-5 md:h-5 transition-transform duration-300 text-gray-700 dark:text-gray-300" :class="{ 'rotate-180': dropdownOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                        </button>
                        <div x-show="dropdownOpen"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 transform scale-95 translate-y-[-10px]"
                             x-transition:enter-end="opacity-100 transform scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 transform scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 transform scale-95 translate-y-[-10px]"
                             class="absolute {{ $isRTL ? 'left-0' : 'right-0' }} mt-2 w-56 rounded-lg border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 shadow-xl z-50"
                             style="display: none;">
                            <div class="py-2">
                    <a href="{{ route('client.login') }}"
                                   class="flex items-center space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} px-4 py-3 text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-6 h-6 text-brand-500 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span class="font-medium">{{ translate('sign_in_as_client') }}</span>
                                </a>
                                <a href="{{ route('contractor.login') }}"
                                   class="flex items-center space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} px-4 py-3 text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-6 h-6 text-brand-500 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    <span class="font-medium">{{ translate('sign_in_as_contractor') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>



                    <!-- Mobile Menu Button (Get Started) -->
<!--                    <a href="{{ route('client.register') }}"-->
<!--                       class="lg:hidden px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white rounded-lg font-semibold text-sm transition-all duration-300 transform hover:scale-105 shadow-lg">-->
<!--                        {{ translate('get_started') }}-->
<!--                    </a>-->
                </div>
            </div>

            <!-- Mobile Menu (Additional Actions) -->
            <div x-show="mobileMenuOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform -translate-y-4"
                 x-transition:enter-end="opacity-100 transform translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform translate-y-0"
                 x-transition:leave-end="opacity-0 transform -translate-y-4"
                 class="lg:hidden py-4 border-t border-gray-200 dark:border-gray-700"
                 style="display: none;">
                <div class="flex flex-col space-y-2">
                    <div class="pt-2 border-t border-gray-200 dark:border-gray-700">
                        <a href="{{ route('client.register') }}"
                           class="block px-4 py-2 bg-brand-500 text-white rounded-lg text-center font-semibold">
                            {{ translate('get_started') }}
                    </a>
                </div>
            </div>
        </div>
    </nav>
    </header>

    <!-- Hero Section -->
    <section id="home" class="relative bg-gradient-to-br from-brand-50 via-blue-50 to-purple-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 py-16 sm:py-20 md:py-28 lg:py-36 overflow-hidden">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute inset-0" style="background-image: radial-gradient(circle at 2px 2px, currentColor 1px, transparent 0); background-size: 40px 40px;"></div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center animate-fade-in-up">
                <h1 class="mt-7 text-3xl sm:text-4xl md:text-5xl lg:text-6xl xl:text-7xl font-extrabold text-gray-900 dark:text-white mb-4 sm:mb-6 leading-tight px-2">
                    <span class="block">{{ translate('welcome_to_platform') }}</span>

            </h1>

                <p class="text-base sm:text-lg md:text-xl lg:text-2xl text-gray-600 dark:text-gray-300 mb-8 sm:mb-10 md:mb-12 max-w-3xl mx-auto leading-relaxed delay-100 animate-fade-in-up px-4 mt-8">
                    {{ translate('platform_tagline') }}
                </p>


                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-4 delay-200 animate-fade-in-up px-4 mt-8">
                    <a href="{{ route('client.register') }}"
                       class="w-full sm:w-auto px-6 sm:px-8 py-3 sm:py-4 bg-brand-500 hover:bg-brand-600 text-white rounded-xl font-semibold text-base sm:text-lg transition-all duration-300 transform hover:scale-105 shadow-xl hover:shadow-2xl flex items-center justify-center space-x-2 {{ $isRTL ? 'space-x-reverse' : '' }}">
                        <span>{{ translate('get_started') }}</span>
                        <svg class="w-5 h-5 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                    <a href="#features"
                       class="w-full sm:w-auto px-6 sm:px-8 py-3 sm:py-4 bg-white dark:bg-gray-800 text-brand-500 border-2 border-brand-500 rounded-xl font-semibold text-base sm:text-lg transition-all duration-300 transform hover:scale-105 hover:shadow-lg">
                        {{ translate('learn_more') }}
                    </a>
                </div>
            </div>

            <!-- Hero Feature Highlights -->
            <div class="mt-7 sm:mt-16 md:mt-20 lg:mt-24 delay-300 animate-fade-in-up">
                <div class="max-w-5xl mx-auto px-4 " >
                    <div class="relative">
                        <div class="absolute inset-0 bg-gradient-to-r from-brand-400 to-purple-400 rounded-3xl blur-3xl opacity-20"></div>
                        <div class="relative bg-white dark:bg-gray-800 rounded-2xl md:rounded-3xl p-6 sm:p-8 md:p-10 lg:p-12 shadow-2xl">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 md:gap-8">
                                <div class="text-center p-4 sm:p-6 bg-gradient-to-br from-brand-50 to-brand-100 dark:from-gray-700 dark:to-gray-800 rounded-xl md:rounded-2xl transform hover:scale-105 transition-transform duration-300 border border-brand-200 dark:border-gray-600">
                                    <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-brand-500 to-brand-600 rounded-full flex items-center justify-center mx-auto mb-4 sm:mb-5 shadow-xl ring-4 ring-brand-100 dark:ring-brand-900/30">
                                        <svg class="w-10 h-10 sm:w-12 sm:h-12 md:w-14 md:h-14 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mb-2 sm:mb-3">{{ translate('secure') }}</h3>
                                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ translate('secure_description') }}</p>
                                </div>
                                <div class="text-center p-4 sm:p-6 bg-gradient-to-br from-green-50 to-green-100 dark:from-gray-700 dark:to-gray-800 rounded-xl md:rounded-2xl transform hover:scale-105 transition-transform duration-300 border border-green-200 dark:border-gray-600">
                                    <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-green-500 to-green-600 rounded-full flex items-center justify-center mx-auto mb-4 sm:mb-5 shadow-xl ring-4 ring-green-100 dark:ring-green-900/30">
                                        <svg class="w-10 h-10 sm:w-12 sm:h-12 md:w-14 md:h-14 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mb-2 sm:mb-3">{{ translate('fast') }}</h3>
                                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ translate('fast_description') }}</p>
                                </div>
                                <div class="text-center p-4 sm:p-6 bg-gradient-to-br from-purple-50 to-purple-100 dark:from-gray-700 dark:to-gray-800 rounded-xl md:rounded-2xl transform hover:scale-105 transition-transform duration-300 border border-purple-200 dark:border-gray-600">
                                    <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-purple-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4 sm:mb-5 shadow-xl ring-4 ring-purple-100 dark:ring-purple-900/30">
                                        <svg class="w-10 h-10 sm:w-12 sm:h-12 md:w-14 md:h-14 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mb-2 sm:mb-3">{{ translate('reliable') }}</h3>
                                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ translate('reliable_description') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="mt-7 py-16 sm:py-20 md:py-24 lg:py-28 bg-white dark:bg-gray-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-7">
            <div class="text-center mb-12 sm:mb-16 md:mb-20">
                <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4 animate-fade-in-up px-2">
                    {{ translate('platform_features') }}
                </h2>
                <p class="text-base mt-4 sm:text-lg md:text-xl text-gray-600 dark:text-gray-400 max-w-2xl mx-auto animate-fade-in-up delay-100 px-4">
                    {{ translate('platform_features_description') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6 md:gap-8">
                <!-- Feature 1: Project Management -->
                <div class="group bg-gray-50 dark:bg-gray-800 rounded-xl md:rounded-2xl p-6 sm:p-7 md:p-8 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 animate-fade-in-up delay-100 border border-gray-200 dark:border-gray-700">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 bg-gradient-to-br from-brand-500 to-brand-600 rounded-xl md:rounded-2xl flex items-center justify-center mb-5 sm:mb-6 group-hover:scale-110 transition-transform duration-300 shadow-xl ring-4 ring-brand-100 dark:ring-brand-900/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('feature_project_management_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('feature_project_management_description') }}
                    </p>
                </div>

                <!-- Feature 2: Technical Evaluation -->
                <div class="group bg-gray-50 dark:bg-gray-800 rounded-xl md:rounded-2xl p-6 sm:p-7 md:p-8 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 animate-fade-in-up delay-200 border border-gray-200 dark:border-gray-700">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 bg-gradient-to-br from-green-500 to-green-600 rounded-xl md:rounded-2xl flex items-center justify-center mb-5 sm:mb-6 group-hover:scale-110 transition-transform duration-300 shadow-xl ring-4 ring-green-100 dark:ring-green-900/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('feature_technical_evaluation_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('feature_technical_evaluation_description') }}
                    </p>
                </div>

                <!-- Feature 3: Anonymous Bidding -->
                <div class="group bg-gray-50 dark:bg-gray-800 rounded-xl md:rounded-2xl p-6 sm:p-7 md:p-8 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 animate-fade-in-up delay-300 border border-gray-200 dark:border-gray-700">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl md:rounded-2xl flex items-center justify-center mb-5 sm:mb-6 group-hover:scale-110 transition-transform duration-300 shadow-xl ring-4 ring-purple-100 dark:ring-purple-900/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('feature_anonymous_bidding_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('feature_anonymous_bidding_description') }}
                    </p>
                </div>

                <!-- Feature 4: Secure Platform -->
                <div class="group bg-gray-50 dark:bg-gray-800 rounded-xl md:rounded-2xl p-6 sm:p-7 md:p-8 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 animate-fade-in-up delay-400 border border-gray-200 dark:border-gray-700">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 bg-gradient-to-br from-red-500 to-red-600 rounded-xl md:rounded-2xl flex items-center justify-center mb-5 sm:mb-6 group-hover:scale-110 transition-transform duration-300 shadow-xl ring-4 ring-red-100 dark:ring-red-900/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('feature_secure_platform_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('feature_secure_platform_description') }}
                    </p>
                </div>

                <!-- Feature 5: Real-time Tracking -->
                <div class="group bg-gray-50 dark:bg-gray-800 rounded-xl md:rounded-2xl p-6 sm:p-7 md:p-8 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 animate-fade-in-up delay-500 border border-gray-200 dark:border-gray-700">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl md:rounded-2xl flex items-center justify-center mb-5 sm:mb-6 group-hover:scale-110 transition-transform duration-300 shadow-xl ring-4 ring-blue-100 dark:ring-blue-900/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('feature_realtime_tracking_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('feature_realtime_tracking_description') }}
                    </p>
                </div>

                <!-- Feature 6: Multi-language Support -->
                <div class="group bg-gray-50 dark:bg-gray-800 rounded-xl md:rounded-2xl p-6 sm:p-7 md:p-8 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 animate-fade-in-up delay-500 border border-gray-200 dark:border-gray-700">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl md:rounded-2xl flex items-center justify-center mb-5 sm:mb-6 group-hover:scale-110 transition-transform duration-300 shadow-xl ring-4 ring-yellow-100 dark:ring-yellow-900/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-gray-900 dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                        </svg>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('feature_multilanguage_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('feature_multilanguage_description') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="mt-7 py-16 sm:py-20 md:py-24 lg:py-28 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12 sm:mb-16 md:mb-20">
                <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4 px-2">
                    {{ translate('how_it_works') }}
                </h2>
                <p class="text-base sm:text-lg md:text-xl text-gray-600 dark:text-gray-400 max-w-2xl mx-auto px-4">
                    {{ translate('how_it_works_description') }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8 md:gap-10">
                <!-- Step 1 -->
                <div class="text-center group animate-fade-in-up delay-100">
                    <div class="relative mb-6 sm:mb-8">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-brand-500 to-brand-600 rounded-full flex items-center justify-center mx-auto text-3xl sm:text-4xl font-bold text-white shadow-xl group-hover:scale-110 transition-transform duration-300">
                            1
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 sm:w-8 sm:h-8 bg-green-500 rounded-full flex items-center justify-center shadow-lg">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('step_create_project_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('step_create_project_description') }}
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="text-center group animate-fade-in-up delay-200">
                    <div class="relative mb-6 sm:mb-8">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-brand-500 to-brand-600 rounded-full flex items-center justify-center mx-auto text-3xl sm:text-4xl font-bold text-white shadow-xl group-hover:scale-110 transition-transform duration-300">
                            2
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 sm:w-8 sm:h-8 bg-green-500 rounded-full flex items-center justify-center shadow-lg">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('step_receive_bids_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('step_receive_bids_description') }}
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="text-center group animate-fade-in-up delay-300">
                    <div class="relative mb-6 sm:mb-8">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-brand-500 to-brand-600 rounded-full flex items-center justify-center mx-auto text-3xl sm:text-4xl font-bold text-white shadow-xl group-hover:scale-110 transition-transform duration-300">
                            3
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 sm:w-8 sm:h-8 bg-green-500 rounded-full flex items-center justify-center shadow-lg">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('step_technical_evaluation_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('step_technical_evaluation_description') }}
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="text-center group animate-fade-in-up delay-400">
                    <div class="relative mb-6 sm:mb-8">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 bg-gradient-to-br from-brand-500 to-brand-600 rounded-full flex items-center justify-center mx-auto text-3xl sm:text-4xl font-bold text-white shadow-xl group-hover:scale-110 transition-transform duration-300">
                            4
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 sm:w-8 sm:h-8 bg-green-500 rounded-full flex items-center justify-center shadow-lg">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900 dark:text-white mb-3 sm:mb-4">
                        {{ translate('step_open_tender_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                        {{ translate('step_open_tender_description') }}
                    </p>
                </div>
            </div>
        </div>
    </section>


    <!-- About Section -->
    <section id="about" class="mt-7 py-16 sm:py-20 md:py-24 lg:py-28 bg-white dark:bg-gray-900">
        <div class=" mt-7 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 sm:gap-12 lg:gap-16 items-center">
                <div class="animate-slide-in-left">
                    <h2 class="text-3xl sm:text-4xl md:text-5xl font-bold text-gray-900 dark:text-white mb-6">
                        {{ translate('about_platform_title') }}
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-400 mb-6 leading-relaxed">
                        {{ translate('about_platform_description') }}
                    </p>
                    <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                        {{ translate('about_platform_mission') }}
                    </p>
                    <div class="space-y-4">

                        <div class="flex items-center space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} animate-fade-in-up delay-100">
                            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>

                            <span style="margin: 10px;" class="text-gray-900 dark:text-white font-medium text-lg">{{ translate('benefit_transparency') }}</span>
                        </div>

                        <div class="flex items-center space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} animate-fade-in-up delay-200">
                            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span style="margin: 10px;" class="text-gray-900 dark:text-white font-medium text-lg">{{ translate('benefit_efficiency') }}</span>
                        </div>

                        <div class="flex items-center space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} animate-fade-in-up delay-300">

                            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>

                            <span style="margin: 10px;" class="text-gray-900 dark:text-white font-medium text-lg">{{ translate('benefit_security') }}</span>
                        </div>
                    </div>
                </div>
                <div class="animate-slide-in-right mt-7">
                    <div class="bg-gradient-to-br from-brand-500 via-brand-600 to-purple-600 rounded-3xl p-8 md:p-12 text-white shadow-2xl transform hover:scale-105 transition-transform duration-300">
                        <h3 class="text-3xl sm:text-4xl md:text-5xl font-bold text-gray-900 dark:text-white mb-6">
                            {{ translate('platform_statistics') }}
                        </h3>



                        <div class="space-y-6">
                            <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6">
                                <div class="text-5xl font-bold mb-2 text-gray-900 dark:text-white">{{ number_format($stats['active_projects'] ?? 0) }}</div>
                                <div class="text-gray-600 dark:text-gray-400 text-lg">{{ translate('stat_active_projects_label') }}</div>
                            </div>
                            <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6">
                                <div class="text-5xl font-bold mb-2 text-gray-900 dark:text-white">{{ number_format($stats['contractors'] ?? 0) }}</div>
                                <div class="text-gray-600 dark:text-gray-400 text-lg">{{ translate('stat_registered_contractors_label') }}</div>
                            </div>
                            <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6">
                                <div class="text-5xl font-bold mb-2 text-gray-900 dark:text-white">{{ number_format($stats['completed_tenders'] ?? 0) }}</div>
                                <div class="text-gray-600 dark:text-gray-400 text-lg">{{ translate('stat_successful_tenders_label') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="mt-7 py-16 sm:py-20 md:py-24 lg:py-28 bg-gradient-to-r from-brand-500 via-brand-600 to-purple-600 relative overflow-hidden">
        <div class="absolute inset-0 opacity-20">
            <div class="absolute inset-0" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 40px 40px;"></div>
        </div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 dark:text-white mb-4 sm:mb-6 animate-fade-in-up px-2">


                {{ translate('ready_to_get_started') }}
            </h2>


            <p class="text-base sm:text-lg md:text-xl lg:text-2xl text-gray-800 dark:text-gray-400 mb-8 sm:mb-10 max-w-2xl mx-auto animate-fade-in-up delay-100 px-4">
                {{ translate('cta_description') }}
            </p>







            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-4 animate-fade-in-up delay-200 px-4">

                <a href="{{ route('client.register') }}"
                   class="w-full sm:w-auto px-6 sm:px-8 py-3 sm:py-4 text-brand-500  bg-white hover:bg-grey-600 text-lg rounded-xl font-semibold text-base sm:text-lg transition-all duration-300 transform hover:scale-105 shadow-xl hover:shadow-2xl flex items-center justify-center space-x-2 {{ $isRTL ? 'space-x-reverse' : '' }}">
                    <svg class="w-5 h-5 text-brand-500 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>

                    <span style="padding: 5px">{{ translate('register_as_client') }}</span>
                </a>

                <a href="{{ route('contractor.register') }}"
                   class="w-full sm:w-auto px-6 sm:px-8 py-3 sm:py-4 bg-brand-500 hover:bg-brand-600 text-white rounded-xl font-semibold text-base sm:text-lg transition-all duration-300 transform hover:scale-105 shadow-xl hover:shadow-2xl flex items-center justify-center space-x-2 {{ $isRTL ? 'space-x-reverse' : '' }}">
                    <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span style="padding: 5px">{{ translate('register_as_contractor') }}</span>
                </a>



            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-300 py-10 sm:py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8 md:gap-12 mb-8 sm:mb-10">
                <!-- Company Info -->
                <div class="mt-6">
                    <div class="flex items-center space-x-3 {{ $isRTL ? 'space-x-reverse' : '' }} mb-4">
                        <div class="w-10 h-10 bg-gradient-to-br  from-brand-50 to-brand-100 dark:from-gray-300 dark:to-gray-500  rounded-lg flex items-center justify-center">
                            @if(file_exists(public_path('images/logo/logo-icon.png')))
                                <img src="/images/logo/logo-icon.png" alt="Trust Tender" class="w-8 h-8" />
                            @else
                                <svg class="w-6 h-6 text-white dark:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            @endif
                        </div>

                        <span  style="margin-right: 10px; margin-left: 10px"  class="text-white font-bold text-xl">{{ translate('platform_name') }}</span>
                    </div>
                    <p class="text-gray-400 leading-relaxed">
                        {{ translate('footer_company_description') }}
                    </p>
                </div>

                <!-- Quick Links -->
                <div class="mt-6">
                    <h4 class="text-white font-semibold text-lg mb-4">{{ translate('quick_links') }}</h4>
                    <ul class="space-y-3">
                        <li><a href="#home" class="hover:text-white transition-colors duration-300">{{ translate('home') }}</a></li>
                        <li><a href="#features" class="hover:text-white transition-colors duration-300">{{ translate('features') }}</a></li>
                        <li><a href="#how-it-works" class="hover:text-white transition-colors duration-300">{{ translate('how_it_works') }}</a></li>
                        <li><a href="#about" class="hover:text-white transition-colors duration-300">{{ translate('about') }}</a></li>
                    </ul>
                </div>

                <!-- For Users -->
                <div>
                    <h4 class="text-white font-semibold text-lg mb-4">{{ translate('for_users') }}</h4>
                    <ul class="space-y-3">
                        <li><a href="{{ route('client.login') }}" class="hover:text-white transition-colors duration-300">{{ translate('client_login') }}</a></li>
                        <li><a href="{{ route('contractor.login') }}" class="hover:text-white transition-colors duration-300">{{ translate('contractor_login') }}</a></li>
                        <li><a href="{{ route('client.register') }}" class="hover:text-white transition-colors duration-300">{{ translate('client_register') }}</a></li>
                        <li><a href="{{ route('contractor.register') }}" class="hover:text-white transition-colors duration-300">{{ translate('contractor_register') }}</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h4 class="text-white font-semibold text-lg mb-4">{{ translate('contact_us') }}</h4>
                    <ul class="space-y-3">
                        <li class="flex items-center space-x-2 {{ $isRTL ? 'space-x-reverse' : '' }}">
                            <svg class="w-5 h-5 text-brand-400 dark:text-brand-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>{{ translate('contact_email') }}</span>
                        </li>
<!--                        <li class="flex items-center space-x-2 {{ $isRTL ? 'space-x-reverse' : '' }}">-->
<!--                            <svg class="w-5 h-5 text-brand-400 dark:text-brand-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">-->
<!--                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />-->
<!--                            </svg>-->
<!--                            <span>{{ translate('contact_phone') }}</span>-->
<!--                        </li>-->
                    </ul>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-8 text-center">
                <p class="text-gray-400">
                    &copy; {{ date('Y') }} {{ translate('platform_name') }}. {{ translate('all_rights_reserved') }}.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
