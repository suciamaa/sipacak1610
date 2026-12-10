<?php

namespace App\Services;

use App\Models\DetailProgress;
use App\Models\Penugasan;
use App\Models\ProgressHarian;

class LpdContentBuilder
{
    /**
     * Jendela ISHOMA [mulai, selesai] dalam menit sejak 00:00.
     * Kegiatan yang melewati jendela ini dipotong, dan baris ISHOMA selalu muncul.
     */
    private const LUNCH_START = 12 * 60;
    private const LUNCH_END = 13 * 60;

    /**
     * Timeline LPD dibangun dari jam masing-masing aktivitas pada setiap detail SLS.
     * Jam 12:00-13:00 merupakan jeda tetap harian, bukan durasi yang disimpan petugas.
     */
    public function build(ProgressHarian $progress, Penugasan $assignment): array
    {
        // Wilayah kerja yang dipakai untuk menyebut penguasa wilayah harus
        // berasal dari cakupan penugasan admin, bukan nama bebas dari input.
        $assignment->loadMissing([
            'kecamatan',
            'wilayahScopes.desaKelurahan',
            'wilayahScopes.sls',
            'wilayahScopes.subSls',
        ]);
        $details = $progress->details->values();
        $prepared = $details->map(fn (DetailProgress $detail) => $this->prepareDetail($detail, $assignment));
        $events = [];

        foreach ($prepared as $item) {
            $detail = $item['detail'];

            // Perjalanan dan koordinasi tetap diambil dari kolom yang diisi petugas.
            $this->appendEvent(
                $events, $item, 'perjalanan',
                $this->minutes($detail->perjalanan_jam_mulai),
                $this->minutes($detail->perjalanan_jam_selesai),
                $item['paragraph_1']
            );
            $coordinationItems = is_array($detail->koordinasi_rincian) ? $detail->koordinasi_rincian : [];
            if ($coordinationItems !== []) {
                $coordinationEventCount = 0;
                foreach ($coordinationItems as $coordination) {
                    if (!is_array($coordination)) continue;
                    $start = $this->minutes($coordination['jam_mulai'] ?? null);
                    $end = $this->minutes($coordination['jam_selesai'] ?? null);
                    if ($start === null || $end === null || $end <= $start) continue;
                    $leader = $this->leaderLabel(
                        trim((string) ($coordination['jabatan'] ?? $coordination['pihak'] ?? 'Penguasa Wilayah')),
                        $detail,
                        $assignment,
                        trim((string) $detail->desa),
                        $this->slsParts($detail)
                    );
                    $parts = [];
                    // Uraian dari pilihan centang dirangkai menjadi kalimat utuh,
                    // bukan label formulir seperti "Tujuan koordinasi:".
                    $sentenceStarts = [
                        'tujuan' => 'Koordinasi dilakukan untuk',
                        'informasi' => 'Dalam koordinasi tersebut, disampaikan',
                        'hasil' => 'Dari koordinasi tersebut, diperoleh hasil',
                        'kesepakatan' => 'Dalam koordinasi tersebut, disepakati bahwa',
                    ];
                    foreach (($coordination['jenis_uraian'] ?? []) as $type) {
                        $description = trim((string) ($coordination['uraian_' . $type] ?? ''));
                        if ($description === '') continue;
                        $description = rtrim($description, " \t\n\r\0\x0B.,;:");
                        $prefix = $sentenceStarts[$type] ?? 'Dalam koordinasi tersebut';
                        $parts[] = $prefix . ' ' . lcfirst($description) . '.';
                    }
                    // Pembacaan data koordinasi lama.
                    if ($parts === [] && !empty($coordination['uraian'])) {
                        $legacy = trim((string) $coordination['uraian']);
                        $parts[] = rtrim($legacy, " \t\n\r\0\x0B") . (preg_match('/[.!?]$/u', $legacy) ? '' : '.');
                    }
                    $narrative = 'Menemui ' . $leader . ' untuk melakukan koordinasi.';
                    if ($parts !== []) $narrative .= ' ' . implode(' ', $parts);
                    $events[] = $this->event($item, $start, $end, rtrim($narrative, ' .') . '.', false);
                    $coordinationEventCount++;
                }
                // Beberapa JSON historis hanya menyimpan pihak/uraian tanpa waktu per item.
                // Gunakan kolom koordinasi lama sebagai fallback agar timeline historis tetap terbaca.
                if ($coordinationEventCount === 0) {
                    $this->appendEvent($events, $item, 'koordinasi', $this->minutes($detail->koordinasi_jam_mulai), $this->minutes($detail->koordinasi_jam_selesai), $item['paragraph_2']);
                }
            } else {
                $this->appendEvent(
                    $events, $item, 'koordinasi',
                    $this->minutes($detail->koordinasi_jam_mulai),
                    $this->minutes($detail->koordinasi_jam_selesai),
                    $item['paragraph_2']
                );
            }

            // Versi form terbaru menyimpan setiap jenis kegiatan beserta jamnya
            // di JSON kegiatan_rincian. Jangan gabungkan seluruh jenis kegiatan
            // menjadi satu baris/rentang waktu.
            $activityItems = collect($detail->kegiatan_rincian ?? [])
                ->filter(function ($row) {
                    if (!is_array($row)) {
                        return false;
                    }
                    $start = $this->minutes($row['jam_mulai'] ?? null);
                    $end = $this->minutes($row['jam_selesai'] ?? null);
                    return $start !== null && $end !== null && $end > $start;
                })
                ->values();

            if ($activityItems->isEmpty()) {
                $start = $this->minutes($detail->kegiatan_jam_mulai ?: $detail->jam_mulai);
                $end = $this->minutes($detail->kegiatan_jam_selesai ?: $detail->jam_selesai);
                $text = trim((string) ($detail->kegiatan_uraian ?: $item['activity_narrative']));
                if ($text === '') {
                    $text = 'Melaksanakan kegiatan lapangan.';
                }
                if ($start !== null && $end !== null && $end > $start) {
                    $activityEvent = $this->event($item, $start, $end, $text, true);
                    $activityEvent['output_suffix'] = $this->respondentOutput($detail, $assignment, $item['activity_name']);
                    $events[] = $activityEvent;
                }
                continue;
            }

            $lastIndex = $activityItems->count() - 1;
            foreach ($activityItems as $activityIndex => $activity) {
                $start = $this->minutes($activity['jam_mulai'] ?? null);
                $end = $this->minutes($activity['jam_selesai'] ?? null);
                if ($start === null || $end === null || $end <= $start) {
                    continue;
                }

                $textParts = [];
                $types = is_array($activity['jenis'] ?? null) ? $activity['jenis'] : [];
                if ($types === [] && !empty($activity['uraian'])) $types = ['legacy'];
                if (in_array('pemutakhiran', $types, true) && !empty($activity['uraian_pemutakhiran'])) $textParts[] = trim((string) $activity['uraian_pemutakhiran']);
                if (in_array('pendataan', $types, true) && !empty($activity['uraian_pendataan'])) $textParts[] = trim((string) $activity['uraian_pendataan']);
                // Legacy JSON stored a single uraian field.
                $text = $textParts !== [] ? implode(' ', $textParts) : trim((string) ($activity['uraian'] ?? ''));
                if ($text === '') $text = trim((string) ($activity['nama'] ?? $activity['jenis'] ?? 'Melaksanakan kegiatan lapangan.'));

                // Output ditambahkan hanya pada kegiatan terakhir dari detail/SLS
                // yang bersangkutan, bukan kegiatan terakhir seluruh dokumen.
                $output = $activityIndex === $lastIndex
                    ? $this->respondentOutput($detail, $assignment, $item['activity_name'])
                    : '';

                $activityEvent = $this->event($item, $start, $end, $text, true);
                $activityEvent['output_suffix'] = $output;
                $events[] = $activityEvent;
            }
        }

        // Urutkan seluruh kegiatan berdasarkan waktu mulai sebenarnya.
        // Untuk waktu mulai yang sama, urutan input petugas tetap dipertahankan.
        foreach ($events as $index => &$event) {
            $event['_order'] = $index;
        }
        unset($event);
        usort($events, fn ($a, $b) =>
            ($a['start'] <=> $b['start'])
            ?: ($a['end'] <=> $b['end'])
            ?: ($a['_order'] <=> $b['_order'])
        );

        // ISHOMA adalah jeda tetap harian dan wajib muncul satu kali pada setiap LPD,
        // termasuk ketika tidak ada aktivitas yang bersinggungan dengan pukul 12:00-13:00.
        // Seluruh event tetap dipertahankan dan diurutkan berdasarkan waktu mulai.
        $showLunch = true;

        $timeline = [];
        $lunchInserted = false;
        foreach ($events as $event) {
            $segments = [];

            if (!$showLunch || $event['end'] <= self::LUNCH_START || $event['start'] >= self::LUNCH_END) {
                $segments[] = [$event['start'], $event['end']];
            } else {
                if ($event['start'] < self::LUNCH_START) {
                    $segments[] = [$event['start'], self::LUNCH_START];
                }
                if ($event['end'] > self::LUNCH_END) {
                    $segments[] = [self::LUNCH_END, $event['end']];
                }
            }

            foreach ($segments as [$segmentStart, $segmentEnd]) {
                if ($segmentEnd <= $segmentStart) {
                    continue;
                }

                if ($showLunch && !$lunchInserted && $segmentStart >= self::LUNCH_END) {
                    $this->pushLunch($timeline);
                    $lunchInserted = true;
                }

                $timeline[] = [
                    'type' => 'activity',
                    'time' => $this->time($segmentStart) . ' - ' . $this->time($segmentEnd),
                    'location' => $event['item']['location'],
                    'narrative' => $event['narrative'] . (
                        !empty($event['output_suffix']) && $segmentEnd === $event['end']
                            ? ' ' . $event['output_suffix']
                            : ''
                    ),
                    'problems' => '',
                    'solution' => '',
                    'detail' => $event['item']['detail'],
                ];
            }
        }

        if ($showLunch && !$lunchInserted) {
            // Jika semua aktivitas berakhir pada/selama jam istirahat, letakkan
            // ISHOMA setelah aktivitas sebelum tengah hari.
            $insertAt = count($timeline);
            foreach ($timeline as $i => $row) {
                if ($this->minutes(explode(' - ', $row['time'])[0] ?? null) >= self::LUNCH_END) {
                    $insertAt = $i;
                    break;
                }
            }
            array_splice($timeline, $insertAt, 0, [[
                'type' => 'ishoma',
                'time' => '12:00 - 13:00',
                'location' => '',
                'narrative' => 'ISHOMA',
                'problems' => '',
                'solution' => '',
                'detail' => null,
            ]]);
        }

        // Permasalahan dan solusi tetap dicantumkan satu kali pada tabel harian.
        $problemParts = $prepared->pluck('problems')->map(function ($value) {
            $value = preg_replace('/^Permasalahan yang dihadapi yaitu\s*/iu', '', trim((string) $value));
            return rtrim(trim((string) $value), " \t\n\r.");
        })->filter()->unique()->values()->all();
        $solutions = $prepared->pluck('solution')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();

        foreach ($timeline as &$entry) {
            if (($entry['type'] ?? '') !== 'activity') {
                continue;
            }
            $entry['problems'] = $problemParts
                ? $this->joinNatural($problemParts) . '.'
                : '';
            $entry['solution'] = implode("\n", $solutions);
            break;
        }
        unset($entry);

        // Hilangkan metadata pengurutan internal.
        return array_values($timeline);
    }

    private function respondentOutput(DetailProgress $detail, Penugasan $assignment, string $activityName): string
    {
        if ($assignment->role === 'PPL') {
            $outputs = is_array($detail->output_rincian) ? $detail->output_rincian : [];
            $legacyText = trim((string) ($detail->output_uraian ?? ''));
            $isNewPemutakhiran = array_key_exists('pemutakhiran', $outputs);
            $hasPemutakhiran = $isNewPemutakhiran || array_key_exists('listing', $outputs)
                || preg_match('/pemutakhiran\s*:/iu', $legacyText) === 1;
            $hasPendataan = array_key_exists('pendataan', $outputs)
                || preg_match('/pendataan\s*:/iu', $legacyText) === 1;
            $parts = [];
            if ($hasPemutakhiran) {
                $count = (int) ($outputs['pemutakhiran'] ?? $outputs['listing'] ?? $this->legacyOutputCount($legacyText, 'pemutakhiran'));
                if ($isNewPemutakhiran) {
                    $status = $outputs['status_pemutakhiran'] ?? null;
                    $parts[] = "Dari kegiatan pemutakhiran, diperoleh jumlah rumah tangga yang ditemui sebanyak {$count} rumah tangga.";
                    if ($status === 'Sudah') {
                        $parts[] = 'Pemutakhiran pada SLS tersebut telah selesai dilakukan.';
                    } elseif ($status === 'Belum') {
                        $parts[] = 'Pemutakhiran pada SLS tersebut belum selesai dilakukan.';
                    }
                } else {
                    // LPD historis: listing lama tetap memakai satuan SLS/BS, bukan Rumah Tangga.
                    $unit = ($detail->jenis_data_wilayah ?? 'sls') === 'blok_sensus' ? 'BS' : 'SLS';
                    $parts[] = "Dari kegiatan pemutakhiran, diperoleh jumlah pemutakhiran sebanyak {$count} {$unit}.";
                }
            }
            if ($hasPendataan) {
                $count = (int) ($outputs['pendataan'] ?? $this->legacyOutputCount($legacyText, 'pendataan'));
                $parts[] = "Dari kegiatan pendataan diperoleh jumlah responden yang sudah didata sebanyak {$count} responden.";
            }
            return implode(' ', $parts);
        }

        $outputs = is_array($detail->output_rincian) ? $detail->output_rincian : [];
        $legacyText = trim((string) ($detail->output_uraian ?? ''));

        // PML dan Supervisor memiliki dua output dengan satuan berbeda.
        // Hanya tampilkan jenis output yang benar-benar dipilih/disimpan.
        $hasStructuredOutputs = $outputs !== [];
        $hasPendampingan = $hasStructuredOutputs
            ? array_key_exists('pendampingan', $outputs)
            : ($detail->jumlah_responden_diawasi !== null
                || preg_match('/pendampingan(?:\\s+pendataan\\s+responden)?\\s*:/iu', $legacyText) === 1);
        $hasPemeriksaan = $hasStructuredOutputs
            ? array_key_exists('pemeriksaan', $outputs)
            : ($detail->jumlah_dokumen_diperiksa !== null
                || preg_match('/pemeriksaan\\s+dokumen\\s*:/iu', $legacyText) === 1);

        $parts = [];
        if ($hasPendampingan) {
            $count = array_key_exists('pendampingan', $outputs)
                ? (int) $outputs['pendampingan']
                : (preg_match('/pendampingan(?:\\s+pendataan\\s+responden)?\\s*:\\s*(\\d+)/iu', $legacyText, $m) === 1
                    ? (int) $m[1]
                    : (int) $detail->jumlah_responden_diawasi);
            $unit = ($detail->jenis_data_wilayah ?? 'sls') === 'blok_sensus' ? 'BS' : 'SLS';
            $parts[] = "jumlah {$unit} yang didampingi dalam pendataan responden sebanyak {$count}";
        }

        if ($hasPemeriksaan) {
            $count = array_key_exists('pemeriksaan', $outputs)
                ? (int) $outputs['pemeriksaan']
                : (preg_match('/pemeriksaan\\s+dokumen\\s*:\\s*(\\d+)/iu', $legacyText, $m) === 1
                    ? (int) $m[1]
                    : (int) $detail->jumlah_dokumen_diperiksa);
            $parts[] = "jumlah responden yang dokumennya diperiksa sebanyak {$count}";
        }

        if ($parts === []) {
            return '';
        }

        return "Dari kegiatan {$activityName}, dihasilkan output " . implode(' dan ', $parts) . '.';

    }

    /** Mengambil jumlah dari format output lama untuk kompatibilitas data historis. */
    private function legacyOutputCount(string $outputText, string $label): int
    {
        $patterns = [
            'pemutakhiran' => '/pemutakhiran\\s*:\\s*(\\d+)/iu',
            'pendataan' => '/pendataan\\s*:\\s*(\\d+)/iu',
            'pendampingan' => '/pendampingan(?:\\s+pendataan\\s+responden)?\\s*:\\s*(\\d+)/iu',
            'pemeriksaan' => '/pemeriksaan\\s+dokumen\\s*:\\s*(\\d+)/iu',
        ];
        $pattern = $patterns[$label] ?? null;

        return $pattern !== null && preg_match($pattern, $outputText, $matches) === 1
            ? (int) $matches[1]
            : 0;
    }


    private function appendEvent(array &$events, array $item, string $type, ?int $start, ?int $end, string $narrative): void
    {
        if ($start === null || $end === null || $end <= $start || trim($narrative) === '') return;
        $events[] = $this->event($item, $start, $end, $narrative, true);
    }

    private function event(array $item, int $start, int $end, string $narrative, bool $issues): array
    {
        return ['item' => $item, 'start' => $start, 'end' => $end, 'narrative' => trim($narrative), 'issues' => $issues];
    }

    private function pushLunch(array &$timeline): void
    {
        $timeline[] = [
            'type' => 'ishoma',
            'time' => '12:00 - 13:00',
            'location' => '',
            'narrative' => 'ISHOMA',
            'problems' => '',
            'solution' => '',
            'detail' => null,
        ];
    }

    private function prepareDetail(DetailProgress $detail, Penugasan $assignment): array
    {
        $assignedArea = $this->assignedArea($detail, $assignment);
        $village = $assignedArea['village'] !== '' ? $assignedArea['village'] : trim((string) $detail->desa);
        $villageType = ($detail->jenis_wilayah ?? 'desa') === 'kelurahan' ? 'Kelurahan' : 'Desa';
        $slsParts = $this->slsParts($detail);
        if ($assignedArea['sls'] !== '') {
            $slsParts['sls'] = $assignedArea['sls'];
        }
        $isBlock = ($detail->jenis_data_wilayah ?? 'sls') === 'blok_sensus';

        $location = $villageType . ' ' . $village;
        if ($slsParts['sls'] !== '' && !$isBlock) {
            $location .= ', SLS ' . $slsParts['sls'];
        }

        if ($slsParts['sub'] !== '') {
            $location .= ', sub SLS ' . $slsParts['sub'];
        }

        if ($isBlock) {
            $block = trim((string) ($detail->blok_sensus ?: $detail->sls));
            if ($block !== '') {
                $location .= ', Blok Sensus ' . $block;
            }
        }

        $activityName = trim((string) $assignment->kegiatan?->nama_kegiatan);
        $activityName = $activityName !== '' ? $activityName : 'kegiatan lapangan';
        $district = trim((string) $assignment->kecamatan?->nama_kecamatan);

        $paragraph1 = "Melaksanakan perjalanan kegiatan menuju {$location} dalam rangka pelaksanaan kegiatan {$activityName} di Kecamatan {$district}, Kabupaten OGAN ILIR.";

        $leaders = [];
        $activities = [];

        foreach ($detail->uraian as $selected) {
            $name = trim((string) ($selected->master?->nama_uraian ?? ''));
            if ($name === '') {
                continue;
            }

            $type = $selected->master?->tipe_uraian ?? 'aktivitas';
            if ($type === 'penguasa_wilayah') {
                $leaders[] = $this->leaderLabel($name, $detail, $assignment, $village, $slsParts);
                continue;
            }

            $activities[] = [
                'name' => $name,
                'other' => $selected->keterangan_lainnya,
            ];
        }

        $sentences = [];
        if ($leaders !== []) {
            $sentences[] = 'Kegiatan diawali dengan menemui ' . $this->joinNatural($leaders)
                . ' untuk melakukan koordinasi dan memperoleh informasi terkait kondisi wilayah serta keberadaan pelaku usaha yang menjadi sasaran pendataan.';
        }
        if ($activities !== []) {
            $activityNarrative = $this->activityNarrative($activities);
            if ($activityNarrative !== '') {
                $sentences[] = $activityNarrative;
            }
        }
        $paragraph2 = implode(' ', $sentences);

        $paragraph3 = $this->resultParagraph($detail, $assignment, $activityName, $location);

        $clean = static fn ($value): string => rtrim(trim((string) $value), " \t\n\r.");
        $travelDescription = $clean($detail->perjalanan_uraian);
        $coordinationItems = is_array($detail->koordinasi_rincian) ? $detail->koordinasi_rincian : [];
        $coordinationDescription = $clean($coordinationItems ? implode(' ', array_map(function ($coord) {
            $leader = trim((string) ($coord['jabatan'] ?? $coord['pihak'] ?? 'pihak terkait'));
            $parts = ['Menemui ' . $leader . ' untuk melakukan koordinasi.'];
            $sentenceStarts = [
                'tujuan' => 'Koordinasi dilakukan untuk',
                'informasi' => 'Dalam koordinasi tersebut, disampaikan',
                'hasil' => 'Dari koordinasi tersebut, diperoleh hasil',
                'kesepakatan' => 'Dalam koordinasi tersebut, disepakati bahwa',
            ];
            foreach (($coord['jenis_uraian'] ?? []) as $type) {
                $description = trim((string) ($coord['uraian_' . $type] ?? ''));
                if ($description === '') continue;
                $description = rtrim($description, " \t\n\r\0\x0B.,;:");
                $prefix = $sentenceStarts[$type] ?? 'Dalam koordinasi tersebut';
                $parts[] = $prefix . ' ' . lcfirst($description) . '.';
            }
            return implode(' ', $parts);
        }, $coordinationItems)) : $detail->koordinasi_uraian);
        $activityDescription = $clean($detail->kegiatan_uraian);

        $paragraph1 = $travelDescription !== ''
            ? $travelDescription
            : "Melakukan perjalanan menuju wilayah penugasan {$location}, Kecamatan {$district}, Kabupaten Ogan Ilir.";

        $paragraph2 = $coordinationDescription;

        $paragraph3 = $this->resultParagraph($detail, $assignment, $activityName, $location);
        $activityNarrative = $this->activityNarrative($activities);
        $problems = [];
        foreach ($detail->permasalahan as $selected) {
            $name = trim((string) ($selected->master?->nama_permasalahan ?? ''));
            if ($name === '') {
                continue;
            }

            if (str_contains(mb_strtolower($name), 'lainnya')) {
                $description = trim((string) ($selected->keterangan_lainnya ?? ''));
                if ($description !== '') {
                    $problems[] = $description;
                }
                continue;
            }

            $problemLabel = preg_replace('/\\bfasih\\b/i', 'FASIH', $name);
            $problemLabel = preg_replace('/\\bbku\\b/i', 'BKU', $problemLabel);
            $problems[] = trim($problemLabel);
        }

        $problemText = $problems !== []
            ? $this->joinNatural($problems) . '.'
            : '';
        $freeProblem = trim((string) $detail->permasalahan_uraian);
        if ($freeProblem !== '') {
            $freeProblem = preg_replace('/^Permasalahan yang dihadapi yaitu\s*/iu', '', $freeProblem);
            $problemText = rtrim($freeProblem, " \t\n\r.") . (trim($freeProblem) !== '' ? '.' : '');
        }

        $start = $this->minutes($detail->jam_mulai);
        $end = $this->minutes($detail->jam_selesai);

        return [
            'detail' => $detail,
            'location' => $location,
            'activity_name' => $activityName,
            'start' => $start,
            'end' => $end,
            'raw_time' => trim((string) $detail->jam_mulai) . ' - ' . trim((string) $detail->jam_selesai),
            'paragraph_1' => $paragraph1,
            'paragraph_2' => $paragraph2,
            'paragraph_3' => $paragraph3,
            'activity_description' => $activityDescription !== '' ? $activityDescription : $activityNarrative,
            'activity_narrative' => $activityNarrative,
            'problems' => $problemText,
            'solution' => trim((string) $detail->pemecahan_masalah),
        ];
    }

    private function resultParagraph(
        DetailProgress $detail,
        Penugasan $assignment,
        string $activityName,
        string $location
    ): string {
        return $this->respondentOutput($detail, $assignment, $activityName);
    }

    private function hasDataActivity(DetailProgress $detail): bool
    {
        foreach ($detail->uraian as $selected) {
            $name = mb_strtolower(trim((string) ($selected->master?->nama_uraian ?? '')));
            if (
                str_contains($name, 'penelusuran')
                || str_contains($name, 'menelusuri')
                || str_contains($name, 'pendataan')
                || str_contains($name, 'penyisiran')
            ) {
                return true;
            }
        }

        return false;
    }

    private function slsParts(DetailProgress $detail): array
    {
        $sls = trim((string) ($detail->masterSls?->nmsls ?? ''));
        $sub = trim((string) ($detail->masterSubSls?->nmsubsls ?? ''));

        $stored = trim((string) $detail->sls);
        if ($sls === '' && $stored !== '') {
            $pieces = preg_split('/\s*\/\s*/', $stored, 2);
            $sls = trim((string) ($pieces[0] ?? ''));
            if ($sub === '' && isset($pieces[1])) {
                $sub = trim((string) $pieces[1]);
            }
        }

        return ['sls' => $sls, 'sub' => $sub];
    }

    /**
     * Ambil nama wilayah dari scope yang benar-benar di-assign admin.
     * Data detail hanya menjadi fallback untuk penugasan lama yang belum
     * mempunyai baris penugasan_wilayah.
     */
    private function assignedArea(DetailProgress $detail, Penugasan $assignment): array
    {
        $scopes = $assignment->wilayahScopes ?? collect();
        $village = '';
        $sls = '';

        $villageId = (int) ($detail->desa_kelurahan_id ?? 0);
        $slsId = (int) ($detail->sls_id ?? 0);

        if ($villageId > 0) {
            $scope = $scopes->first(fn ($row) => (int) $row->desa_kelurahan_id === $villageId);
            $village = trim((string) ($scope?->desaKelurahan?->nama_wilayah ?? ''));
        }

        if ($slsId > 0) {
            $scope = $scopes->first(fn ($row) => (int) $row->sls_id === $slsId);
            $sls = trim((string) ($scope?->sls?->nmsls ?? ''));
        }

        // Untuk scope level desa/kelurahan, detail masih harus cocok dengan desa
        // yang ditugaskan. Untuk data lama, relasi master detail menjadi fallback.
        if ($village === '') {
            $village = trim((string) ($detail->desaKelurahan?->nama_wilayah ?? $detail->desa));
        }
        if ($sls === '') {
            $sls = trim((string) ($detail->masterSls?->nmsls ?? ''));
        }

        return ['village' => $village, 'sls' => $sls];
    }

    private function leaderLabel(
        string $name,
        DetailProgress $detail,
        Penugasan $assignment,
        string $village,
        array $slsParts
    ): string {
        $normalized = mb_strtolower(trim($name));
        $district = trim((string) $assignment->kecamatan?->nama_kecamatan);
        $sls = trim((string) ($slsParts['sls'] ?? ''));

        if (str_contains($normalized, 'camat')) {
            return 'Camat Kecamatan ' . $district;
        }
        if (str_contains($normalized, 'kepala desa')) {
            return 'Kepala Desa ' . $village;
        }
        if (str_contains($normalized, 'lurah')) {
            return 'Lurah ' . $village;
        }
        if (str_contains($normalized, 'ketua sls')) {
            return 'Ketua SLS' . ($sls !== '' ? ' ' . $sls : '');
        }

        return $name;
    }

    /**
     * Ubah pilihan uraian pada form menjadi narasi laporan seperti format
     * LPD acuan. Uraian khusus/lainnya tetap memakai keterangan yang diinput
     * petugas agar tidak mengarang kegiatan yang tidak dipilih.
     */
    private function activityNarrative(array $activities): string
    {
        $hasPenelusuran = false;
        $hasKonfirmasi = false;
        $hasPendataan = false;
        $custom = [];
        $customSeen = [];

        foreach ($activities as $activity) {
            $name = trim((string) ($activity['name'] ?? ''));
            $other = trim((string) ($activity['other'] ?? ''));
            $normalized = mb_strtolower($name);

            if (str_contains($normalized, 'penelusuran wilayah')) {
                $hasPenelusuran = true;
            } elseif (str_contains($normalized, 'konfirmasi ulang data')) {
                $hasKonfirmasi = true;
            } elseif (str_contains($normalized, 'pendataan lengkap')) {
                $hasPendataan = true;
            } else {
                $text = str_contains($normalized, 'lainnya') && $other !== '' ? $other : $name;
                if ($text !== '') {
                    $sentence = rtrim(preg_replace('/\s+/u', ' ', $text) ?? $text, '. ') . '.';
                    $key = mb_strtolower($sentence);
                    if (!isset($customSeen[$key])) {
                        $customSeen[$key] = true;
                        $custom[] = $sentence;
                    }
                }
            }
        }

        $known = [];
        if ($hasPenelusuran) {
            $known[] = 'Selanjutnya dilakukan penyisiran wilayah untuk menemukan keluarga atau usaha yang terlewat';
        }
        if ($hasKonfirmasi) {
            $known[] = $hasPenelusuran
                ? 'konfirmasi ulang data SE2026'
                : 'Selanjutnya dilakukan konfirmasi ulang data SE2026';
        }
        if ($hasPendataan) {
            $known[] = ($hasPenelusuran || $hasKonfirmasi)
                ? 'sekaligus melaksanakan pendataan lengkap SE2026 untuk keluarga, BKU, dan usaha dalam keluarga'
                : 'Selanjutnya dilaksanakan pendataan lengkap SE2026 untuk keluarga, BKU, dan usaha dalam keluarga';
        }

        $narrative = '';
        if ($known !== []) {
            $narrative = implode(', ', $known);
            $narrative = preg_replace('/, sekaligus /', ' sekaligus ', $narrative) ?? $narrative;
            $narrative = rtrim($narrative, '. ') . '.';
        }

        if ($custom !== []) {
            $narrative .= ($narrative !== '' ? ' ' : '') . implode(' ', $custom);
        }

        return trim($narrative);
    }

    private function activityRow(array $item, string $time, string $narrative, bool $includeIssues): array
    {
        return [
            'type' => 'activity',
            'time' => $time,
            'location' => $item['location'],
            'narrative' => $narrative,
            'problems' => $includeIssues ? $item['problems'] : '',
            'solution' => $includeIssues ? $item['solution'] : '',
            'detail' => $item['detail'],
        ];
    }

    private function pushBreak(array &$timeline, array &$inserted, int $index): void
    {
        if (isset($inserted[$index]) || !isset(self::BREAKS[$index])) {
            return;
        }

        [$breakStart, $breakEnd] = self::BREAKS[$index];
        $timeline[] = [
            'type' => 'ishoma',
            'time' => $this->time($breakStart) . ' - ' . $this->time($breakEnd),
            'location' => '',
            'narrative' => 'ISHOMA',
            'problems' => '-',
            'solution' => '-',
            'detail' => null,
        ];
        $inserted[$index] = true;
    }

    private function joinParagraphs(array $paragraphs): string
    {
        return implode(' ', array_values(array_filter(
            array_map(fn ($paragraph) => trim((string) $paragraph), $paragraphs),
            fn ($paragraph) => $paragraph !== ''
        )));
    }

    private function joinNatural(array $items): string
    {
        $items = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $items
        )));

        if (count($items) < 2) {
            return $items[0] ?? '';
        }
        if (count($items) === 2) {
            return $items[0] . ' dan ' . $items[1];
        }

        $last = array_pop($items);
        return implode(', ', $items) . ', dan ' . $last;
    }

    private function minutes($value): ?int
    {
        if (!$value) {
            return null;
        }

        $time = substr((string) $value, 0, 5);
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $matches)) {
            return null;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }

    private function time(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
