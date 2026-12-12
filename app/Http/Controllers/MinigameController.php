<?php

namespace App\Http\Controllers;

use App\Models\MatchUpSet;
use App\Models\UnjumbleSet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MinigameController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $orderBy = (string) $request->query('order', 'name');

        $flashcardCount = Schema::hasTable('flashcard_decks')
            ? DB::table('flashcard_decks')->count()
            : 0;

        $flashcardLanguages = Schema::hasTable('flashcard_decks')
            ? DB::table('flashcard_decks')
                ->whereNotNull('language')
                ->where('language', '!=', '')
                ->distinct()
                ->pluck('language')
                ->toArray()
            : [];

        $matchUpCount = Schema::hasTable('match_up_sets')
            ? MatchUpSet::count()
            : 0;

        $matchUpLanguages = Schema::hasTable('match_up_sets')
            ? MatchUpSet::whereNotNull('language')
                ->where('language', '!=', '')
                ->distinct()
                ->pluck('language')
                ->toArray()
            : [];

        $unjumbleCount = Schema::hasTable('unjumble_sets')
            ? UnjumbleSet::count()
            : 0;

        $unjumbleLanguages = Schema::hasTable('unjumble_sets')
            ? UnjumbleSet::whereNotNull('language')
                ->where('language', '!=', '')
                ->distinct()
                ->pluck('language')
                ->toArray()
            : [];

        $gameModels = collect([
            [
                'key' => 'flashcard',
                'title' => 'Flashcard',
                'subtitle' => 'Kartu bolak-balik kosakata, nada & arti',
                'count' => $flashcardCount,
                'count_label' => $flashcardCount . ' Set',
                'languages' => array_values(array_unique($flashcardLanguages)),
                'open_url' => route('minigames.flashcards.index', [], false),
                'create_url' => route('minigames.flashcards.create', [], false),
                'theme' => 'flashcard',
            ],
            [
                'key' => 'match_up',
                'title' => 'Match Up',
                'subtitle' => 'Jodohkan pasangan tanya-jawab, pola kalimat & kosakata',
                'count' => $matchUpCount,
                'count_label' => $matchUpCount . ' Set',
                'languages' => array_values(array_unique($matchUpLanguages)),
                'open_url' => route('minigames.match-up.index', [], false),
                'create_url' => route('minigames.match-up.create', [], false),
                'theme' => 'match_up',
            ],
            [
                'key' => 'unjumble',
                'title' => 'Unjumble',
                'subtitle' => 'Susun potongan kata/frasa menjadi kalimat tepat dari kiri ke kanan',
                'count' => $unjumbleCount,
                'count_label' => $unjumbleCount . ' Set',
                'languages' => array_values(array_unique($unjumbleLanguages)),
                'open_url' => route('minigames.unjumble.index', [], false),
                'create_url' => route('minigames.unjumble.create', [], false),
                'theme' => 'unjumble',
            ],
        ]);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $gameModels = $gameModels->filter(function ($game) use ($needle) {
                $langMatch = collect($game['languages'])->contains(
                    fn ($lang) => str_contains(mb_strtolower((string) $lang), $needle)
                );

                return str_contains(mb_strtolower($game['title']), $needle)
                    || str_contains(mb_strtolower($game['subtitle']), $needle)
                    || $langMatch;
            });
        }

        $gameModels = match ($orderBy) {
            'count' => $gameModels->sortByDesc('count')->values(),
            default => $gameModels->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        };

        return view('minigames.index', [
            'gameModels' => $gameModels,
            'search' => $search,
            'orderBy' => $orderBy,
        ]);
    }
}