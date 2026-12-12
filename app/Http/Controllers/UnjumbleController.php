<?php

namespace App\Http\Controllers;

use App\Models\UnjumbleSentence;
use App\Models\UnjumbleSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnjumbleController extends Controller
{
    public function index(Request $request): View
    {
        $query = UnjumbleSet::withCount('sentences')->latest();

        if ($request->filled('language')) {
            $query->where('language', $request->string('language'));
        }

        if ($request->filled('level')) {
            $query->where('level', $request->string('level'));
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('language', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $availableLanguages = UnjumbleSet::whereNotNull('language')
            ->where('language', '!=', '')
            ->distinct()
            ->orderBy('language')
            ->pluck('language');

        return view('minigames.unjumble.index', [
            'sets' => $query->paginate(12)->withQueryString(),
            'availableLanguages' => $availableLanguages,
            'levels' => UnjumbleSet::levels(),
        ]);
    }

    public function create(): View
    {
        $set = new UnjumbleSet([
            'level' => 'general',
            'is_active' => true,
        ]);

        $sentences = [
            ['sentence_text' => '', 'clue_text' => '', 'delimiter' => 'auto'],
            ['sentence_text' => '', 'clue_text' => '', 'delimiter' => 'auto'],
        ];

        return view('minigames.unjumble.form', [
            'isEdit' => false,
            'set' => $set,
            'sentences' => $sentences,
            'languages' => $this->languages(),
            'levels' => UnjumbleSet::levels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $set = UnjumbleSet::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'language' => $validated['language'],
            'level' => $validated['level'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        foreach (array_values($validated['sentences']) as $index => $row) {
            $clueImagePath = $request->hasFile("sentences.{$index}.clue_image")
                ? $request->file("sentences.{$index}.clue_image")->store('unjumble/clues', 'public')
                : null;

            $set->sentences()->create([
                'sentence_text' => trim($row['sentence_text']),
                'clue_text' => isset($row['clue_text']) && trim($row['clue_text']) !== ''
                    ? trim($row['clue_text'])
                    : null,
                'clue_image' => $clueImagePath,
                'delimiter' => $row['delimiter'] ?? 'auto',
                'sort_order' => $index + 1,
            ]);
        }

        return redirect()
            ->route('minigames.unjumble.index')
            ->with('success', 'Set Unjumble berhasil dibuat.');
    }

    public function edit(UnjumbleSet $unjumbleSet): View
    {
        $unjumbleSet->load('sentences');

        $sentences = $unjumbleSet->sentences->map(function (UnjumbleSentence $s) {
            return [
                'id' => $s->id,
                'sentence_text' => $s->sentence_text,
                'clue_text' => $s->clue_text,
                'clue_image' => $s->clue_image,
                'clue_image_url' => $s->clue_image_url,
                'delimiter' => $s->delimiter ?: 'auto',
            ];
        })->toArray();

        return view('minigames.unjumble.form', [
            'isEdit' => true,
            'set' => $unjumbleSet,
            'sentences' => $sentences,
            'languages' => $this->languages(),
            'levels' => UnjumbleSet::levels(),
        ]);
    }

    public function update(Request $request, UnjumbleSet $unjumbleSet): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $unjumbleSet->update([
            'title' => $validated['title'],
            'language' => $validated['language'],
            'level' => $validated['level'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $existingById = $unjumbleSet->sentences()->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($validated['sentences']) as $index => $row) {
            $existing = isset($row['id']) ? $existingById->get((int) $row['id']) : null;
            $clueImagePath = $existing?->clue_image;

            if ($request->boolean("sentences.{$index}.remove_clue_image") && $clueImagePath) {
                Storage::disk('public')->delete($clueImagePath);
                $clueImagePath = null;
            }

            if ($request->hasFile("sentences.{$index}.clue_image")) {
                if ($clueImagePath) {
                    Storage::disk('public')->delete($clueImagePath);
                }
                $clueImagePath = $request->file("sentences.{$index}.clue_image")->store('unjumble/clues', 'public');
            }

            $attributes = [
                'sentence_text' => trim($row['sentence_text']),
                'clue_text' => isset($row['clue_text']) && trim($row['clue_text']) !== ''
                    ? trim($row['clue_text'])
                    : null,
                'clue_image' => $clueImagePath,
                'delimiter' => $row['delimiter'] ?? 'auto',
                'sort_order' => $index + 1,
            ];

            if ($existing) {
                $existing->update($attributes);
                $keptIds[] = $existing->id;
            } else {
                $created = $unjumbleSet->sentences()->create($attributes);
                $keptIds[] = $created->id;
            }
        }

        foreach ($unjumbleSet->sentences()->whereNotIn('id', $keptIds)->get() as $removed) {
            if ($removed->clue_image) {
                Storage::disk('public')->delete($removed->clue_image);
            }
            $removed->delete();
        }

        return redirect()
            ->route('minigames.unjumble.index')
            ->with('success', 'Set Unjumble berhasil diperbarui.');
    }

    public function destroy(UnjumbleSet $unjumbleSet): RedirectResponse
    {
        foreach ($unjumbleSet->sentences as $s) {
            if ($s->clue_image) {
                Storage::disk('public')->delete($s->clue_image);
            }
        }

        $unjumbleSet->delete();

        return redirect()
            ->route('minigames.unjumble.index')
            ->with('success', 'Set Unjumble berhasil dihapus.');
    }

    public function play(UnjumbleSet $unjumbleSet): View
    {
        $unjumbleSet->load('sentences');

        $roundsPayload = $unjumbleSet->sentences->values()->map(function (UnjumbleSentence $s, int $idx) {
            $tiles = $s->toTiles();

            return [
                'id' => $s->id,
                'round_number' => $idx + 1,
                'sentence_text' => $s->sentence_text,
                'clue_text' => $s->clue_text,
                'clue_image_url' => $s->clue_image_url,
                'tiles' => $tiles,
            ];
        })->filter(fn ($r) => count($r['tiles']) >= 2)->values();

        return view('minigames.unjumble.play', [
            'set' => $unjumbleSet,
            'roundsPayload' => $roundsPayload,
            'levels' => UnjumbleSet::levels(),
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'language' => ['required', 'string', 'max:60'],
            'level' => ['required', 'string', Rule::in(array_keys(UnjumbleSet::levels()))],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'sentences' => ['required', 'array', 'min:1', 'max:50'],
            'sentences.*.id' => ['nullable', 'integer'],
            'sentences.*.sentence_text' => ['required', 'string', 'max:500'],
            'sentences.*.clue_text' => ['nullable', 'string', 'max:255'],
            'sentences.*.clue_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sentences.*.remove_clue_image' => ['nullable', 'boolean'],
            'sentences.*.delimiter' => ['nullable', 'string', Rule::in(['auto', 'pipe'])],
        ]);
    }

    private function languages(): array
    {
        return [
            'Mandarin', 'Jepang', 'Korea', 'Arab', 'Rusia',
            'Inggris', 'Jerman', 'Prancis', 'Spanyol', 'Italia', 'Belanda', 'Indonesia',
        ];
    }
}