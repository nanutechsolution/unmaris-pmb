<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- SEO & META TAGS -->
    <title>PMB UNMARIS - Universitas Stella Maris Sumba</title>
    <meta name="description"
        content="Pendaftaran Mahasiswa Baru Universitas Stella Maris Sumba. Kampus berbasis teknologi pertama di Sumba.">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- logo --}}
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta name="google-site-verification" content="0VnvIW71PqVxscZScXyOmTWHBzVBzU2wyvt6kU7022w" />
</head>

<body
    class="font-sans antialiased bg-yellow-50 text-black selection:bg-unmaris-blue selection:text-white relative pb-20 md:pb-0">

    @php
    // Public context: follow the period that is actually open right now.
    $isRegistrationOpen = (bool) ($gelombangAktif ?? null);

    // Registration fee: use the configured value, with a safe default.
    $biayaPendaftaran = (int) ($settings->biaya_pendaftaran ?? 200000);
    $biayaHero = ($biayaPendaftaran >= 1000 && $biayaPendaftaran % 1000 === 0)
    ? 'Rp ' . number_format($biayaPendaftaran / 1000, 0, ',', '.') . 'rb'
    : 'Rp ' . number_format($biayaPendaftaran, 0, ',', '.');

    // Committee contacts: fall back to the primary WhatsApp number when the
    // detailed contact list has not been configured yet.
    $kontakPanitia = $settings->admin_contacts ?? [];
    if (empty($kontakPanitia) && !empty($settings->no_wa_admin)) {
    $kontakPanitia = [['name' => 'Panitia PMB', 'phone' => $settings->no_wa_admin]];
    }

    // Public study-program list (database first, canonical fallback).
    $prodis = \App\Models\StudyProgram::activeList();
    @endphp

    <!-- NAVBAR -->
    <nav
        class="fixed top-0 w-full z-50 bg-white border-b-4 border-black px-4 md:px-8 py-4 flex justify-between items-center shadow-sm">

        <!-- Logo -->
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}"
                onerror="this.src='https://ui-avatars.com/api/?name=UN&background=1e3a8a&color=facc15'"
                class="h-10 w-10 rounded-full bg-white">
            <span class="font-black text-xl tracking-tighter uppercase text-unmaris-blue hidden md:block">
                PMB UNMARIS
            </span>
        </div>

        <!-- Menu -->
        <div class="flex items-center gap-2 md:gap-3">

            @if (Route::has('login'))
            @auth
            <a href="{{ url('/dashboard') }}"
                class="font-black text-sm uppercase px-4 py-2 border-2 border-black bg-unmaris-blue text-white hover:bg-blue-800 hover:shadow-neo transition-all rounded">
                Dashboard 🚀
            </a>
            @else

            <!-- Login -->
            <a href="{{ route('login') }}"
                class="font-bold text-sm uppercase px-3 md:px-4 py-2 hover:underline decoration-4 underline-offset-4 decoration-unmaris-yellow text-unmaris-blue">
                Masuk
            </a>

            <!-- Register -->
            @if (Route::has('register'))
            @if ($isRegistrationOpen)
            <a href="{{ route('register') }}"
                class="font-black text-sm uppercase px-3 md:px-4 py-2 border-2 border-black bg-unmaris-yellow text-unmaris-blue shadow-neo hover:shadow-none hover:translate-x-[2px] hover:translate-y-[2px] transition-all rounded">
                Daftar
            </a>
            @else
            <button disabled
                class="font-black text-sm uppercase px-3 md:px-4 py-2 border-2 border-gray-400 bg-gray-200 text-gray-500 cursor-not-allowed rounded">
                Belum Dibuka
            </button>
            @endif
            @endif

            @endauth
            @endif

        </div>
    </nav>

    <!-- HERO SECTION (MODERN & VIBRANT) -->
    <header class="relative pt-32 pb-24 px-6 overflow-hidden bg-yellow-50">

        <!-- Background Pattern (Grid Tech Style) -->
        <div class="absolute inset-0 opacity-[0.03]"
            style="background-image: radial-gradient(#000 1px, transparent 1px); background-size: 30px 30px;">
        </div>

        <!-- Floating Decorations (Agar lebih hidup) -->
        <div class="absolute top-20 left-10 md:left-40 text-6xl animate-bounce-slight opacity-80"
            style="animation-duration: 3s;">✨</div>
        <div class="absolute bottom-20 right-5 md:right-40 text-6xl animate-bounce-slight opacity-80"
            style="animation-duration: 4s; animation-delay: 1s;">🎓</div>
        <div class="absolute top-40 right-10 md:right-20 text-4xl animate-bounce-slight opacity-60 hidden md:block"
            style="animation-duration: 5s;">🚀</div>

        <div class="max-w-7xl mx-auto text-center relative z-10">

            <!-- Badge Tahun Ajaran -->
            <div class="inline-block relative group cursor-default mb-6">
                <div class="absolute inset-0 bg-black translate-x-1 translate-y-1 rounded-lg"></div>
                <div
                    class="relative bg-unmaris-blue text-white px-6 py-2 font-black text-sm md:text-base uppercase tracking-widest border-2 border-black rounded-lg transform -rotate-2 group-hover:rotate-0 transition-transform duration-300">
                    Penerimaan Mahasiswa Baru
                    @if ($tahunAkademikPublik ?? null)
                    T.A. {{ $tahunAkademikPublik }}
                    @endif
                </div>
            </div>

            <!-- Headline Utama -->
            <h1
                class="text-5xl md:text-8xl font-black text-unmaris-blue mb-8 leading-tight tracking-tight drop-shadow-sm">
                Hanya
                <br class="md:hidden">
                <!-- Highlight 500rb (Vibrant & Alive) -->
                <span
                    class="relative inline-block mx-2 transform -rotate-2 hover:rotate-0 transition-transform duration-300 cursor-pointer group my-2 md:my-0">
                    <!-- Efek Glow Belakang -->
                    <span
                        class="absolute inset-0 bg-yellow-400 blur-2xl opacity-60 group-hover:opacity-100 animate-pulse transition-opacity duration-500"></span>

                    <!-- Teks Utama dengan Gradient & Border -->
                    <span
                        class="relative block bg-gradient-to-r from-red-600 via-orange-500 to-yellow-500 text-transparent bg-clip-text px-6 py-2 border-4 border-black bg-white rounded-xl shadow-[6px_6px_0px_0px_#000]">
                        Rp 500rb

                        <!-- {{ $biayaHero }} -->
                    </span>
                </span>
                <br>
                <span style="text-shadow: 3px 3px 0px #FACC15;">Sudah Bisa Kuliah!</span>
            </h1>

            <!-- Subheadline: Gratis Dana Pembangunan -->
            <div class="flex flex-col md:flex-row justify-center items-center gap-3 mb-10">
                <div
                    class="bg-green-500 text-white font-black px-4 py-2 text-lg uppercase border-2 border-black transform -rotate-1 shadow-[4px_4px_0px_0px_#000] hover:scale-105 transition-transform">
                    ✅ GRATIS DANA PEMBANGUNAN
                </div>
                <p class="text-lg md:text-xl font-bold text-gray-700 mt-2 md:mt-0">
                    di <strong>UNIVERSITAS Stella Maris Sumba</strong>.
                </p>
            </div>

            <p
                class="text-base md:text-lg font-medium text-gray-600 max-w-2xl mx-auto mb-10 leading-relaxed border-l-4 border-unmaris-yellow pl-4 md:border-none md:pl-0 text-left md:text-center">
                Jadilah bagian dari <span class="bg-yellow-200 px-1 font-bold text-black">Kampus Berbasis Teknologi
                    Pertama</span> di Sumba. Kami menggabungkan visi global dengan kearifan lokal untuk masa depanmu
                yang cerah.
            </p>

            <!-- Action Buttons -->
            <div class="flex flex-col md:flex-row gap-4 justify-center items-center">
                @if ($isRegistrationOpen)
                <a href="{{ route('register') }}" class="group relative inline-block focus:outline-none focus:ring">
                    <span
                        class="absolute inset-0 translate-x-1.5 translate-y-1.5 bg-black transition-transform group-hover:translate-y-0 group-hover:translate-x-0 rounded-xl"></span>
                    <span
                        class="relative inline-flex items-center gap-2 px-8 py-4 text-lg md:text-xl font-black uppercase tracking-widest text-unmaris-blue bg-unmaris-yellow border-2 border-black rounded-xl group-active:text-opacity-75">
                        🚀 Daftar Sekarang
                    </span>
                </a>
                @else
                <button disabled
                    class="bg-gray-200 text-gray-500 text-lg md:text-xl font-black py-4 px-8 border-2 border-gray-400 rounded-xl uppercase flex items-center justify-center gap-2 cursor-not-allowed">
                    ⏳ Pendaftaran Segera Dibuka
                </button>
                @endif

                <a href="#prodi" class="group relative inline-block focus:outline-none focus:ring">
                    <span
                        class="absolute inset-0 translate-x-1.5 translate-y-1.5 bg-black transition-transform group-hover:translate-y-0 group-hover:translate-x-0 rounded-xl"></span>
                    <span
                        class="relative inline-flex items-center gap-2 px-8 py-4 text-lg md:text-xl font-black uppercase tracking-widest text-black bg-white border-2 border-black rounded-xl group-active:text-opacity-75">
                        🔍 Lihat Jurusan
                    </span>
                </a>
            </div>
        </div>
    </header>

    <!-- SECTION TRUST & AKREDITASI (INFINITE SLIDER) -->
    <section class="bg-white border-y-4 border-black py-8 relative overflow-hidden">
        <!-- Background Noise -->
        <div class="absolute inset-0 opacity-50"
            style="background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 20px 20px;"></div>

        <div class="max-w-7xl mx-auto px-6 relative z-10 text-center">
            <p class="text-xs md:text-sm font-bold text-gray-500 uppercase tracking-widest mb-8">
                Terakreditasi & Diakui Oleh Pemerintah Republik Indonesia
            </p>

            <!-- LOGO SLIDER CONTAINER -->
            <div class="relative w-full overflow-hidden mask-image-linear-gradient">
                <!-- CSS Mask untuk efek fade di kiri & kanan -->
                <style>
                    .mask-image-linear-gradient {
                        mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);
                        -webkit-mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);
                    }

                    @keyframes scroll {
                        0% {
                            transform: translateX(0);
                        }

                        100% {
                            transform: translateX(-50%);
                        }
                    }

                    .animate-scroll {
                        animation: scroll 20s linear infinite;
                    }

                    /* Pause saat di-hover */
                    .animate-scroll:hover {
                        animation-play-state: paused;
                    }
                </style>

                <div class="flex items-center gap-16 animate-scroll w-[200%]">
                    <!-- LOGO SET 1 -->
                    <div
                        class="flex items-center justify-around w-1/2 gap-16 grayscale hover:grayscale-0 transition-all duration-500">
                        <!-- Tut Wuri Handayani -->
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/9c/Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg/400px-Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg.png"
                            class="h-16 md:h-20 object-contain hover:scale-110 transition-transform" alt="Kemdikbud">

                        <!-- Kampus Merdeka -->
                        <img src="{{asset('images/kampusmerdeka.jpg')}}"
                            class="h-12 md:h-16 object-contain hover:scale-110 transition-transform"
                            alt="Kampus Merdeka">

                        <!-- BAN-PT -->
                        <img src="{{asset('images/banpt.png')}}"
                            onerror="this.src='https://placehold.co/150x80/transparent/000?text=BAN-PT'"
                            class="h-14 md:h-18 object-contain hover:scale-110 transition-transform" alt="BAN-PT">

                        <!-- PDDikti (Logo Tambahan agar lebih panjang) -->
                        <img src="{{asset('images/pddikti.png')}}"
                            onerror="this.src='https://placehold.co/150x80/transparent/000?text=PDDIKTI'"
                            class="h-10 md:h-14 object-contain hover:scale-110 transition-transform" alt="PDDikti">

                        <!-- logo Kampus -->

                        <img src="{{asset('images/logo.png')}}"
                            onerror="this.src='https://placehold.co/150x80/transparent/000?text=logo'"
                            class="h-10 md:h-14 object-contain hover:scale-110 transition-transform" alt="PDDikti">

                    </div>

                    <div
                        class="flex items-center justify-around w-1/2 gap-16 grayscale hover:grayscale-0 transition-all duration-500">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/9c/Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg/400px-Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg.png"
                            class="h-16 md:h-20 object-contain hover:scale-110 transition-transform" alt="Kemdikbud">

                        <img src="{{ asset('images/kampusmerdeka.jpg') }}"
                            class="h-12 md:h-16 object-contain hover:scale-110 transition-transform"
                            alt="Kampus Merdeka">

                        <img src=" {{ asset('images/banpt.png') }}"
                            onerror="this.src='https://placehold.co/150x80/transparent/000?text=BAN-PT'"
                            class="h-14 md:h-18 object-contain hover:scale-110 transition-transform" alt="BAN-PT">

                        <img src="https://pddikti.kemdikbud.go.id/asset/gambar/logopddikti.png"
                            onerror="this.src='https://placehold.co/150x80/transparent/000?text=PDDIKTI'"
                            class="h-10 md:h-14 object-contain hover:scale-110 transition-transform" alt="PDDikti">

                        <!-- logo Kampus    -->
                        <img src="{{asset('images/logo.png')}}"
                            onerror="this.src='https://placehold.co/150x80/transparent/000?text=logo'"
                            class="h-10 md:h-14 object-contain hover:scale-110 transition-transform" alt="Logo Kampus">
                    </div>
                </div>
            </div>

            <div
                class="mt-8 inline-block bg-blue-50 border-2 border-unmaris-blue px-4 py-2 rounded-full shadow-[2px_2px_0px_0px_#1e3a8a] transform hover:scale-105 transition">
                <p class="text-xs md:text-sm font-black text-unmaris-blue flex items-center justify-center gap-2">
                    <span class="text-lg">📜</span>
                    SK BAN-PT No: 2230/SK/BAN-PT/Ak.P/PT/XII/2024
                </p>
            </div>
        </div>
    </section>


    <!-- SECTION 2: FASILITAS & KEUNGGULAN (INTERACTIVE GALLERY) -->
    <section class="bg-unmaris-blue border-b-4 border-black py-16 md:py-24 text-white relative overflow-hidden">

        <!-- Background Decoration -->
        <div
            class="absolute top-0 right-0 p-10 opacity-10 text-9xl font-black text-white select-none pointer-events-none">
            UNMARIS</div>
        <div
            class="absolute bottom-0 left-0 p-10 opacity-10 text-9xl font-black text-white select-none pointer-events-none">
            {{ ($tahunAkademikPublik ?? null) ? substr($tahunAkademikPublik, 0, 4) : date('Y') }}
        </div>

        <div class="max-w-7xl mx-auto px-6 relative z-10" x-data="{
            active: 0,
            lightboxOpen: false,
            lightboxImage: '',
            slides: {{ $facilitySlides->map(function ($slide) {
                    $rawImages = is_string($slide->images) ? json_decode($slide->images, true) : $slide->images;
                    $rawImages = is_array($rawImages) ? $rawImages : [];
            
                    return [
                        'title' => $slide->title,
                        'desc' => $slide->description,
                        'icon' => $slide->icon,
                        'images' => collect($rawImages)->map(function ($img) {
                                return \Illuminate\Support\Str::startsWith($img, 'http') ? $img : asset('storage/' . $img);
                            })->values()->toArray(),
                    ];
                })->toJson() }},
        
            next() {
                this.active = (this.active + 1) % this.slides.length;
            },
            prev() {
                this.active = (this.active - 1 + this.slides.length) % this.slides.length;
            },
            openZoom(url) {
                this.lightboxImage = url;
                this.lightboxOpen = true;
            },
            init() {
                if (this.slides.length > 0) {
                    setInterval(() => {
                        // Hanya auto-slide jika lightbox sedang tertutup
                        if (!this.lightboxOpen) {
                            this.next();
                        }
                    }, 9000);
                }
            }
        }"
            @keydown.escape.window="lightboxOpen = false">

            <!-- Header Section -->
            <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
                <div>
                    <h2 class="text-3xl md:text-5xl font-black text-white uppercase leading-none mb-2">
                        Fasilitas <span class="text-unmaris-yellow">Unggulan</span>
                    </h2>
                    <p class="text-blue-200 font-bold max-w-xl text-lg">
                        Bukti nyata fasilitas modern untuk menunjang masa depanmu.
                    </p>
                </div>

                <!-- Slider Controls -->
                <div class="flex gap-3" x-show="slides.length > 1">
                    <button @click="prev()"
                        class="w-12 h-12 flex items-center justify-center border-2 border-white bg-transparent hover:bg-white hover:text-unmaris-blue text-white rounded-full transition-all text-xl font-bold">←</button>
                    <button @click="next()"
                        class="w-12 h-12 flex items-center justify-center border-2 border-white bg-unmaris-yellow text-unmaris-blue border-black hover:scale-110 rounded-full transition-all text-xl font-bold shadow-[4px_4px_0px_0px_#000]">→</button>
                </div>
            </div>

            <!-- MAIN SLIDER CONTENT -->
            <div class="relative h-[550px] md:h-[500px]">

                <template x-if="slides.length === 0">
                    <div
                        class="absolute inset-0 flex items-center justify-center border-4 border-dashed border-white/20 rounded-2xl">
                        <p class="text-white/50 font-bold text-xl">Belum ada data fasilitas.</p>
                    </div>
                </template>

                <template x-for="(slide, index) in slides" :key="index">
                    <div x-show="active === index" x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 translate-x-20"
                        x-transition:enter-end="opacity-100 translate-x-0"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 translate-x-0"
                        x-transition:leave-end="opacity-0 -translate-x-20" class="absolute inset-0 w-full h-full">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 h-full">

                            <!-- Image Side (INTERACTIVE MINI SLIDER) -->
                            <div class="relative h-64 md:h-full border-4 border-black rounded-2xl overflow-hidden shadow-[8px_8px_0px_0px_#FACC15] group bg-gray-900"
                                x-data="{
                                    currentImg: 0,
                                    imgCount: slide.images.length,
                                    timer: null,
                                    startTimer() {
                                        if (this.imgCount > 1) {
                                            this.timer = setInterval(() => {
                                                this.currentImg = (this.currentImg + 1) % this.imgCount;
                                            }, 3000);
                                        }
                                    },
                                    stopTimer() {
                                        clearInterval(this.timer);
                                    }
                                }" x-init="startTimer()" @mouseenter="stopTimer()"
                                @mouseleave="startTimer()">

                                <!-- Looping Gambar Internal -->
                                <template x-for="(imgUrl, imgIndex) in slide.images" :key="imgIndex">
                                    <div class="absolute inset-0 w-full h-full cursor-zoom-in"
                                        x-show="currentImg === imgIndex"
                                        x-transition:enter="transition ease-in duration-700"
                                        x-transition:enter-start="opacity-0 scale-105"
                                        x-transition:enter-end="opacity-100 scale-100"
                                        x-transition:leave="transition ease-out duration-700"
                                        x-transition:leave-start="opacity-100 scale-100"
                                        x-transition:leave-end="opacity-0 scale-95" @click="openZoom(imgUrl)">
                                        <img :src="imgUrl" :alt="slide.title"
                                            class="w-full h-full object-cover">

                                        <!-- Overlay Hint (Muncul saat hover) -->
                                        <div
                                            class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center pointer-events-none">
                                            <span
                                                class="bg-black/50 text-white px-3 py-1 rounded-full text-sm font-bold backdrop-blur-sm border border-white/30">
                                                🔍 Klik untuk Perbesar
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <!-- Fallback -->
                                <div x-show="imgCount === 0"
                                    class="absolute inset-0 flex items-center justify-center bg-gray-800 text-gray-500 font-bold">
                                    No Image Available
                                </div>

                                <!-- Badge Icon -->
                                <div class="absolute top-4 left-4 bg-white text-4xl w-16 h-16 flex items-center justify-center border-4 border-black rounded-full shadow-neo z-10 pointer-events-none"
                                    x-text="slide.icon"></div>

                                <!-- Interactive Dots (Bisa Diklik) -->
                                <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2 z-10"
                                    x-show="imgCount > 1">
                                    <template x-for="(img, i) in slide.images">
                                        <button @click="currentImg = i"
                                            class="h-2 rounded-full transition-all duration-300 shadow-sm border border-black/20 hover:scale-125 focus:outline-none"
                                            :class="currentImg === i ? 'w-8 bg-unmaris-yellow' :
                                                'w-2 bg-white/70 hover:bg-white'">
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Text Side -->
                            <div class="flex flex-col justify-center text-left p-2">
                                <h3 class="text-3xl md:text-5xl font-black text-white mb-4 leading-tight"
                                    x-text="slide.title"></h3>
                                <div class="w-24 h-2 bg-unmaris-yellow mb-6"></div>
                                <p class="text-lg md:text-xl text-blue-100 leading-relaxed font-medium"
                                    x-text="slide.desc"></p>
                            </div>
                        </div>

                    </div>
                </template>
            </div>

            <!-- Dots Indicator Utama -->
            <div class="flex justify-center md:justify-start gap-3 mt-8" x-show="slides.length > 1">
                <template x-for="(slide, index) in slides" :key="index">
                    <button @click="active = index" class="h-3 rounded-full transition-all duration-300"
                        :class="active === index ? 'w-12 bg-unmaris-yellow' : 'w-3 bg-white/30 hover:bg-white'">
                    </button>
                </template>
            </div>

            <!-- LIGHTBOX MODAL (FULLSCREEN ZOOM) -->
            <div x-show="lightboxOpen" style="display: none;" x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-sm"
                @click.self="lightboxOpen = false">

                <div class="relative max-w-5xl w-full max-h-screen flex flex-col items-center">
                    <!-- Close Button -->
                    <button @click="lightboxOpen = false"
                        class="absolute -top-12 right-0 text-white hover:text-unmaris-yellow transition-colors">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>

                    <!-- Zoomed Image -->
                    <img :src="lightboxImage"
                        class="max-w-full max-h-[85vh] rounded-lg shadow-2xl border-2 border-white/20 object-contain">

                    <p class="text-white/50 text-sm mt-4 font-bold">Tekan ESC atau klik area gelap untuk menutup</p>
                </div>
            </div>

        </div>
    </section>

    <!-- JADWAL & BIAYA -->
    <section class="py-20 px-6 max-w-7xl mx-auto bg-gray-50 border-y-4 border-black">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-10 items-start">

            <!-- BIAYA PENDAFTARAN -->
            <div class="lg:col-span-2 bg-white border-4 border-black shadow-neo-lg rounded-3xl p-8 relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-green-500 text-white px-4 py-2 font-black text-sm border-b-4 border-l-4 border-black rounded-bl-xl">
                    TERMURAH!
                </div>
                <h2 class="text-3xl font-black text-unmaris-blue mb-4 uppercase">💰 Biaya Pendaftaran</h2>
                <p class="text-gray-600 font-bold mb-6">Investasi awal untuk masa depan gemilang. Biaya pendaftaran
                    sangat terjangkau.</p>

                <div class="bg-green-100 border-4 border-black rounded-xl p-6 text-center mb-6">
                    <span class="block text-sm font-bold text-green-800 uppercase tracking-widest mb-1">Hanya</span>
                    <span class="block text-5xl font-black text-green-600"> Rp
                        {{ number_format($biayaPendaftaran, 0, ',', '.') }}</span>
                    <span class="block text-xs font-bold text-green-800 mt-2">*Sudah termasuk biaya ujian
                        seleksi</span>
                </div>

                <ul class="space-y-3 font-bold text-gray-700">
                    <li class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7">
                            </path>
                        </svg>
                        Formulir Digital
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7">
                            </path>
                        </svg>
                        Kartu Ujian Tulis & Wawancara
                    </li>
                </ul>
            </div>

            <!-- JADWAL GELOMBANG (DINAMIS DARI DB) -->
            <div class="lg:col-span-3">
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-[0.2em] text-unmaris-blue/70">
                            Jadwal PMB
                        </p>
                        <h2 class="text-2xl md:text-3xl font-black text-unmaris-blue tracking-tight uppercase">
                            Jadwal Gelombang
                        </h2>
                        <p class="mt-1 text-sm font-medium text-gray-500">
                            Pilih gelombang yang sedang dibuka untuk memulai pendaftaran.
                        </p>
                    </div>
                    @if ($tahunAkademikPublik ?? null)
                    <span
                        class="hidden sm:inline-flex shrink-0 items-center rounded-full border border-unmaris-blue/20 bg-white px-3 py-1.5 text-[11px] font-black uppercase tracking-wide text-unmaris-blue">
                        T.A. {{ $tahunAkademikPublik }}
                    </span>
                    @endif
                </div>

                @php
                $gelombangGroups = $gelombangs->groupBy(
                fn ($g) => $g->tahun_akademik ?: 'Tahun Akademik Belum Ditentukan'
                );
                @endphp

                <div class="space-y-5">
                    @forelse ($gelombangGroups as $tahun => $items)
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <span class="h-px flex-1 bg-gray-200"></span>
                            <span class="text-[11px] font-black uppercase tracking-[0.18em] text-gray-500">
                                {{ $tahun }}
                            </span>
                            <span class="h-px flex-1 bg-gray-200"></span>
                        </div>

                        <div class="space-y-3">
                            @foreach ($items as $g)
                            @php
                            $status = $g->status();
                            $isOpen = $status === \App\Models\Gelombang::STATUS_DIBUKA;
                            $isUpcoming = $status === \App\Models\Gelombang::STATUS_AKAN_DATANG;
                            @endphp

                            <article
                                class="relative overflow-hidden rounded-2xl border bg-white p-5 transition-shadow {{ $isOpen ? 'border-unmaris-blue shadow-[0_10px_30px_-16px_rgba(30,58,138,0.55)] ring-1 ring-unmaris-blue/15' : 'border-gray-200 hover:shadow-sm' }}">
                                @if ($isOpen)
                                <span class="absolute inset-y-0 left-0 w-1.5 bg-unmaris-yellow"></span>
                                @endif

                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="truncate text-lg font-black text-unmaris-blue">
                                                {{ $g->nama_gelombang }}
                                            </h4>
                                            <span
                                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wide {{ $g->statusBadgeClasses() }}">
                                                {{ $g->statusLabel() }}
                                            </span>
                                        </div>

                                        <p class="mt-2 flex items-center gap-2 text-sm font-semibold text-gray-600">
                                            <svg class="h-4 w-4 shrink-0 text-unmaris-blue/60" fill="none"
                                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>
                                                {{ \Carbon\Carbon::parse($g->tgl_mulai)->locale('id')->translatedFormat('d M Y') }}
                                                <span class="text-gray-400">&ndash;</span>
                                                {{ \Carbon\Carbon::parse($g->tgl_selesai)->locale('id')->translatedFormat('d M Y') }}
                                            </span>
                                        </p>

                                        @if (!$isOpen)
                                        <p class="mt-1 text-xs font-medium text-gray-400">
                                            {{ $isUpcoming ? 'Pendaftaran dibuka sesuai jadwal di atas.' : 'Pendaftaran untuk gelombang ini sudah tidak tersedia.' }}
                                        </p>
                                        @endif
                                    </div>

                                    @if ($isOpen)
                                    <a href="{{ route('register') }}" data-gelombang-cta="{{ $g->id }}"
                                        class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-unmaris-blue px-5 py-3 text-sm font-black uppercase tracking-wide text-white shadow-sm transition hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-unmaris-blue focus:ring-offset-2 sm:w-auto">
                                        Daftar Sekarang
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                    @endif
                                </div>
                            </article>
                            @endforeach
                        </div>
                    </div>
                    @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white/70 p-8 text-center">
                        <div
                            class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-unmaris-blue">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2zM9 15l6 0" />
                            </svg>
                        </div>
                        <h4 class="text-base font-black text-unmaris-blue">Belum ada jadwal gelombang</h4>
                        <p class="mx-auto mt-1 max-w-sm text-sm font-medium text-gray-500">
                            Jadwal PMB untuk periode ini belum dirilis. Silakan pantau halaman ini secara berkala.
                        </p>
                        @if (!empty($kontakPanitia) && !empty($kontakPanitia[0]['phone'] ?? null))
                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', $kontakPanitia[0]['phone']) }}"
                            target="_blank" rel="noopener"
                            class="mt-4 inline-flex items-center justify-center rounded-xl border border-unmaris-blue/20 bg-white px-4 py-2 text-xs font-black uppercase tracking-wide text-unmaris-blue transition hover:bg-blue-50">
                            Hubungi Panitia
                        </a>
                        @endif
                    </div>
                    @endforelse
                </div>

                @if ($gelombangGroups->isNotEmpty())
                <div class="mt-5 flex items-start gap-3 rounded-xl border border-unmaris-yellow/50 bg-unmaris-yellow/10 px-4 py-3">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-unmaris-blue" fill="none" stroke="currentColor"
                        stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v4m0 4h.01M10.29 3.86l-8.1 14.02A1.5 1.5 0 003.48 20h17.04a1.5 1.5 0 001.29-2.12l-8.1-14.02a1.5 1.5 0 00-2.58 0z" />
                    </svg>
                    <p class="text-xs font-semibold leading-relaxed text-unmaris-blue/80">
                        Tips: daftar pada gelombang awal untuk peluang diterima lebih besar. Pastikan data dan dokumen
                        sudah lengkap sebelum mendaftar.
                    </p>
                </div>
                @endif
            </div>

        </div>
    </section>


    <!-- PRODI LIST (UPDATED DATA) -->
    <section id="prodi" class="bg-black py-20 text-white border-y-4 border-unmaris-yellow">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-black text-unmaris-yellow mb-2 uppercase">Program Studi Unggulan
                </h2>
                <p class="font-bold text-gray-400">Pilih jurusan yang sesuai dengan minat dan bakatmu.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($prodis as $prodi)
                @php
                $meta = \App\Models\StudyProgram::metaFor($prodi->name);
                @endphp
                <div
                    class="bg-white text-black p-6 border-4 border-unmaris-blue shadow-[8px_8px_0px_0px_#FACC15] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[4px_4px_0px_0px_#FACC15] transition-all rounded-xl">
                    <div
                        class="text-4xl mb-4 {{ $meta['bg'] }} w-16 h-16 flex items-center justify-center rounded-full border-2 border-black">
                        {{ $meta['icon'] }}
                    </div>
                    <h3 class="font-black text-xl uppercase mb-2 text-unmaris-blue">{{ $prodi->name }}
                        ({{ $prodi->degree }})</h3>
                    <p class="text-sm font-bold text-gray-500">{{ $meta['desc'] }}</p>
                </div>
                @empty
                <div
                    class="col-span-full p-6 bg-white/10 border-2 border-white/30 rounded-xl text-center font-bold text-gray-300">
                    Data program studi belum tersedia. Silakan hubungi panitia PMB.
                </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- MAHASISWA LIFE (BEASISWA & EKSKUL) - BARU -->
    <section class="py-20 px-6 max-w-7xl mx-auto">
        <h2 class="text-3xl md:text-4xl font-black text-center text-unmaris-blue mb-16 uppercase">
            <span class="bg-unmaris-yellow px-2 border-2 border-black shadow-[4px_4px_0px_0px_#000]">Kehidupan</span>
            Kampus
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Beasiswa -->
            <div
                class="bg-blue-50 border-4 border-unmaris-blue rounded-xl p-8 shadow-neo hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition-all">
                <h3 class="text-2xl font-black text-unmaris-blue mb-4 flex items-center gap-3">
                    <span>🎓</span> Beasiswa Tersedia
                </h3>
                <ul class="space-y-4 font-bold text-gray-700">
                    <li class="flex items-start gap-3">
                        <div class="bg-blue-500 text-white rounded-full p-1 mt-1"><svg class="w-3 h-3" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                    d="M5 13l4 4L19 7"></path>
                            </svg></div>
                        <div>
                            <span class="block text-lg">KIP Kuliah</span>
                            <span class="text-sm font-medium text-gray-500">Bantuan biaya pendidikan dari
                                pemerintah.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <div class="bg-blue-500 text-white rounded-full p-1 mt-1"><svg class="w-3 h-3" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                    d="M5 13l4 4L19 7"></path>
                            </svg></div>
                        <div>
                            <span class="block text-lg">Beasiswa PEMDA</span>
                            <span class="text-sm font-medium text-gray-500">Khusus Sumba Tengah & Sumba Barat</span>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Ekskul -->
            <div
                class="bg-yellow-50 border-4 border-unmaris-yellow rounded-xl p-8 shadow-neo hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition-all">
                <h3 class="text-2xl font-black text-yellow-800 mb-4 flex items-center gap-3">
                    <span>🎸</span> Ekstrakurikuler
                </h3>
                <div class="flex flex-wrap gap-3">
                    <span class="bg-white border-2 border-black px-4 py-2 rounded-full font-bold shadow-sm">⚽
                        Futsal</span>

                    <span class="bg-white border-2 border-black px-4 py-2 rounded-full font-bold shadow-sm">🏐
                        Voli</span>
                    <span class="bg-white border-2 border-black px-4 py-2 rounded-full font-bold shadow-sm">🎤 Paduan
                        Suara</span>
                    <span class="bg-white border-2 border-black px-4 py-2 rounded-full font-bold shadow-sm">🎨
                        Kesenian</span>
                </div>
                <p class="mt-6 font-bold text-gray-600 text-sm">
                    Kembangkan bakat dan minatmu di luar akademik bersama teman-teman sehobi!
                </p>
            </div>
        </div>
    </section>

    <!-- SYARAT & BERKAS (UPDATED: DENGAN PENEGASAN FORMAT FILE DI TIAP KARTU) -->
    <section id="syarat" class="py-20 px-6 max-w-7xl mx-auto border-t-4 border-black bg-white">
        <div class="text-center mb-10">
            <h2 class="text-3xl md:text-4xl font-black text-unmaris-blue mb-4 uppercase">
                <span class="bg-unmaris-yellow px-2 border-2 border-black shadow-[4px_4px_0px_0px_#000]">Siapkan</span>
                Berkas Ini
            </h2>
            <p class="font-bold text-gray-500 max-w-2xl mx-auto">
                Sebelum mendaftar, pastikan kamu sudah memfoto/scan dokumen berikut di HP atau Laptopmu:
            </p>
        </div>

        <!-- INFO TEKNIS FILE (PENTING UNTUK ORANG AWAM) -->
        <div
            class="max-w-3xl mx-auto bg-blue-50 border-l-8 border-unmaris-blue p-4 mb-12 rounded-r-lg shadow-sm flex items-start gap-4">
            <div class="text-3xl">⚠️</div>
            <div>
                <h4 class="font-black text-unmaris-blue text-lg uppercase">Ketentuan File Upload</h4>
                <ul class="list-disc list-inside text-sm font-bold text-gray-700 mt-1 space-y-1">
                    <li>Ukuran file <strong>Maksimal 2MB</strong> per dokumen.</li>
                    <li>Format file bisa <strong>PDF</strong> (dokumen) atau <strong>JPG/PNG</strong> (foto/gambar).
                    </li>
                    <li>Pastikan tulisan & gambar terlihat <strong>JELAS</strong> (tidak buram/gelap).</li>
                </ul>
            </div>
        </div>

        <!-- GRID 5 KOLOM (AGAR JELAS SATU PER SATU) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">

            <!-- Card 1: Ijazah -->
            <div
                class="bg-white border-4 border-gray-200 rounded-xl p-6 text-center hover:border-unmaris-blue hover:-translate-y-2 transition-transform group">
                <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">📄</div>
                <h3 class="font-black text-lg text-gray-800 uppercase mb-2">1. Ijazah / SKL</h3>
                <p class="text-xs font-bold text-gray-500 leading-relaxed">
                    Foto/Scan Ijazah asli atau Surat Keterangan Lulus (SKL).
                    <br><span class="text-unmaris-blue bg-blue-100 px-1 rounded mt-1 inline-block">Format: PDF /
                        JPG</span>
                </p>
            </div>

            <!-- Card 2: Transkrip -->
            <div
                class="bg-white border-4 border-gray-200 rounded-xl p-6 text-center hover:border-unmaris-blue hover:-translate-y-2 transition-transform group">
                <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">📊</div>
                <h3 class="font-black text-lg text-gray-800 uppercase mb-2">2. Transkrip Nilai</h3>
                <p class="text-xs font-bold text-gray-500 leading-relaxed">
                    Foto/Scan Transkrip Nilai yang ada di belakang Ijazah.
                    <br><span class="text-unmaris-blue bg-blue-100 px-1 rounded mt-1 inline-block">Format: PDF /
                        JPG</span>
                </p>
            </div>

            <!-- Card 3: Identitas -->
            <div
                class="bg-white border-4 border-gray-200 rounded-xl p-6 text-center hover:border-unmaris-yellow hover:-translate-y-2 transition-transform group">
                <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">🪪</div>
                <h3 class="font-black text-lg text-gray-800 uppercase mb-2">3. KTP & KK</h3>
                <p class="text-xs font-bold text-gray-500 leading-relaxed">
                    Foto Kartu Keluarga & KTP (boleh juga Akta Lahir).
                    <br><span class="text-yellow-700 bg-yellow-100 px-1 rounded mt-1 inline-block">Format: JPG /
                        PDF</span>
                </p>
            </div>

            <!-- Card 4: Foto -->
            <div
                class="bg-white border-4 border-gray-200 rounded-xl p-6 text-center hover:border-red-500 hover:-translate-y-2 transition-transform group">
                <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">📸</div>
                <h3 class="font-black text-lg text-gray-800 uppercase mb-2">4. Pas Foto</h3>
                <p class="text-xs font-bold text-gray-500 leading-relaxed">
                    Foto diri resmi wajah jelas dengan <strong>LATAR BIRU</strong>.
                    <br><span class="text-red-700 bg-red-100 px-1 rounded mt-1 inline-block">Format: JPG / PNG</span>
                </p>
            </div>

            <!-- Card 5: Biaya -->
            <div
                class="bg-white border-4 border-gray-200 rounded-xl p-6 text-center hover:border-green-500 hover:-translate-y-2 transition-transform group">
                <div class="text-4xl mb-4 group-hover:scale-110 transition-transform">💸</div>
                <h3 class="font-black text-lg text-gray-800 uppercase mb-2">5. Biaya Daftar</h3>
                <p class="text-xs font-bold text-gray-500 leading-relaxed">
                    Siapkan bukti transfer / uang tunai <strong>Rp
                        {{ number_format($biayaPendaftaran, 0, ',', '.') }}</strong>.
                    <br><span class="text-green-700 bg-green-100 px-1 rounded mt-1 inline-block">Bukti Struk:
                        JPG</span>
                </p>
            </div>
        </div>
    </section>


    <!-- ALUR PENDAFTARAN -->
    <section id="alur" class="py-20 px-6 max-w-7xl mx-auto bg-gray-50 border-t-4 border-black">
        <h2 class="text-3xl md:text-4xl font-black text-center text-unmaris-blue mb-16 uppercase">
            <span class="bg-white px-2 border-2 border-black shadow-[4px_4px_0px_0px_#000]">Alur</span> Pendaftaran
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 gap-y-12">
            <!-- Step 1 -->
            <div
                class="bg-white p-6 border-4 border-black shadow-neo rounded-xl relative group hover:-translate-y-2 transition-transform">
                <div
                    class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-unmaris-blue text-white flex items-center justify-center font-black text-xl border-2 border-black rounded-full shadow-sm">
                    1</div>
                <h3 class="mt-6 text-xl font-black text-center mb-2 uppercase text-unmaris-blue">Buat Akun</h3>
                <p class="text-center text-sm font-bold text-gray-500">Klik "Daftar Sekarang", isi Nama, Email &
                    Password.</p>
            </div>
            <!-- Step 2 -->
            <div
                class="bg-white p-6 border-4 border-black shadow-neo rounded-xl relative group hover:-translate-y-2 transition-transform">
                <div
                    class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-unmaris-yellow text-black flex items-center justify-center font-black text-xl border-2 border-black rounded-full shadow-sm">
                    2</div>
                <h3 class="mt-6 text-xl font-black text-center mb-2 uppercase text-unmaris-blue">Isi Formulir</h3>
                <p class="text-center text-sm font-bold text-gray-500">Isi biodata & upload berkas.</p>
            </div>
            <!-- Step 3 -->
            <div
                class="bg-white p-6 border-4 border-black shadow-neo rounded-xl relative group hover:-translate-y-2 transition-transform">
                <div
                    class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-green-500 text-white flex items-center justify-center font-black text-xl border-2 border-black rounded-full shadow-sm">
                    3</div>
                <h3 class="mt-6 text-xl font-black text-center mb-2 uppercase text-unmaris-blue">Pembayaran</h3>
                <p class="text-center text-sm font-bold text-gray-500">Transfer biaya & tunggu verifikasi.</p>
            </div>
            <!-- Step 4 -->
            <div
                class="bg-white p-6 border-4 border-black shadow-neo rounded-xl relative group hover:-translate-y-2 transition-transform">
                <div
                    class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-red-500 text-white flex items-center justify-center font-black text-xl border-2 border-black rounded-full shadow-sm">
                    4</div>
                <h3 class="mt-6 text-xl font-black text-center mb-2 uppercase text-unmaris-blue">Seleksi</h3>
                <p class="text-center text-sm font-bold text-gray-500">Ikuti ujian & cek kelulusan.</p>
            </div>
        </div>
    </section>

    <!-- FAQ & FOOTER (SAMA SEPERTI SEBELUMNYA) -->
    <section class="py-20 px-6 max-w-4xl mx-auto">
        <h2 class="text-3xl md:text-4xl font-black text-center text-unmaris-blue mb-12 uppercase">
            🤔 Pertanyaan Umum (FAQ)
        </h2>
        <div class="space-y-4">
            <div x-data="{ open: false }" class="bg-white border-4 border-black rounded-xl overflow-hidden shadow-neo">
                <button @click="open = !open"
                    class="w-full text-left p-4 font-black text-lg text-unmaris-blue flex justify-between items-center hover:bg-yellow-50">
                    <span>Apakah bisa mendaftar tanpa Ijazah (Pakai SKL)?</span>
                    <span x-show="!open">➕</span><span x-show="open">➖</span>
                </button>
                <div x-show="open" class="p-4 border-t-2 border-black bg-gray-50 font-medium text-gray-700">
                    Bisa! Gunakan Surat Keterangan Lulus (SKL) sementara dari sekolah.
                </div>
            </div>
            <div x-data="{ open: false }" class="bg-white border-4 border-black rounded-xl overflow-hidden shadow-neo">
                <button @click="open = !open"
                    class="w-full text-left p-4 font-black text-lg text-unmaris-blue flex justify-between items-center hover:bg-yellow-50">
                    <span>Bagaimana cara pembayaran?</span>
                    <span x-show="!open">➕</span><span x-show="open">➖</span>
                </button>
                <div x-show="open" class="p-4 border-t-2 border-black bg-gray-50 font-medium text-gray-700">
                    Transfer ke Rekening BNI/BRI Yayasan, atau bayar tunai di Bagian Keuangan Kampus.
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-white border-t-4 border-black py-10 px-6 pb-24 md:pb-10">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-6">

            <!-- Identitas Kampus -->
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}"
                    onerror="this.src='https://ui-avatars.com/api/?name=UN&background=1e3a8a&color=facc15'"
                    class="h-12 w-12 border-2 border-black rounded-full bg-white">
                <div>
                    <h4 class="font-black text-unmaris-blue uppercase text-lg">
                        {{ $settings->nama_kampus ?? 'Universitas Stella Maris Sumba' }}
                    </h4>
                    <p class="text-xs font-bold text-gray-500">
                        {{ $settings->alamat_kampus ?? 'Jl. Karya Kasih No. 5, Tambolaka - Kab. Sumba Barat Daya.' }}
                    </p>
                </div>
            </div>

            <!-- SOCIAL MEDIA ICONS (BARU) -->
            <div class="flex gap-4">
                <!-- Facebook -->
                <a href="#"
                    class="w-10 h-10 bg-[#1877F2] text-white rounded-full flex items-center justify-center border-2 border-black hover:-translate-y-1 transition-transform shadow-sm"
                    title="Facebook">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path
                            d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                    </svg>
                </a>

                <!-- Instagram -->
                <a href="#"
                    class="w-10 h-10 bg-gradient-to-tr from-yellow-400 via-red-500 to-purple-500 text-white rounded-full flex items-center justify-center border-2 border-black hover:-translate-y-1 transition-transform shadow-sm"
                    title="Instagram">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path
                            d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.069-4.85.069-3.204 0-3.584-.012-4.849-.069-3.225-.149-4.771-1.664-4.919-4.919-.058-1.265-.069-1.644-.069-4.849 0-3.204.012-3.584.069-4.849.149-3.226 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                    </svg>
                </a>

                <!-- YouTube -->
                <a href="#"
                    class="w-10 h-10 bg-[#FF0000] text-white rounded-full flex items-center justify-center border-2 border-black hover:-translate-y-1 transition-transform shadow-sm"
                    title="YouTube">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path
                            d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                    </svg>
                </a>

                <!-- TikTok -->
                <a href="#"
                    class="w-10 h-10 bg-black text-white rounded-full flex items-center justify-center border-2 border-gray-600 hover:-translate-y-1 transition-transform shadow-sm"
                    title="TikTok">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path
                            d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93v6.16c0 2.52-1.12 4.88-2.91 6.37-1.48 1.25-3.4 2.01-5.39 2.14-2.7.2-5.34-1.32-6.27-3.81-.38-1.01-.44-2.11-.2-3.18.23-1.07.72-2.08 1.46-2.91 1.74-1.9 4.66-2.23 6.81-.83.24.16.46.35.66.54v-4.4c-1.66-.4-3.42-.3-5.02.33-1.66.65-3.04 1.9-3.94 3.46-.88 1.54-1.19 3.39-.74 5.12.45 1.72 1.56 3.24 3.04 4.19 1.66 1.07 3.73 1.34 5.66.79 1.84-.53 3.39-1.83 4.19-3.55.8-1.72.82-3.76.06-5.54-.42-1.01-1.14-1.89-2.02-2.56-.57-.43-1.21-.77-1.89-1.01V.02z" />
                    </svg>
                </a>
            </div>

            <div class="text-sm font-bold text-gray-500 text-center md:text-right">
                &copy; {{ date('Y') }} PMB UNMARIS. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- MOBILE STICKY BOTTOM -->
    <div
        class="fixed bottom-0 left-0 w-full bg-white border-t-4 border-black p-4 md:hidden z-40 flex justify-between items-center shadow-[0px_-4px_10px_rgba(0,0,0,0.1)]">
        <div class="text-xs font-bold text-gray-500">
            {{ $isRegistrationOpen ? 'Pendaftaran Dibuka!' : 'Pendaftaran Belum Dibuka' }}
        </div>
        @if ($isRegistrationOpen)
        <a href="{{ route('register') }}"
            class="bg-unmaris-yellow text-unmaris-blue font-black py-2 px-6 rounded-lg border-2 border-black shadow-neo-sm hover:shadow-none transition-all uppercase text-sm">
            🔥 Daftar
        </a>
        @else
        <button disabled
            class="bg-gray-300 text-gray-500 font-black py-2 px-6 rounded-lg border-2 border-gray-500 uppercase text-sm cursor-not-allowed">
            ⏳ Tutup
        </button>
        @endif
    </div>

    <!-- FLOATING CS WIDGET (DYNAMIC DARI DATABASE) -->
    <div x-data="{ open: false }" class="fixed bottom-24 md:bottom-6 right-6 z-50 flex flex-col items-end gap-2">

        <!-- MENU LIST KONTAK -->
        <div x-show="open" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            class="bg-white border-4 border-black shadow-neo-lg rounded-xl p-4 mb-2 min-w-[250px]"
            style="display: none;">

            <h5 class="font-black text-unmaris-blue uppercase text-sm mb-3 border-b-2 border-black pb-2">
                Butuh Bantuan? Chat Kami:
            </h5>

            <div class="space-y-2">
                @if (!empty($kontakPanitia))
                @foreach ($kontakPanitia as $contact)
                <a href="https://wa.me/{{ $contact['phone'] ?? '' }}?text=Halo%20{{ urlencode($contact['name'] ?? 'Panitia PMB') }},%20saya%20mau%20tanya%20info%20PMB%20Unmaris"
                    target="_blank"
                    class="flex items-center gap-3 hover:bg-yellow-50 p-2 rounded border-2 border-transparent hover:border-black transition-all group">

                    <!-- Icon WA -->
                    <div class="bg-green-500 text-white p-1 rounded-full border-2 border-black shrink-0">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z" />
                        </svg>
                    </div>

                    <!-- Nama & Info -->
                    <div>
                        <div class="font-bold text-sm leading-tight text-unmaris-blue">
                            {{ $contact['name'] ?? 'Panitia PMB' }}
                        </div>
                        <div class="text-xs text-gray-500 font-bold">Panitia PMB</div>
                    </div>
                </a>
                @endforeach
                @else
                <!-- Fallback Jika Data Kosong -->
                <div class="text-center text-xs font-bold text-gray-500 py-2">
                    Belum ada kontak tersedia.
                </div>
                @endif
            </div>
        </div>

        <!-- TOMBOL UTAMA (TRIGGER) -->
        <button @click="open = !open"
            class="bg-green-500 text-white p-4 rounded-full border-4 border-black shadow-neo-lg hover:scale-110 transition-transform flex items-center justify-center group relative">

            <!-- Notifikasi Merah (Hiasan) -->
            <span class="absolute -top-1 -right-1 flex h-4 w-4">
                <span
                    class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-4 w-4 bg-red-500 border-2 border-black"></span>
            </span>

            <!-- Icon Silang (Saat Open) -->
            <svg x-show="open" class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                style="display: none;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12">
                </path>
            </svg>

            <!-- Icon Chat (Saat Close) -->
            <svg x-show="!open" class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                    d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z">
                </path>
            </svg>

            <span class="ml-2 font-black hidden group-hover:block transition-all"
                x-text="open ? 'Tutup' : 'Chat Panitia'"></span>
        </button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>

</html>