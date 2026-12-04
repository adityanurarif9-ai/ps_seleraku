<?php

namespace App\Services;

use App\Models\CatalogItem;
use Illuminate\Support\Str;

/** Answers only from the public catalog; never reads accounts or private bookings. */
class SeloCatalogAnswers
{
    public function answer(string $message, array $context = []): ?array
    {
        $text = Str::lower(Str::ascii($message));
        $en = app()->getLocale() === 'en';
        $say = fn ($id, $english) => $en ? $english : $id;
        $platform = null;
        foreach (['ps5' => '/\b(?:ps\s*5|play\s*station\s*5)\b/', 'ps4' => '/\b(?:ps\s*4|play\s*station\s*4)\b/', 'ps3' => '/\b(?:ps\s*3|play\s*station\s*3)\b/', 'nintendo' => '/\b(?:nintendo|switch)\b/'] as $key => $pattern) {
            if (preg_match($pattern, $text)) { $platform = $key; break; }
        }
        $gamesIntent = preg_match('/\b(?:games?|gamenya|permainan|permainannya|judul|titles?)\b/', $text) === 1;
        $catalog = CatalogItem::where('is_visible', true)->where('category', 'Konsol')->orderBy('id')->get();
        $matches = [];
        foreach ($catalog as $item) {
            if ($platform && $item->platformKey() !== $platform) continue;
            foreach ($item->games ?? [] as $game) {
                if (! is_string($game) || trim($game) === '') continue;
                $name = Str::lower(Str::ascii($game));
                // Recognise complete titles and meaningful title words (e.g. FIFA, Tekken).
                $words = preg_split('/[^a-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY);
                $named = str_contains($text, $name) || collect($words)->contains(fn ($word) => (strlen($word) >= 4 || in_array($word, ['gta', 'pes', 'fc'])) && ! in_array($word, ['game', 'games', 'edition', 'patch', 'ultimate', 'latest', 'the', 'with']) && preg_match('/\b'.preg_quote($word, '/').'\b/', $text));
                if ($named) $matches[$item->id][] = $game;
            }
        }
        $followUp = preg_match('/\b(?:yang|kalau|kalo|bagaimana|what|about|and|how)\b/', $text) && ! preg_match('/\b(?:harga|tarif|price|cost|bayar|payment|status|sisa|timer|stok|available|tersedia|batal|cancel)\b/', $text);
        if (! $gamesIntent && ! $matches && ! ($platform && ($followUp || preg_match('/^(?:ps\s*[345]|play\s*station\s*[345]|nintendo|switch)[?!. ]*$/', $text)) && ($context['intent'] ?? null) === 'games')) return null;
        if (! $platform && $gamesIntent && preg_match('/\b(?:itu|tadi|nya|there|those|same)\b/', $text)) $platform = $context['platform'] ?? null;
        $items = $platform ? $catalog->filter(fn ($item) => $item->platformKey() === $platform) : $catalog;
        if ($matches) {
            $items = $items->filter(fn ($item) => isset($matches[$item->id]));
            $reply = $say('Game yang cocok di katalog:', 'Matching games in the catalog:')."\n".$items->map(fn ($item) => $item->name.': '.implode(', ', array_unique($matches[$item->id])))->implode("\n");
        } else {
            $reply = $items->isEmpty() ? $say('Konsol ini belum ada di katalog publik.', 'This console is not listed in the public catalog.') : $say('Daftar game dari katalog admin:', 'Games listed by the team:')."\n".$items->map(fn ($item) => $item->name.': '.(count($item->games ?? []) ? implode(', ', array_slice($item->games, 0, 40)) : $say('Daftar game belum diisi pengelola.', 'No games have been listed by the team yet.')))->implode("\n");
            if (preg_match('/\b(?:ada|punya|have|carry|available)\b/', $text) && ! preg_match('/\b(?:apa|aja|saja|what|which|all)\b/', $text)) $reply .= "\n".$say('Jika judul yang kamu cari tidak tercantum, aku belum bisa memastikan game itu tersedia. Hubungi pengelola untuk mengeceknya.', 'If the title you want is not listed, I cannot confirm it is available. Please check with the team.');
        }
        $reply .= "\n".$say('Pilihan game mengikuti pembaruan katalog. Pilih konsol dan jadwal lewat reservasi.', 'Game selections follow the current catalog. Choose your console and time in the booking form.');
        return ['reply' => $reply, 'links' => [['label' => $say('Lihat konsol & game', 'Browse consoles & games'), 'url' => route('page-ke2')], ['label' => $say('Buat reservasi', 'Book a session'), 'url' => route('reservations.create')]], 'context' => ['intent' => 'games', 'platform' => $platform]];
    }
}
