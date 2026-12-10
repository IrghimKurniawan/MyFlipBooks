<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title }} - {{ config('app.name') }}</title>

    <link rel="stylesheet" href="{{ asset('css/quiz-player.css') }}">

</head>

<body>

    <main class="player-container">

        @if ($isSubmitted && $pendingReview)

            {{-- ==========================
                PENDING REVIEW SCREEN
            =========================== --}}

            <div class="result-card">

                <div class="result-icon pending-icon">
                    &#9203;
                </div>

                <h1>Quiz Berhasil Dikumpulkan!</h1>

                <p>{{ $title }}</p>

                <div class="pending-review-badge">
                    Menunggu Koreksi Pengajar
                </div>

                <p>
                    Seluruh jawaban kamu telah berhasil disimpan.
                </p>

                <p>
                    Jawaban essay akan diperiksa oleh pengajar
                    sebelum nilai akhir diterbitkan.
                </p>

                <div class="pending-review-info">

                    <small>Poin yang sudah dinilai</small>

                    <h2>
                        {{ $earnedPoints }} / {{ $maxPoints }}
                    </h2>

                    <small>
                        Poin sementara, bukan nilai akhir.
                    </small>

                </div>

                <a href="{{ route('murid.quizzes.index', [], false) }}" class="player-link secondary">

                    Kembali ke Daftar Quiz

                </a>

            </div>
        @elseif ($isSubmitted)
            {{-- ==========================
                RESULT SCREEN
            =========================== --}}

            <div class="result-card">

                <div class="result-icon">
                    &#10003;
                </div>

                <h1>Quiz Selesai!</h1>

                <p>{{ $title }}</p>

                <div class="result-score">

                    {{ number_format($score, 2) }}

                    <small>/ 100</small>

                </div>

                <p>
                    Poin diperoleh:
                    {{ $earnedPoints }} / {{ $maxPoints }}
                </p>

                <p>
                    Nilai kamu telah masuk ke Rekapitulasi Nilai.
                </p>

                <a href="{{ route('grades.index', [], false) }}" class="player-link">

                    Lihat Rekapitulasi Nilai

                </a>

                <a href="{{ route('murid.quizzes.index', [], false) }}" class="player-link secondary">

                    Kembali ke Daftar Quiz

                </a>

            </div>
        @else
            {{-- ==========================
                TOP BAR
            =========================== --}}

            <header class="player-header">

                <div>

                    <h2>{{ $title }}</h2>

                    <p>
                        Soal {{ $index + 1 }} dari {{ $total }}
                    </p>

                </div>

                <div class="player-timer" id="quizTimer" data-seconds="{{ $remaining }}">

                    00:00

                </div>

            </header>


            {{-- ==========================
                PROGRESS BAR
            =========================== --}}

            <div class="player-progress">

                <div style="width: {{ (($index + 1) / $total) * 100 }}%">
                </div>

            </div>


            {{-- ==========================
                QUESTION
            =========================== --}}

            <div class="player-question">

                <div class="question-meta">

                    <span class="question-points">

                        {{ $question['points'] }} Poin

                    </span>

                    <span class="question-type-badge">

                        {{ ($question['type'] ?? 'multiple_choice') === 'essay' ? 'Essay' : 'Pilihan Ganda' }}

                    </span>

                </div>

                <h1>{{ $question['text'] }}</h1>

            </div>


            {{-- ==========================
                ANSWER FORM
            =========================== --}}

            <form method="POST" id="answerForm"
                action="{{ route(
                    'murid.quizzes.answer',
                    [
                        'sessionId' => $sessionId,
                    ],
                    false,
                ) }}">

                @csrf

                <input type="hidden" name="question_index" value="{{ $index }}">


                @if (($question['type'] ?? 'multiple_choice') === 'essay')

                    {{-- ==========================
                        ESSAY ANSWER
                    =========================== --}}

                    <div class="essay-answer-container">

                        <label for="essayAnswer" class="essay-label">

                            Tulis Jawaban Kamu

                        </label>

                        <textarea name="essay_answer" id="essayAnswer" class="essay-answer" rows="8" maxlength="5000"
                            placeholder="Masukkan jawaban kamu di sini..." autocomplete="off"></textarea>

                        <div class="essay-answer-info">

                            <small>
                                Jawaban akan dikoreksi oleh pengajar.
                            </small>

                            <small id="essayCharCount">
                                0 / 5000 karakter
                            </small>

                        </div>

                        <button type="submit" class="essay-submit-button">

                            Kirim Jawaban

                        </button>

                    </div>
                @else
                    {{-- ==========================
                        MULTIPLE CHOICE
                    =========================== --}}

                    <div class="player-options">

                        @foreach ($question['options'] as $optionIndex => $option)
                            <button type="submit" name="option_index" value="{{ $optionIndex }}"
                                class="answer-option option-{{ $optionIndex }}">

                                <span class="answer-letter">

                                    {{ chr(65 + $optionIndex) }}

                                </span>

                                <span>
                                    {{ $option }}
                                </span>

                            </button>
                        @endforeach

                    </div>

                @endif


                {{-- ==========================
                    PLAYER FOOTER
                =========================== --}}

                <div class="player-footer">

                    <p>
                        Poin diperoleh: {{ $earnedPoints }}
                    </p>

                    <button type="submit" name="skip" value="1" class="skip-button">

                        Lewati Soal

                    </button>

                </div>

            </form>

        @endif

    </main>


    {{-- ==========================
        JAVASCRIPT
    =========================== --}}

    <script>
        const timer = document.getElementById('quizTimer');

        const form = document.getElementById('answerForm');


        // ==========================
        // ESSAY CHARACTER COUNTER
        // ==========================

        const essayAnswer = document.getElementById(
            'essayAnswer'
        );

        const essayCharCount = document.getElementById(
            'essayCharCount'
        );

        if (essayAnswer && essayCharCount) {

            function updateEssayCounter() {

                const length = essayAnswer.value.length;

                essayCharCount.textContent =
                    `${length} / 5000 karakter`;

            }

            essayAnswer.addEventListener(
                'input',
                updateEssayCounter
            );

            updateEssayCounter();

        }


        // ==========================
        // QUIZ TIMER
        // ==========================

        if (timer && form) {

            const seconds = Number(timer.dataset.seconds);

            const end = performance.now() + seconds * 1000;

            let submitted = false;

            let interval;


            function updateTimer() {

                const remaining = Math.max(

                    0,

                    Math.ceil(
                        (end - performance.now()) / 1000
                    )

                );

                const minutes = Math.floor(remaining / 60);

                const secs = remaining % 60;

                timer.textContent =

                    String(minutes).padStart(2, '0') +

                    ':' +

                    String(secs).padStart(2, '0');


                timer.classList.toggle(
                    'timer-danger',
                    remaining <= 5
                );


                // Auto submit ketika waktu habis

                if (remaining === 0 && !submitted) {

                    form.requestSubmit();

                }

            }


            // ==========================
            // PREVENT DOUBLE SUBMIT
            // ==========================

            form.addEventListener('submit', function(event) {

                if (submitted) {

                    event.preventDefault();

                    return;

                }

                submitted = true;

                clearInterval(interval);

            });


            interval = setInterval(updateTimer, 200);

            updateTimer();

        }
    </script>

</body>

</html>
