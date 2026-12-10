<?php

namespace App\Http\Controllers;

use App\Models\FlashcardDeck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FlashcardController extends Controller
{
    public function index(Request $request)
    {
        $query = FlashcardDeck::with('creator')
            ->withCount('cards')
            ->latest();

        if ($request->filled('language')) {
            $query->where('language', $request->string('language'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $decks = $query->paginate(12)->withQueryString();

        return view('minigames.flashcards.index', [
            'decks' => $decks,
            'languages' => FlashcardDeck::LANGUAGES,
            'categories' => FlashcardDeck::CATEGORIES,
            'canManage' => $this->canManage(),
        ]);
    }

    public function create()
    {
        $this->authorizeCreator();

        return view('minigames.flashcards.form', [
            'deck' => new FlashcardDeck(),
            'cards' => old('cards', [
                ['front_main' => '', 'front_sub' => '', 'back_title' => '', 'back_detail' => '', 'back_example' => ''],
            ]),
            'languages' => FlashcardDeck::LANGUAGES,
            'categories' => FlashcardDeck::CATEGORIES,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeCreator();
        $validated = $this->validateDeck($request);

        DB::transaction(function () use ($validated, $request) {
            $deck = FlashcardDeck::create([
                'created_by' => $request->user()->id,
                'title' => $validated['title'],
                'language' => $validated['language'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
            ]);

            foreach ($validated['cards'] as $index => $card) {
                $deck->cards()->create([
                    'front_main' => $card['front_main'],
                    'front_sub' => $card['front_sub'] ?? null,
                    'back_title' => $card['back_title'],
                    'back_detail' => $card['back_detail'] ?? null,
                    'back_example' => $card['back_example'] ?? null,
                    'sort_order' => $index + 1,
                ]);
            }
        });

        return redirect()
            ->route('minigames.flashcards.index')
            ->with('success', 'Deck Flashcard berhasil dibuat!');
    }

    public function edit(FlashcardDeck $deck)
    {
        $this->authorizeModify($deck);
        $deck->load('cards');

        $cards = old('cards', $deck->cards->map(fn ($c) => [
            'front_main' => $c->front_main,
            'front_sub' => $c->front_sub,
            'back_title' => $c->back_title,
            'back_detail' => $c->back_detail,
            'back_example' => $c->back_example,
        ])->toArray());

        return view('minigames.flashcards.form', [
            'deck' => $deck,
            'cards' => $cards,
            'languages' => FlashcardDeck::LANGUAGES,
            'categories' => FlashcardDeck::CATEGORIES,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, FlashcardDeck $deck)
    {
        $this->authorizeModify($deck);
        $validated = $this->validateDeck($request);

        DB::transaction(function () use ($deck, $validated) {
            $deck->update([
                'title' => $validated['title'],
                'language' => $validated['language'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
            ]);

            $deck->cards()->delete();

            foreach ($validated['cards'] as $index => $card) {
                $deck->cards()->create([
                    'front_main' => $card['front_main'],
                    'front_sub' => $card['front_sub'] ?? null,
                    'back_title' => $card['back_title'],
                    'back_detail' => $card['back_detail'] ?? null,
                    'back_example' => $card['back_example'] ?? null,
                    'sort_order' => $index + 1,
                ]);
            }
        });

        return redirect()
            ->route('minigames.flashcards.index')
            ->with('success', 'Deck Flashcard berhasil diperbarui!');
    }

    public function destroy(FlashcardDeck $deck)
    {
        $this->authorizeModify($deck);
        $deck->delete();

        return redirect()
            ->route('minigames.flashcards.index')
            ->with('success', 'Deck Flashcard berhasil dihapus.');
    }

    public function play(FlashcardDeck $deck)
    {
        $deck->load(['cards', 'creator']);

        if ($deck->cards->isEmpty()) {
            return redirect()
                ->route('minigames.flashcards.index')
                ->with('success', 'Deck ini belum memiliki kartu.');
        }

        $cardsPayload = $deck->cards->map(fn ($card) => [
            'id' => $card->id,
            'front_main' => $card->front_main,
            'front_sub' => $card->front_sub,
            'back_title' => $card->back_title,
            'back_detail' => $card->back_detail,
            'back_example' => $card->back_example,
        ])->values();

        return view('minigames.flashcards.play', [
            'deck' => $deck,
            'cardsPayload' => $cardsPayload,
            'canEdit' => $this->canEditDeck($deck),
        ]);
    }

    private function validateDeck(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'language' => ['required', 'string', Rule::in(FlashcardDeck::LANGUAGES)],
            'category' => ['required', 'string', Rule::in(array_keys(FlashcardDeck::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:500'],
            'cards' => ['required', 'array', 'min:1', 'max:100'],
            'cards.*.front_main' => ['required', 'string', 'max:255'],
            'cards.*.front_sub' => ['nullable', 'string', 'max:255'],
            'cards.*.back_title' => ['required', 'string', 'max:255'],
            'cards.*.back_detail' => ['nullable', 'string', 'max:1000'],
            'cards.*.back_example' => ['nullable', 'string', 'max:1000'],
        ], [
            'cards.required' => 'Minimal harus ada 1 kartu dalam deck.',
            'cards.*.front_main.required' => 'Teks utama bagian depan kartu wajib diisi.',
            'cards.*.back_title.required' => 'Jawaban utama bagian belakang kartu wajib diisi.',
        ]);
    }

    private function canManage(): bool
    {
        return in_array(auth()->user()->role, ['wrm', 'aa', 'pengajar'], true);
    }

    private function canEditDeck(FlashcardDeck $deck): bool
    {
        $user = auth()->user();
        if (in_array($user->role, ['wrm', 'aa'], true)) {
            return true;
        }

        return $user->role === 'pengajar' && (int) $deck->created_by === (int) $user->id;
    }

    private function authorizeCreator(): void
    {
        if (! $this->canManage()) {
            abort(403, 'Anda tidak memiliki akses mengelola Flashcard.');
        }
    }

    private function authorizeModify(FlashcardDeck $deck): void
    {
        if (! $this->canEditDeck($deck)) {
            abort(403, 'Anda hanya dapat mengubah deck milik Anda sendiri.');
        }
    }
}
