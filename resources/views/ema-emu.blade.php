<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>EMA & EMU - Asisten AI {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Animasi kedip mata natural */
        @keyframes blink {
            0%, 92%, 100% { transform: scaleY(1); }
            96% { transform: scaleY(0.08); }
        }
        .eye-blink {
            transform-origin: center;
            animation: blink 4.2s infinite;
        }
        /* Animasi mulut saat berbicara */
        @keyframes talkMouth {
            0%, 100% { height: 14px; border-radius: 999px; }
            50% { height: 42px; border-radius: 20px 20px 40px 40px; }
        }
        .mouth-talking {
            animation: talkMouth 0.22s infinite ease-in-out;
        }
        /* Animasi gelombang saat mendengarkan */
        @keyframes pulseRing {
            0% { transform: scale(0.95); opacity: 0.7; }
            100% { transform: scale(1.25); opacity: 0; }
        }
        .listening-ring {
            animation: pulseRing 1.4s infinite ease-out;
        }
    </style>
</head>
<body id="bodyBg" class="bg-slate-950 text-white min-h-screen flex flex-col justify-between overflow-hidden select-none transition-colors duration-500">

    <!-- Top Bar -->
    <header class="px-5 py-4 flex items-center justify-between border-b border-white/10 bg-black/20 backdrop-blur">
        <div class="flex items-center gap-3">
            <span id="statusDot" class="w-3 h-3 rounded-full bg-emerald-400 shadow-[0_0_12px_#34d399]"></span>
            <div>
                <h1 class="font-bold text-sm md:text-base leading-tight">
                    <span id="headerBotName" class="text-emerald-400">EMA</span> · Maskot AI Madrasah
                </h1>
                <p id="statusText" class="text-[11px] text-slate-400">Siap mendengarkan...</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <!-- Switch EMA / EMU -->
            <div class="bg-white/10 p-1 rounded-xl flex text-xs font-bold">
                <button onclick="setPersona('ema')" id="btnEma" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 transition">
                    <i class="fa-solid fa-venus mr-1"></i> EMA
                </button>
                <button onclick="setPersona('emu')" id="btnEmu" class="px-3 py-1.5 rounded-lg text-slate-300 hover:text-white transition">
                    <i class="fa-solid fa-mars mr-1"></i> EMU
                </button>
            </div>

            <!-- Tombol Fullscreen (buat Monitor Kiosk) -->
            <button onclick="toggleFullscreen()" title="Layar Penuh (Monitor Kiosk)" class="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs transition">
                <i class="fa-solid fa-expand"></i>
            </button>

            <a href="{{ route('home') }}" title="Kembali ke Beranda" class="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs transition">
                <i class="fa-solid fa-house"></i>
            </a>
        </div>
    </header>

    <!-- Area Wajah Robot (Monitor Utama) -->
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-6 relative">

        <!-- Bingkai Wajah -->
        <div class="relative flex flex-col items-center justify-center">
            <!-- Efek cincin saat mendengarkan -->
            <div id="listenRing" class="hidden absolute inset-0 -m-6 rounded-[3.5rem] border-4 border-emerald-400 listening-ring pointer-events-none"></div>

            <div id="faceBox" class="w-72 h-56 sm:w-96 sm:h-72 bg-slate-900 rounded-[3rem] border-4 border-emerald-400/50 shadow-[0_0_60px_rgba(16,185,129,0.25)] flex flex-col items-center justify-center gap-8 relative transition-all duration-300">

                <!-- Mata Kiri & Kanan -->
                <div class="flex items-center justify-center gap-12 sm:gap-16">
                    <!-- Mata Kiri -->
                    <div id="eyeLeft" class="eye-blink w-14 h-16 sm:w-16 sm:h-20 bg-emerald-400 rounded-full shadow-[0_0_25px_#34d399] transition-all duration-300 relative">
                        <div class="w-4 h-4 bg-white/80 rounded-full absolute top-3 right-3"></div>
                    </div>
                    <!-- Mata Kanan -->
                    <div id="eyeRight" class="eye-blink w-14 h-16 sm:w-16 sm:h-20 bg-emerald-400 rounded-full shadow-[0_0_25px_#34d399] transition-all duration-300 relative">
                        <div class="w-4 h-4 bg-white/80 rounded-full absolute top-3 right-3"></div>
                    </div>
                </div>

                <!-- Mulut -->
                <div class="h-12 flex items-center justify-center">
                    <div id="mouth" class="w-20 h-3 bg-emerald-400 rounded-full shadow-[0_0_15px_#34d399] transition-all duration-300"></div>
                </div>
            </div>
        </div>

        <!-- Balon Teks / Subtitle Jawaban -->
        <div class="mt-8 max-w-2xl w-full text-center px-4 min-h-[88px] flex flex-col items-center justify-center">
            <p id="userHeard" class="text-xs text-slate-400 italic mb-1 h-4"></p>
            <p id="botReply" class="text-base sm:text-xl font-semibold text-slate-100 leading-relaxed">
                Halo! Ucapkan <span class="text-emerald-400 font-bold">"Hai Ema"</span> atau <span class="text-cyan-400 font-bold">"Hai Emu"</span> untuk mulai bertanya.
            </p>
        </div>
    </main>

    <!-- Kontrol Bawah (Mic & Ketik Manual) -->
    <footer class="px-4 py-4 border-t border-white/10 bg-black/30 backdrop-blur">
        <div class="max-w-2xl mx-auto flex flex-col sm:flex-row items-center gap-3">
            <!-- Tombol Standby Wake Word -->
            <button id="btnStandby" onclick="toggleStandby()" class="w-full sm:w-auto px-4 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition shrink-0">
                <i class="fa-solid fa-microphone"></i>
                <span id="standbyLabel">Aktifkan Suara ("Hai Ema/Emu")</span>
            </button>

            <!-- Input Teks (Alternatif kalau gak pakai Mic) -->
            <form onsubmit="submitText(event)" class="flex-1 w-full flex gap-2">
                <input id="textInput" type="text" placeholder="Atau ketik pertanyaan di sini (cth: ada berapa siswa?)..." class="flex-1 bg-white/10 border border-white/15 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:border-emerald-400">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-sm font-bold transition">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </footer>

    <script>
        let currentPersona = 'ema'; // 'ema' (cewek) atau 'emu' (cowok)
        let isStandby = false;
        let recognition = null;
        let isSpeaking = false;

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const askUrl = "{{ route('ema-emu.ask') }}";

        // 1. Ganti Persona EMA (Emerald/Pink) <-> EMU (Cyan/Blue)
        function setPersona(p) {
            currentPersona = p;
            const isEma = (p === 'ema');
            const colorClass = isEma ? 'bg-emerald-400' : 'bg-cyan-400';
            const shadowStyle = isEma ? '0 0 25px #34d399' : '0 0 25px #22d3ee';
            const borderClass = isEma ? 'border-emerald-400/50' : 'border-cyan-400/50';

            document.getElementById('headerBotName').textContent = isEma ? 'EMA' : 'EMU';
            document.getElementById('headerBotName').className = isEma ? 'text-emerald-400' : 'text-cyan-400';

            document.getElementById('btnEma').className = isEma
                ? 'px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 transition'
                : 'px-3 py-1.5 rounded-lg text-slate-300 hover:text-white transition';
            document.getElementById('btnEmu').className = !isEma
                ? 'px-3 py-1.5 rounded-lg bg-cyan-400 text-slate-950 transition'
                : 'px-3 py-1.5 rounded-lg text-slate-300 hover:text-white transition';

            ['eyeLeft', 'eyeRight', 'mouth'].forEach(id => {
                const el = document.getElementById(id);
                el.classList.remove('bg-emerald-400', 'bg-cyan-400');
                el.classList.add(colorClass);
                el.style.boxShadow = shadowStyle;
            });

            const faceBox = document.getElementById('faceBox');
            faceBox.classList.remove('border-emerald-400/50', 'border-cyan-400/50');
            faceBox.classList.add(borderClass);
        }

        // 2. Kontrol Ekspresi Wajah
        function setExpression(state) {
            const eyeL = document.getElementById('eyeLeft');
            const eyeR = document.getElementById('eyeRight');
            const mouth = document.getElementById('mouth');
            const ring = document.getElementById('listenRing');

            // Reset
            eyeL.style.transform = '';
            eyeR.style.transform = '';
            eyeL.style.borderRadius = '9999px';
            eyeR.style.borderRadius = '9999px';
            mouth.classList.remove('mouth-talking');
            mouth.style.height = '12px';
            mouth.style.width = '80px';
            mouth.style.borderRadius = '9999px';
            ring.classList.add('hidden');

            if (state === 'listening') {
                ring.classList.remove('hidden');
                eyeL.style.transform = 'scale(1.12)';
                eyeR.style.transform = 'scale(1.12)';
                mouth.style.width = '36px';
                mouth.style.height = '18px';
            } else if (state === 'thinking') {
                eyeL.style.transform = 'translateY(-6px) scaleY(0.7)';
                eyeR.style.transform = 'translateY(-6px) scaleY(0.7)';
                mouth.style.width = '40px';
            } else if (state === 'happy') {
                eyeL.style.borderRadius = '9999px 9999px 20px 20px';
                eyeR.style.borderRadius = '9999px 9999px 20px 20px';
                mouth.style.width = '90px';
                mouth.style.height = '28px';
                mouth.style.borderRadius = '10px 10px 60px 60px';
            } else if (state === 'sad') {
                eyeL.style.transform = 'rotate(-12deg) scaleY(0.75)';
                eyeR.style.transform = 'rotate(12deg) scaleY(0.75)';
                mouth.style.width = '64px';
                mouth.style.height = '16px';
                mouth.style.borderRadius = '60px 60px 10px 10px';
            } else if (state === 'talking') {
                mouth.classList.add('mouth-talking');
            }
        }

        // 3. Kirim Pertanyaan ke Backend Laravel
        async function askBot(question) {
            if (!question.trim()) return;
            document.getElementById('userHeard').textContent = 'Kamu: "' + question + '"';
            document.getElementById('statusText').textContent = 'Sedang berpikir...';
            setExpression('thinking');

            try {
                const res = await fetch(askUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ question, persona: currentPersona }),
                });

                const data = await res.json();
                const reply = data.reply || 'Maaf, aku belum bisa menjawab itu.';
                const emotion = data.emotion || 'happy';

                document.getElementById('botReply').textContent = reply;
                speak(reply, emotion);
            } catch (err) {
                document.getElementById('botReply').textContent = 'Koneksi terganggu, coba ulangi lagi ya.';
                setExpression('sad');
            }
        }

        // 4. Text-to-Speech (Suara EMA & EMU)
        function speak(text, endEmotion = 'happy') {
            if (!('speechSynthesis' in window)) {
                setExpression(endEmotion);
                return;
            }
            window.speechSynthesis.cancel();
            const utter = new SpeechSynthesisUtterance(text);
            utter.lang = 'id-ID';
            utter.rate = 1.0;
            utter.pitch = currentPersona === 'ema' ? 1.25 : 0.82; // EMA lebih tinggi, EMU lebih berat

            utter.onstart = () => {
                isSpeaking = true;
                document.getElementById('statusText').textContent = 'Sedang berbicara...';
                setExpression('talking');
            };
            utter.onend = () => {
                isSpeaking = false;
                document.getElementById('statusText').textContent = isStandby ? 'Standby: Ucapkan "Hai Ema" atau "Hai Emu"' : 'Siap mendengarkan...';
                setExpression(endEmotion);
            };
            window.speechSynthesis.speak(utter);
        }

        // 5. Speech Recognition (Trigger Suara "Hai Ema" / "Hai Emu")
        function toggleStandby() {
            const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRec) {
                alert('Browser ini belum mendukung pengenalan suara. Gunakan Google Chrome atau Edge.');
                return;
            }

            if (isStandby) {
                isStandby = false;
                if (recognition) recognition.stop();
                document.getElementById('standbyLabel').textContent = 'Aktifkan Suara ("Hai Ema/Emu")';
                document.getElementById('btnStandby').classList.replace('bg-rose-500', 'bg-emerald-500');
                document.getElementById('statusText').textContent = 'Mikrofon dimatikan.';
                setExpression('neutral');
                return;
            }

            isStandby = true;
            document.getElementById('standbyLabel').textContent = 'Matikan Mikrofon (Aktif)';
            document.getElementById('btnStandby').classList.replace('bg-emerald-500', 'bg-rose-500');
            document.getElementById('statusText').textContent = 'Standby: Ucapkan "Hai Ema" atau "Hai Emu"...';

            recognition = new SpeechRec();
            recognition.lang = 'id-ID';
            recognition.continuous = true;
            recognition.interimResults = false;

            recognition.onresult = (event) => {
                if (isSpeaking) return;
                const transcript = event.results[event.results.length - 1][0].transcript.trim();
                const lower = transcript.toLowerCase();

                // Deteksi kata pemicu (Wake Word)
                const triggerMatch = lower.match(/(hai|halo|hey|hei)\s+(ema|emma|emu)/i);
                if (triggerMatch) {
                    const calledName = triggerMatch[2].toLowerCase();
                    if (calledName === 'emu') setPersona('emu');
                    else setPersona('ema');

                    // Ambil pertanyaan setelah kata pemicu
                    const cleanQ = transcript.replace(/(hai|halo|hey|hei)\s+(ema|emma|emu)[,\s]*/i, '').trim();
                    setExpression('listening');

                    if (cleanQ.length > 2) {
                        askBot(cleanQ);
                    } else {
                        const greet = currentPersona === 'emu'
                            ? 'Halo! Aku EMU, ada yang bisa aku bantu?'
                            : 'Hai! Aku EMA, mau tanya apa tentang madrasah?';
                        document.getElementById('botReply').textContent = greet;
                        speak(greet, 'happy');
                    }
                }
            };

            recognition.onend = () => {
                if (isStandby) {
                    try { recognition.start(); } catch (e) {}
                }
            };

            recognition.start();
        }

        function submitText(e) {
            e.preventDefault();
            const input = document.getElementById('textInput');
            if (!input.value.trim()) return;
            askBot(input.value);
            input.value = '';
        }

        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        }
    </script>
</body>
</html>
