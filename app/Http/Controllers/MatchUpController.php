<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MatchUpPair;
use App\Models\MatchUpSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatchUpController extends Controller
{
    public function index(Request $request): View
    {
        $query = MatchUpSet::withCount('pairs')->latest();

        if ($request->filled('topic_type')) {
            $query->where('topic_type', $request->string('topic_type'));
        }

        if ($request->filled('audience_level')) {
            $query->where('audience_level', $request->string('audience_level'));
        }

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('language', 'like', "%{$search}%");
            });
        }

        return view('minigames.match-up.index', [
            'sets' => $query->paginate(12)->withQueryString(),
            'topicTypes' => MatchUpSet::topicTypes(),
            'audienceLevels' => MatchUpSet::audienceLevels(),
        ]);
    }

    public function create(): View
    {
        $set = new MatchUpSet([
            'audience_level' => 'kids',
            'topic_type' => 'qa_pair',
            'is_active' => true,
        ]);

        $pairs = [
            ['left_text' => '', 'left_subtext' => '', 'right_text' => '', 'right_subtext' => ''],
            ['left_text' => '', 'left_subtext' => '', 'right_text' => '', 'right_subtext' => ''],
            ['left_text' => '', 'left_subtext' => '', 'right_text' => '', 'right_subtext' => ''],
        ];

        return view('minigames.match-up.form', [
            'isEdit' => false,
            'set' => $set,
            'pairs' => $pairs,
            'languages' => $this->languages(),
            'topicTypes' => MatchUpSet::topicTypes(),
            'audienceLevels' => MatchUpSet::audienceLevels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $set = MatchUpSet::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'language' => $validated['language'],
            'topic_type' => $validated['topic_type'],
            'audience_level' => $validated['audience_level'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        foreach (array_values($validated['pairs']) as $index => $pairData) {
            $leftImagePath = $request->hasFile("pairs.{$index}.left_image")
                ? $request->file("pairs.{$index}.left_image")->store('match-up/pairs', 'public')
                : null;

            $rightImagePath = $request->hasFile("pairs.{$index}.right_image")
                ? $request->file("pairs.{$index}.right_image")->store('match-up/pairs', 'public')
                : null;

            $set->pairs()->create([
                'left_text' => $pairData['left_text'],
                'left_subtext' => $pairData['left_subtext'] ?? null,
                'left_image' => $leftImagePath,
                'right_text' => $pairData['right_text'],
                'right_subtext' => $pairData['right_subtext'] ?? null,
                'right_image' => $rightImagePath,
                'sort_order' => $index + 1,
            ]);
        }

        return redirect()
            ->route('minigames.match-up.index')
            ->with('success', 'Set Match Up berhasil dibuat.');
    }

    public function edit(MatchUpSet $matchUpSet): View
    {
        $matchUpSet->load('pairs');

        $pairs = $matchUpSet->pairs->map(function (MatchUpPair $pair) {
            return [
                'id' => $pair->id,
                'left_text' => $pair->left_text,
                'left_subtext' => $pair->left_subtext,
                'left_image' => $pair->left_image,
                'left_image_url' => $pair->left_image_url,
                'right_text' => $pair->right_text,
                'right_subtext' => $pair->right_subtext,
                'right_image' => $pair->right_image,
                'right_image_url' => $pair->right_image_url,
            ];
        })->toArray();

        return view('minigames.match-up.form', [
            'isEdit' => true,
            'set' => $matchUpSet,
            'pairs' => $pairs,
            'languages' => $this->languages(),
            'topicTypes' => MatchUpSet::topicTypes(),
            'audienceLevels' => MatchUpSet::audienceLevels(),
        ]);
    }

    public function update(Request $request, MatchUpSet $matchUpSet): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $matchUpSet->update([
            'title' => $validated['title'],
            'language' => $validated['language'],
            'topic_type' => $validated['topic_type'],
            'audience_level' => $validated['audience_level'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $existingById = $matchUpSet->pairs()->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($validated['pairs']) as $index => $pairData) {
            $existing = isset($pairData['id']) ? $existingById->get((int) $pairData['id']) : null;
            $leftImagePath = $existing?->left_image;
            $rightImagePath = $existing?->right_image;

            if ($request->boolean("pairs.{$index}.remove_left_image") && $leftImagePath) {
                Storage::disk('public')->delete($leftImagePath);
                $leftImagePath = null;
            }
            if ($request->boolean("pairs.{$index}.remove_right_image") && $rightImagePath) {
                Storage::disk('public')->delete($rightImagePath);
                $rightImagePath = null;
            }
            if ($request->hasFile("pairs.{$index}.left_image")) {
                if ($leftImagePath) {
                    Storage::disk('public')->delete($leftImagePath);
                }
                $leftImagePath = $request->file("pairs.{$index}.left_image")->store('match-up/pairs', 'public');
            }
            if ($request->hasFile("pairs.{$index}.right_image")) {
                if ($rightImagePath) {
                    Storage::disk('public')->delete($rightImagePath);
                }
                $rightImagePath = $request->file("pairs.{$index}.right_image")->store('match-up/pairs', 'public');
            }

            $attributes = [
                'left_text' => $pairData['left_text'],
                'left_subtext' => $pairData['left_subtext'] ?? null,
                'left_image' => $leftImagePath,
                'right_text' => $pairData['right_text'],
                'right_subtext' => $pairData['right_subtext'] ?? null,
                'right_image' => $rightImagePath,
                'sort_order' => $index + 1,
            ];

            if ($existing) {
                $existing->update($attributes);
                $keptIds[] = $existing->id;
            } else {
                $created = $matchUpSet->pairs()->create($attributes);
                $keptIds[] = $created->id;
            }
        }

        foreach ($matchUpSet->pairs()->whereNotIn('id', $keptIds)->get() as $removedPair) {
            if ($removedPair->left_image) {
                Storage::disk('public')->delete($removedPair->left_image);
            }
            if ($removedPair->right_image) {
                Storage::disk('public')->delete($removedPair->right_image);
            }
            $removedPair->delete();
        }

        return redirect()
            ->route('minigames.match-up.index')
            ->with('success', 'Set Match Up berhasil diperbarui.');
    }

    public function destroy(MatchUpSet $matchUpSet): RedirectResponse
    {
        foreach ($matchUpSet->pairs as $pair) {
            if ($pair->left_image) {
                Storage::disk('public')->delete($pair->left_image);
            }
            if ($pair->right_image) {
                Storage::disk('public')->delete($pair->right_image);
            }
        }

        $matchUpSet->delete();

        return redirect()
            ->route('minigames.match-up.index')
            ->with('success', 'Set Match Up berhasil dihapus.');
    }

    public function play(MatchUpSet $matchUpSet): View
    {
        $matchUpSet->load('pairs');

        $pairsPayload = $matchUpSet->pairs->values()->map(function (MatchUpPair $pair, int $idx) {
            return [
                'id' => $pair->id,
                'pair_key' => 'pair_' . ($idx + 1),
                'left_text' => $pair->left_text,
                'left_subtext' => $pair->left_subtext,
                'left_image_url' => $pair->left_image_url,
                'right_text' => $pair->right_text,
                'right_subtext' => $pair->right_subtext,
                'right_image_url' => $pair->right_image_url,
            ];
        });

        return view('minigames.match-up.play', [
            'set' => $matchUpSet,
            'pairsPayload' => $pairsPayload,
            'topicTypes' => MatchUpSet::topicTypes(),
            'audienceLevels' => MatchUpSet::audienceLevels(),
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'language' => ['required', 'string', 'max:60'],
            'topic_type' => ['required', 'string', Rule::in(array_keys(MatchUpSet::topicTypes()))],
            'audience_level' => ['required', 'string', Rule::in(array_keys(MatchUpSet::audienceLevels()))],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'pairs' => ['required', 'array', 'min:2', 'max:30'],
            'pairs.*.id' => ['nullable', 'integer'],
            'pairs.*.left_text' => ['required', 'string', 'max:255'],
            'pairs.*.left_subtext' => ['nullable', 'string', 'max:255'],
            'pairs.*.left_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'pairs.*.remove_left_image' => ['nullable', 'boolean'],
            'pairs.*.right_text' => ['required', 'string', 'max:255'],
            'pairs.*.right_subtext' => ['nullable', 'string', 'max:255'],
            'pairs.*.right_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'pairs.*.remove_right_image' => ['nullable', 'boolean'],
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