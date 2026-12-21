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
        @keyframes blink {
            0%, 92%, 100% { transform: scaleY(1); }
            96% { transform: scaleY(0.08); }
        }
        .eye-blink {
            transform-origin: center;
            animation: blink 4.2s infinite;
        }
        @keyframes talkMouth {
            0%, 100% { height: 14px; border-radius: 999px; }
            50% { height: 42px; border-radius: 20px 20px 40px 40px; }
        }
        .mouth-talking {
            animation: talkMouth 0.22s infinite ease-in-out;
        }
        @keyframes pulseRing {
            0% { transform: scale(0.95); opacity: 0.7; }
            100% { transform: scale(1.25); opacity: 0; }
        }
        .listening-ring {
            animation: pulseRing 1.4s infinite ease-out;
        }
    </style>
</head>
<body id="bodyBg" class="bg-slate-950 text-white min-h-screen flex flex-col justify-between overflow-x-hidden select-none transition-colors duration-500">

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

            <!-- Fullscreen Kiosk -->
            <button onclick="toggleFullscreen()" title="Layar Penuh (Monitor Kiosk)" class="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs transition">
                <i class="fa-solid fa-expand"></i>
            </button>

            <a href="{{ route('home') }}" title="Kembali ke Beranda" class="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs transition">
                <i class="fa-solid fa-house"></i>
            </a>
        </div>
    </header>

    <!-- Area Wajah Robot -->
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-5 relative">

        <div class="relative flex flex-col items-center justify-center">
            <div id="listenRing" class="hidden absolute inset-0 -m-6 rounded-[3.5rem] border-4 border-emerald-400 listening-ring pointer-events-none"></div>

            <div id="faceBox" class="w-64 h-52 sm:w-96 sm:h-72 bg-slate-900 rounded-[3rem] border-4 border-emerald-400/50 shadow-[0_0_60px_rgba(16,185,129,0.25)] flex flex-col items-center justify-center gap-8 relative transition-all duration-300">
                <!-- Mata Kiri & Kanan -->
                <div class="flex items-center justify-center gap-12 sm:gap-16">
                    <div id="eyeLeft" class="eye-blink w-12 h-14 sm:w-16 sm:h-20 bg-emerald-400 rounded-full shadow-[0_0_25px_#34d399] transition-all duration-300 relative">
                        <div class="w-3.5 h-3.5 sm:w-4 sm:h-4 bg-white/80 rounded-full absolute top-3 right-3"></div>
                    </div>
                    <div id="eyeRight" class="eye-blink w-12 h-14 sm:w-16 sm:h-20 bg-emerald-400 rounded-full shadow-[0_0_25px_#34d399] transition-all duration-300 relative">
                        <div class="w-3.5 h-3.5 sm:w-4 sm:h-4 bg-white/80 rounded-full absolute top-3 right-3"></div>
                    </div>
                </div>

                <!-- Mulut -->
                <div class="h-12 flex items-center justify-center">
                    <div id="mouth" class="w-20 h-3 bg-emerald-400 rounded-full shadow-[0_0_15px_#34d399] transition-all duration-300"></div>
                </div>
            </div>
        </div>

        <!-- Balon Teks / Subtitle -->
        <div class="mt-7 max-w-2xl w-full text-center px-4 min-h-[96px] flex flex-col items-center justify-center">
            <p id="userHeard" class="text-xs text-slate-400 italic mb-1 min-h-[16px]"></p>
            <p id="botReply" class="text-base sm:text-xl font-semibold text-slate-100 leading-relaxed">
                Halo! Ucapkan <span class="text-emerald-400 font-bold">"Hai Ema"</span> / <span class="text-cyan-400 font-bold">"Hai Emu"</span> sekali lalu lanjut ngobrol — atau nyalakan <span class="text-amber-400 font-bold">Mode Bebas</span> biar langsung dijawab tanpa panggil nama!
            </p>
        </div>

        <!-- Strip Agenda Hari Ini / Besok / Terdekat -->
        @if(!empty($kioskAgendas))
            <div class="mt-6 max-w-3xl w-full px-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($kioskAgendas as $ag)
                        <div class="bg-white/5 border border-white/10 rounded-xl px-3.5 py-2.5 flex items-start gap-3">
                            <span class="shrink-0 text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full {{ $ag['badge'] === 'Hari Ini' ? 'bg-amber-400/20 text-amber-300 border border-amber-400/30' : ($ag['badge'] === 'Besok' ? 'bg-cyan-400/20 text-cyan-300 border border-cyan-400/30' : 'bg-emerald-400/20 text-emerald-300 border border-emerald-400/30') }}">
                                {{ $ag['badge'] }}
                            </span>
                            <div class="text-left min-w-0">
                                <p class="text-xs font-bold text-white truncate">{{ $ag['title'] }}
                                    @if($ag['target'] !== 'Semua')
                                        <span class="text-slate-400 font-normal">({{ $ag['target'] }})</span>
                                    @endif
                                </p>
                                <p class="text-[11px] text-slate-300 truncate">
                                    {{ $ag['date_label'] }}{{ $ag['time'] !== '' ? ' · ' . $ag['time'] : '' }}{{ $ag['uniform'] !== '' ? ' · Seragam: ' . $ag['uniform'] : '' }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </main>

    <!-- Kontrol Bawah -->
    <footer class="px-4 py-4 border-t border-white/10 bg-black/30 backdrop-blur">
        <div class="max-w-3xl mx-auto flex flex-col sm:flex-row items-center gap-2.5">
            <!-- Tombol Mic -->
            <button id="btnStandby" onclick="toggleStandby()" class="w-full sm:w-auto px-4 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition shrink-0">
                <i class="fa-solid fa-microphone"></i>
                <span id="standbyLabel">Aktifkan Mic</span>
            </button>

            <!-- Toggle Mode Bebas -->
            <button id="btnDirect" onclick="toggleDirectMode()" title="Kalau aktif, semua ucapan langsung dijawab tanpa panggil nama" class="w-full sm:w-auto px-3.5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 font-semibold text-xs flex items-center justify-center gap-1.5 transition shrink-0">
                <i class="fa-solid fa-comments"></i>
                <span id="directLabel">Mode Bebas: OFF</span>
            </button>

            <!-- Input Teks -->
            <form onsubmit="submitText(event)" class="flex-1 w-full flex gap-2">
                <input id="textInput" type="text" placeholder="Atau ketik pesan / pertanyaan di sini..." class="flex-1 bg-white/10 border border-white/15 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:border-emerald-400">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-sm font-bold transition">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </footer>

    <script>
        let currentPersona = 'ema';
        let isStandby = false;
        let directMode = false;
        let recognition = null;
        let isSpeaking = false;
        let isRequestInFlight = false;
        let isMicPaused = false;
        let activeUntil = 0;
        let ignoreMicUntil = 0;
        let lastBotReply = '';
        let lastSpeakEndAt = 0;
        let endChatAfterSpeak = false;
        let restartTimer = null;
        let startGuardTimer = null;
        let speakSafetyTimer = null;
        let availableVoices = [];
        let chatHistory = [];
        let entityContext = null;

        const FOLLOW_UP_MS = 30000;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const askUrl = "{{ route('ema-emu.ask') }}";

        const GREET_PART = '(?:hai|hay|hey|hei|hi|halo|hallo|helo|eh|oi|oy|woy|ayo|ay|ah|hayo)';
        const EMU_PART   = '(?:emu|emo|emuh|emoo|emuu|imu|imuh|e\\s*mu|e\\s*mo|m\\s*u|amu|em\\s*u|em\\s*o|ey\\s*mu|ay\\s*mu|ilmu|emoe|mu)';
        const EMA_PART   = '(?:ema|emma|emah|emaa|ima|imah|e\\s*ma|m\\s*a|em\\s*a|a\\s*ma|hema)';

        const wakeRegex     = new RegExp('(?:^|\\s)' + GREET_PART + '\\s+(' + EMU_PART + '|' + EMA_PART + ')\\b[\\s,]*(.*)$', 'i');
        const startEmuRegex = new RegExp('^(?:emu|emo|emuh|imu|e\\s*mu|e\\s*mo)\\b[\\s,]*(.*)$', 'i');
        const startEmaRegex = new RegExp('^(?:ema|emma|emah|e\\s*ma)\\b[\\s,]*(.*)$', 'i');
        const endNameRegex  = new RegExp('^(.+?)\\s+(' + EMU_PART + '|' + EMA_PART + ')$', 'i');
        const isEmuWord     = new RegExp('^' + EMU_PART + '$', 'i');

        function loadVoices() {
            if ('speechSynthesis' in window) {
                availableVoices = window.speechSynthesis.getVoices() || [];
            }
        }
        loadVoices();
        if ('speechSynthesis' in window && 'onvoiceschanged' in window.speechSynthesis) {
            window.speechSynthesis.onvoiceschanged = loadVoices;
        }

        function setStatus(text) {
            document.getElementById('statusText').textContent = text;
        }

        // Format teks khusus untuk dibacakan speaker (layar tetap tampil apa adanya, misal "10-1")
        function formatTextForSpeech(text) {
            const gradeMap = {
                '10': 'sepuluh',
                '11': 'sebelas',
                '12': 'dua belas',
                'x': 'sepuluh',
                'xi': 'sebelas',
                'xii': 'dua belas',
            };

            return String(text || '')
                // "kelas 10-1" / "kelas XII-2" / "kelas 10-A" -> "kelas sepuluh 1" (dibaca: kelas sepuluh satu)
                .replace(/\b(kelas|rombel)\s+(10|11|12|xii|xi|x)\s*[-–\/]\s*([a-z0-9]+)\b/gi, (_, prefix, grade, sub) => {
                    const spokenGrade = gradeMap[grade.toLowerCase()] || grade;
                    return `${prefix} ${spokenGrade} ${sub}`;
                })
                // "10-1", "11-2", "12-3" berdiri sendiri (1 digit/huruf saja biar tidak ganggu rentang tanggal)
                .replace(/(^|[^\d-])(10|11|12)\s*[-–]\s*([1-9]|[a-z])\b(?![\d-])/gi, (_, lead, grade, sub) => {
                    const spokenGrade = gradeMap[grade.toLowerCase()] || grade;
                    return `${lead}${spokenGrade} ${sub}`;
                })
                // "Kelas XII" / "Kelas XI" / "Kelas X" -> "Kelas dua belas" dst (hindari dibaca "eks")
                .replace(/\b(kelas|rombel)\s+(xii|xi|x)\b/gi, (_, prefix, grade) => {
                    return `${prefix} ${gradeMap[grade.toLowerCase()] || grade}`;
                })
                // Singkatan "s/d" -> "sampai dengan"
                .replace(/\bs\/d\b/gi, 'sampai dengan');
        }

        // Pengaman anti-gema (hanya memblokir pantulan kalimat panjang milik bot tepat setelah bicara)
        function isLikelyEcho(transcript) {
            if (!lastBotReply || (Date.now() - lastSpeakEndAt) > 2600) return false;
            const norm = (s) => s.toLowerCase().replace(/[^a-z0-9\s]+/g, ' ').replace(/\s+/g, ' ').trim();
            const tWords = norm(transcript).split(' ').filter(Boolean);
            if (tWords.length < 5) return false;

            const bSet = new Set(norm(lastBotReply).split(' ').filter(Boolean));
            let hit = 0;
            for (const w of tWords) {
                if (bSet.has(w)) hit++;
            }
            return (hit / tWords.length) >= 0.75;
        }

        // Hentikan mic total & buang buffer audio saat bot mikir/bicara agar tidak mendengar suaranya sendiri
        function pauseMic() {
            isMicPaused = true;
            if (restartTimer) {
                clearTimeout(restartTimer);
                restartTimer = null;
            }
            if (recognition) {
                try { recognition.abort(); } catch (e) {}
            }
        }

        // Nyalakan kembali mic setelah speaker selesai + jeda anti-gema
        function resumeMic(delayMs = 1000) {
            if (!isStandby) return;
            if (restartTimer) clearTimeout(restartTimer);
            restartTimer = setTimeout(() => {
                restartTimer = null;
                if (!isStandby || isSpeaking || isRequestInFlight) return;
                isMicPaused = false;
                if (recognition) {
                    try { recognition.start(); } catch (e) {}
                }
            }, delayMs);
        }

        function setPersona(p) {
            currentPersona = p;
            const isEma = (p === 'ema');
            const colorClass = isEma ? 'bg-emerald-400' : 'bg-cyan-400';
            const shadowStyle = isEma ? '0 0 25px #34d399' : '0 0 25px #22d3ee';
            const borderClass = isEma ? 'border-emerald-400/50' : 'border-cyan-400/50';
            const ringBorder  = isEma ? 'border-emerald-400' : 'border-cyan-400';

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

            const dot = document.getElementById('statusDot');
            dot.classList.remove('bg-emerald-400', 'bg-cyan-400');
            dot.classList.add(colorClass);
            dot.style.boxShadow = isEma ? '0 0 12px #34d399' : '0 0 12px #22d3ee';

            const faceBox = document.getElementById('faceBox');
            faceBox.classList.remove('border-emerald-400/50', 'border-cyan-400/50');
            faceBox.classList.add(borderClass);

            const ring = document.getElementById('listenRing');
            ring.classList.remove('border-emerald-400', 'border-cyan-400');
            ring.classList.add(ringBorder);
        }

        function setExpression(state) {
            const eyeL = document.getElementById('eyeLeft');
            const eyeR = document.getElementById('eyeRight');
            const mouth = document.getElementById('mouth');
            const ring = document.getElementById('listenRing');

            eyeL.style.transform = '';
            eyeR.style.transform = '';
            eyeL.style.borderRadius = '9999px';
            eyeR.style.borderRadius = '9999px';
            mouth.classList.remove('mouth-talking');
            mouth.style.height = '12px';
            mouth.style.width = '80px';
            mouth.style.borderRadius = '9999px';
            mouth.style.transform = '';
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
            } else if (state === 'playful') {
                eyeL.style.transform = 'scaleY(0.16)';
                eyeR.style.transform = 'scale(1.1)';
                mouth.style.width = '78px';
                mouth.style.height = '22px';
                mouth.style.borderRadius = '10px 10px 60px 60px';
                mouth.style.transform = 'rotate(-4deg)';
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

        function detectWakeWord(raw) {
            const clean = raw.toLowerCase().replace(/[.,!?;:"'()]+/g, ' ').replace(/\s+/g, ' ').trim();
            if (!clean) return null;

            let m = clean.match(wakeRegex);
            if (m) {
                const name = m[1].trim();
                return { persona: isEmuWord.test(name) ? 'emu' : 'ema', query: (m[2] || '').trim() };
            }

            m = clean.match(startEmuRegex);
            if (m) return { persona: 'emu', query: (m[1] || '').trim() };

            m = clean.match(startEmaRegex);
            if (m) return { persona: 'ema', query: (m[1] || '').trim() };

            m = clean.match(endNameRegex);
            if (m) {
                const candidate = m[2].trim();
                if (/^(?:emu|emo|emuh|imu|e\s*mu|e\s*mo|ema|emma|emah|e\s*ma)$/i.test(candidate)) {
                    return { persona: isEmuWord.test(candidate) ? 'emu' : 'ema', query: (m[1] || '').trim() };
                }
            }

            return null;
        }

        function updateIdleStatus() {
            if (isSpeaking || isRequestInFlight) return;
            if (!isStandby) {
                setStatus('Mikrofon dimatikan. Aktifkan mic atau ketik pesan.');
                return;
            }
            if (directMode) {
                setStatus('Mode Bebas aktif — langsung ngomong tanpa panggil nama!');
                return;
            }
            const remaining = Math.ceil((activeUntil - Date.now()) / 1000);
            if (remaining > 0) {
                setStatus(`Obrolan aktif (${remaining} dtk) — lanjut tanya tanpa ulang nama!`);
            } else {
                setStatus('Standby: Ucapkan "Hai Ema" / "Hai Emu" atau aktifkan Mode Bebas...');
                setExpression('neutral');
            }
        }

        setInterval(() => {
            if (isStandby && !isSpeaking && !isRequestInFlight && !directMode) {
                updateIdleStatus();
            }
        }, 1000);

        async function askBot(question) {
            const cleanQ = question.trim();
            if (!cleanQ || isRequestInFlight) return;

            isRequestInFlight = true;
            endChatAfterSpeak = false;
            pauseMic(); // Matikan mic selama proses berpikir & menjawab
            document.getElementById('userHeard').textContent = 'Kamu: "' + cleanQ + '"';
            setStatus('Sedang berpikir...');
            setExpression('thinking');

            const historyToSend = chatHistory.slice(-6);
            chatHistory.push({ role: 'user', text: cleanQ });
            if (chatHistory.length > 8) chatHistory = chatHistory.slice(-8);

            try {
                const res = await fetch(askUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        question: cleanQ,
                        persona: currentPersona,
                        history: historyToSend,
                        entity_context: entityContext,
                    }),
                });

                const data = await res.json();
                const reply = data.reply || 'Maaf, aku belum bisa menjawab itu.';
                const emotion = data.emotion || 'happy';
                endChatAfterSpeak = !!data.end_chat;
                entityContext = data.entity_context || null;

                chatHistory.push({ role: 'bot', text: reply });
                if (chatHistory.length > 8) chatHistory = chatHistory.slice(-8);

                document.getElementById('botReply').textContent = reply;
                isRequestInFlight = false;
                setStatus('Menjawab...');
                speak(reply, emotion);
            } catch (err) {
                isRequestInFlight = false;
                document.getElementById('botReply').textContent = 'Koneksi terganggu, coba ulangi lagi ya.';
                setStatus('Koneksi terganggu.');
                speak('Koneksi terganggu, coba ulangi lagi ya.', 'sad');
            }
        }

        function pickVoice(persona) {
            const idVoices = availableVoices.filter(v => (v.lang || '').toLowerCase().startsWith('id'));
            if (!idVoices.length) return null;

            if (persona === 'emu') {
                return idVoices.find(v => /ardi|male|pria|cowok|dimas/i.test(v.name) && !/gadis|female|wanita/i.test(v.name))
                    || idVoices[1]
                    || idVoices[0];
            }
            return idVoices.find(v => /gadis|female|wanita|cewek/i.test(v.name))
                || idVoices[0];
        }

        function speak(text, endEmotion = 'happy') {
            if (startGuardTimer) clearTimeout(startGuardTimer);
            if (speakSafetyTimer) clearTimeout(speakSafetyTimer);

            pauseMic(); // Pastikan mic benar-benar off sebelum suara keluar
            lastBotReply = text;

            if (!('speechSynthesis' in window)) {
                isSpeaking = false;
                lastSpeakEndAt = Date.now();
                if (endChatAfterSpeak) activeUntil = 0;
                else activeUntil = Date.now() + FOLLOW_UP_MS;
                setExpression(endEmotion);
                updateIdleStatus();
                resumeMic(600);
                return;
            }

            const spokenText = formatTextForSpeech(text);
            window.speechSynthesis.cancel();

            const utter = new SpeechSynthesisUtterance(spokenText);
            utter.lang = 'id-ID';
            utter.rate = 1.02;
            utter.pitch = currentPersona === 'ema' ? 1.18 : 0.82;

            const chosenVoice = pickVoice(currentPersona);
            if (chosenVoice) utter.voice = chosenVoice;

            let finished = false;
            const finishSpeaking = () => {
                if (finished) return;
                finished = true;
                if (startGuardTimer) clearTimeout(startGuardTimer);
                if (speakSafetyTimer) clearTimeout(speakSafetyTimer);

                isSpeaking = false;
                lastSpeakEndAt = Date.now();
                ignoreMicUntil = Date.now() + 1050;

                if (endChatAfterSpeak) {
                    activeUntil = 0;
                    endChatAfterSpeak = false;
                } else {
                    activeUntil = Date.now() + FOLLOW_UP_MS;
                }
                setExpression(endEmotion);
                updateIdleStatus();
                resumeMic(1000); // Baru buka mic lagi 1 detik setelah suara benar-benar selesai
            };

            utter.onstart = () => {
                if (startGuardTimer) clearTimeout(startGuardTimer);
                isSpeaking = true;
                setStatus('Sedang berbicara...');
                setExpression('talking');

                // Pengaman durasi longgar agar suara panjang tidak terpotong di tengah jalan
                const estimatedMs = Math.min(Math.max(spokenText.length * 145, 5000), 35000);
                speakSafetyTimer = setTimeout(finishSpeaking, estimatedMs);
            };
            utter.onend = finishSpeaking;
            utter.onerror = finishSpeaking;

            isSpeaking = true;
            setExpression('talking');
            window.speechSynthesis.speak(utter);

            // Jika browser gagal memicu onstart dalam 2,5 detik (bug TTS tertentu), tetap lanjutkan
            startGuardTimer = setTimeout(() => {
                if (!window.speechSynthesis.speaking && !finished) {
                    finishSpeaking();
                }
            }, 2500);
        }

        function toggleDirectMode() {
            directMode = !directMode;
            const btn = document.getElementById('btnDirect');
            const label = document.getElementById('directLabel');

            if (directMode) {
                label.textContent = 'Mode Bebas: ON';
                btn.classList.remove('bg-white/10', 'hover:bg-white/20', 'text-slate-200');
                btn.classList.add('bg-amber-400', 'hover:bg-amber-300', 'text-slate-950');
                if (!isStandby) toggleStandby();
            } else {
                label.textContent = 'Mode Bebas: OFF';
                btn.classList.remove('bg-amber-400', 'hover:bg-amber-300', 'text-slate-950');
                btn.classList.add('bg-white/10', 'hover:bg-white/20', 'text-slate-200');
            }
            updateIdleStatus();
        }

        function toggleStandby() {
            const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRec) {
                alert('Browser ini belum mendukung pengenalan suara. Gunakan Google Chrome atau Edge.');
                return;
            }

            const btn = document.getElementById('btnStandby');
            const label = document.getElementById('standbyLabel');

            if (isStandby) {
                isStandby = false;
                isMicPaused = false;
                activeUntil = 0;
                if (restartTimer) clearTimeout(restartTimer);
                if (recognition) {
                    try { recognition.abort(); } catch (e) {}
                }
                label.textContent = 'Aktifkan Mic';
                btn.classList.remove('bg-rose-500', 'hover:bg-rose-400', 'text-white');
                btn.classList.add('bg-emerald-500', 'hover:bg-emerald-400', 'text-slate-950');
                setStatus('Mikrofon dimatikan.');
                setExpression('neutral');
                return;
            }

            isStandby = true;
            isMicPaused = false;
            label.textContent = 'Matikan Mic (Aktif)';
            btn.classList.remove('bg-emerald-500', 'hover:bg-emerald-400', 'text-slate-950');
            btn.classList.add('bg-rose-500', 'hover:bg-rose-400', 'text-white');
            updateIdleStatus();

            recognition = new SpeechRec();
            recognition.lang = 'id-ID';
            recognition.continuous = true;
            recognition.interimResults = true;
            recognition.maxAlternatives = 3;

            recognition.onresult = (event) => {
                if (isMicPaused || isSpeaking || isRequestInFlight || Date.now() < ignoreMicUntil) return;

                const result = event.results[event.results.length - 1];
                const interimText = (result[0]?.transcript || '').trim();

                if (!result.isFinal) {
                    if (interimText) {
                        document.getElementById('userHeard').textContent = 'Mendengar: "' + interimText + '..."';
                    }
                    return;
                }

                let detected = null;
                let bestTranscript = interimText;
                for (let i = 0; i < result.length; i++) {
                    const alt = (result[i]?.transcript || '').trim();
                    const hit = detectWakeWord(alt);
                    if (hit) {
                        detected = hit;
                        bestTranscript = alt;
                        break;
                    }
                }

                // Abaikan jika ini pantulan suara bot sendiri
                if (!detected && isLikelyEcho(bestTranscript)) {
                    return;
                }

                if (detected) {
                    setPersona(detected.persona);
                    setExpression('listening');
                    if (detected.query.length >= 2) {
                        askBot(detected.query);
                    } else {
                        endChatAfterSpeak = false;
                        const greet = detected.persona === 'emu'
                            ? 'Halo! Aku EMU, ada yang mau ditanyain?'
                            : 'Hai! Aku EMA, mau ngobrol atau tanya apa nih?';
                        document.getElementById('userHeard').textContent = 'Kamu: "' + bestTranscript + '"';
                        document.getElementById('botReply').textContent = greet;
                        speak(greet, 'happy');
                    }
                    return;
                }

                if ((directMode || Date.now() < activeUntil) && bestTranscript.length >= 2) {
                    setExpression('listening');
                    askBot(bestTranscript);
                    return;
                }

                if (bestTranscript) {
                    document.getElementById('userHeard').textContent = 'Terdengar (standby): "' + bestTranscript + '" — panggil Hai Ema/Emu atau nyalakan Mode Bebas';
                }
            };

            recognition.onerror = (e) => {
                if (e.error === 'no-speech' || e.error === 'aborted') return;
                if (e.error === 'not-allowed') {
                    isStandby = false;
                    setStatus('Izin mikrofon ditolak browser. Aktifkan izin mic di ikon gembok URL.');
                }
            };

            recognition.onend = () => {
                // Jangan auto-restart kalau mic memang sengaja dipause saat bot mikir/bicara
                if (!isStandby || isMicPaused || isSpeaking || isRequestInFlight) return;
                if (restartTimer) clearTimeout(restartTimer);
                restartTimer = setTimeout(() => {
                    if (isStandby && !isMicPaused && !isSpeaking && !isRequestInFlight) {
                        try { recognition.start(); } catch (e) {}
                    }
                }, 300);
            };

            try { recognition.start(); } catch (e) {}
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
