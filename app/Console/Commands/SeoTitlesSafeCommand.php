<?php

namespace App\Console\Commands;

use App\Models\JournalPost;
use App\Models\WeddingStory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Conservative nightly title fixer. Only: (1) fills blank seo_title,
 * (2) adds a unique detail to duplicate titles, (3) decodes literal HTML
 * entities stored in seo_title. Never rewrites an existing distinct title.
 * Rows are backed up to seo_titles_bak before any write. Over-length titles
 * are only reported.
 */
#[Signature('seo:titles-safe
    {--apply : Write changes (default is a dry run)}
    {--out= : Write a before/after CSV of proposed changes to this path}
    {--sample=0 : Print this many sample changes}
')]
#[Description('Safe nightly SEO title fixes: blanks, duplicates, stored HTML entities.')]
class SeoTitlesSafeCommand extends Command
{
    private const MAX = 70;

    /** Rows Donald chose to leave alone (approved 12-18). */
    private const SKIP = ['JournalPost#280'];

    public function handle(): int
    {
        $items = [];

        foreach ([WeddingStory::class => ['venue'], JournalPost::class => ['venues']] as $class => $with) {
            $class::query()->published()->with($with)->each(function (Model $m) use (&$items, $class): void {
                if (in_array(class_basename($class).'#'.$m->id, self::SKIP, true)) {
                    return;
                }
                $items[] = ['m' => $m, 'type' => class_basename($class), 'old' => trim((string) $m->seo_title)];
            });
        }

        $changes = [];

        // Pass 1: entities and blanks.
        foreach ($items as $i => $it) {
            $m = $it['m'];
            $cur = $it['old'];
            $reason = null;

            if ($cur !== '' && preg_match('/&(amp|#0?39|quot|lt|gt);/', $cur)) {
                $cur = html_entity_decode($cur, ENT_QUOTES | ENT_HTML5);
                $reason = 'entity';
            } elseif ($cur === '' || preg_match('/^<?unknown>?$/i', $cur)) {
                $cur = $this->build($m);
                $reason = 'blank';
            }

            $items[$i]['new'] = $cur;
            $items[$i]['reason'] = $reason;
        }

        // Pass 2: duplicates on the effective title (seo_title or title).
        $groups = [];
        foreach ($items as $i => $it) {
            $groups[Str::lower($it['new'] !== '' ? $it['new'] : (string) $it['m']->title)][] = $i;
        }
        foreach ($groups as $idxs) {
            if (count($idxs) < 2) {
                continue;
            }
            foreach ($idxs as $i) {
                $m = $items[$i]['m'];
                $base = $items[$i]['new'] !== '' ? $items[$i]['new'] : (string) $m->title;
                $own = trim((string) $m->title);
                $with = ($own !== '' && Str::lower($own) !== Str::lower($base) && count($groups[Str::lower($own)] ?? []) < 2 && mb_strlen($own) <= self::MAX)
                    ? $own
                    : $this->withDetail($m, $base);
                if ($with !== null) {
                    $items[$i]['new'] = $with;
                    $items[$i]['reason'] = 'duplicate';
                }
            }
        }

        $final = [];
        foreach ($items as $it) {
            $final[Str::lower($it['new'] !== '' ? $it['new'] : (string) $it['m']->title)][] = $it['type'].'#'.$it['m']->id;
        }
        $stillDup = array_filter($final, fn ($ids) => count($ids) > 1);

        $long = [];
        foreach ($items as $it) {
            $eff = $it['new'] !== '' ? $it['new'] : (string) $it['m']->title;
            if (mb_strlen($eff) > self::MAX) {
                $long[] = $it['type'].'#'.$it['m']->id.' '.mb_strlen($eff).' '.$eff;
            }
            $effOld = $it['old'] !== '' ? $it['old'] : (string) $it['m']->title;
            if ($it['reason'] !== null && $it['new'] !== $it['old'] && $it['new'] !== $effOld) {
                $changes[] = $it;
            }
        }

        $counts = collect($changes)->countBy('reason');
        $this->info(sprintf('Changes: %d (blank %d, duplicate %d, entity %d). Over %d chars (report only): %d.',
            count($changes), $counts['blank'] ?? 0, $counts['duplicate'] ?? 0, $counts['entity'] ?? 0, self::MAX, count($long)));

        $this->line('Duplicate groups remaining after fixes: '.count($stillDup));
        foreach ($stillDup as $t => $ids) {
            $this->line('  '.$t.' <- '.implode(', ', $ids));
        }

        if ($path = $this->option('out')) {
            $fh = fopen($path, 'w');
            fputcsv($fh, ['type', 'id', 'reason', 'before_effective', 'after']);
            foreach ($changes as $c) {
                fputcsv($fh, [$c['type'], $c['m']->id, $c['reason'], $c['old'] !== '' ? $c['old'] : '(blank) '.$c['m']->title, $c['new']]);
            }
            fclose($fh);
            file_put_contents($path.'.too-long.txt', implode("\n", $long)."\n");
        }

        foreach (array_slice($changes, 0, (int) $this->option('sample')) as $c) {
            $this->line(sprintf('%s#%d [%s] "%s" -> "%s"', $c['type'], $c['m']->id, $c['reason'], $c['old'] !== '' ? $c['old'] : '(blank) '.$c['m']->title, $c['new']));
        }

        if (! $this->option('apply') || $changes === []) {
            return self::SUCCESS;
        }

        if (! Schema::hasTable('seo_titles_bak')) {
            Schema::create('seo_titles_bak', function ($t): void {
                $t->id();
                $t->string('model');
                $t->unsignedBigInteger('row_id');
                $t->text('old_seo_title')->nullable();
                $t->text('new_seo_title');
                $t->string('reason');
                $t->timestamp('changed_at')->useCurrent();
            });
        }

        DB::transaction(function () use ($changes): void {
            foreach ($changes as $c) {
                DB::table('seo_titles_bak')->insert([
                    'model' => $c['type'], 'row_id' => $c['m']->id, 'old_seo_title' => $c['m']->seo_title,
                    'new_seo_title' => $c['new'], 'reason' => $c['reason'],
                ]);
                $c['m']->forceFill(['seo_title' => $c['new']])->saveQuietly();
            }
        });

        $this->info('Applied '.count($changes).' changes; originals in seo_titles_bak.');

        return self::SUCCESS;
    }

    private function details(Model $m, bool $withYear = true): array
    {
        $venue = $m instanceof WeddingStory ? $m->venue?->name : $m->venues->first()?->name;
        $venue = $venue ?: ($m instanceof WeddingStory ? $m->location_name : null);
        $year = $m->event_date;
        $year = $year ? (string) \Illuminate\Support\Carbon::parse($year)->year : null;

        $names = $m instanceof WeddingStory ? $m->client_names : null;
        $names = is_array($names) ? implode(' + ', array_filter($names)) : $names;

        return array_values(array_filter([
            $venue,
            $m instanceof WeddingStory ? $m->city : null,
            $names,
            $withYear ? $year : null,
        ], fn ($v) => is_string($v) && trim($v) !== ''));
    }

    private function build(Model $m): string
    {
        $title = trim((string) $m->title);
        if ($m instanceof JournalPost) {
            $listing = trim($m->listingTitle());
            if ($listing !== '') {
                return $listing;
            }
        }
        $detail = $this->details($m, false)[0] ?? null;
        if ($title === '') {
            return '';
        }
        if ($detail === null || Str::contains(Str::lower($title), Str::lower((string) $detail))) {
            return $title;
        }

        $built = $title.' at '.$detail;

        return mb_strlen($built) <= self::MAX ? $built : $title;
    }

    private function withDetail(Model $m, string $base): ?string
    {
        foreach ($this->details($m) as $d) {
            if (Str::contains(Str::lower($base), Str::lower((string) $d))) {
                continue;
            }
            $cand = $base.', '.$d;
            if (mb_strlen($cand) <= self::MAX) {
                return $cand;
            }
        }

        return null;
    }
}
