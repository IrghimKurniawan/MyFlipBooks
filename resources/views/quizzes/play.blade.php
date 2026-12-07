<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title }} - MyFlipbook LMS</title>

    <link rel="stylesheet" href="{{ asset('css/quiz-player.css') }}">

</head>

<body>

    <main class="player-container">

        @if ($score !== null)

            {{-- RESULT SCREEN --}}

            <div class="result-card">

                <div class="result-icon">✓</div>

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
            {{-- TOP BAR --}}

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

            {{-- PROGRESS --}}

            <div class="player-progress">

                <div style="width: {{ (($index + 1) / $total) * 100 }}%">
                </div>

            </div>

            {{-- QUESTION --}}

            <div class="player-question">

                <span class="question-points">

                    {{ $question['points'] }} Poin

                </span>

                <h1>{{ $question['text'] }}</h1>

            </div>

            {{-- ANSWERS --}}

            <form method="POST" id="answerForm"
                action="{{ route('murid.quizzes.answer', ['sessionId' => $sessionId], false) }}">

                @csrf

                <input type="hidden" name="question_index" value="{{ $index }}">

                <div class="player-options">

                    @foreach ($question['options'] as $optionIndex => $option)
                        <button type="submit" name="option_index" value="{{ $optionIndex }}"
                            class="answer-option option-{{ $optionIndex }}">

                            <span class="answer-letter">
                                {{ chr(65 + $optionIndex) }}
                            </span>

                            <span>{{ $option }}</span>

                        </button>
                    @endforeach

                </div>

                <div class="player-footer">

                    <p>
                        Poin diperoleh: {{ $earnedPoints }}
                    </p>

                    <button type="submit" class="skip-button">

                        Lewati Soal

                    </button>

                </div>

            </form>

        @endif

    </main>

    <script>
        const timer = document.getElementById('quizTimer');

        const form = document.getElementById('answerForm');

        if (timer && form) {

            const seconds = Number(timer.dataset.seconds);

            const end = performance.now() + seconds * 1000;

            let submitted = false;

            let interval;

            function updateTimer() {

                const remaining = Math.max(
                    0,
                    Math.ceil((end - performance.now()) / 1000)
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

                if (remaining === 0 && !submitted) {

                    form.requestSubmit();

                }
            }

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
