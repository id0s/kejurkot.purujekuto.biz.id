<?php

namespace App\Libraries;

use App\Models\AtletModel;
use Config\Database;

class PublicLandingData
{
    public function forChampionship(?int $id): array
    {
        if (!$id) {
            return ['sports' => [], 'events' => [], 'athletes' => []];
        }

        $db = Database::connect();
        $sports = [];
        if ($db->tableExists('cabor')) {
            foreach ($db->table('cabor')->select('id, nama')->orderBy('nama')->get()->getResultArray() as $sport) {
                $sports[(int) $sport['id']] = $sport['nama'];
            }
        }

        $eventSportColumn = $db->fieldExists('cabor_id', 'event') ? 'e.cabor_id' : null;
        $numberSportColumn = $db->fieldExists('cabor_id', 'nomor_lomba') ? 'nl.cabor_id' : null;
        $builder = $db->table('event e')
            ->select('e.id, e.nomor_acara, e.nama_acara, e.babak, e.jadwal_hari, e.jadwal_waktu, e.status, ku.nama as kategori')
            ->join('kelompok_umur ku', 'ku.id = e.kelompok_umur_id', 'left')
            ->where('e.kejuaraan_id', $id)->orderBy('e.nomor_acara')->orderBy('e.id');
        if ($numberSportColumn) {
            $builder->join('nomor_lomba nl', 'nl.id = e.nomor_lomba_id', 'left')
                ->select($numberSportColumn . ' as nomor_cabor_id');
        }
        if ($eventSportColumn) {
            $builder->select($eventSportColumn . ' as event_cabor_id');
        }

        $events = [];
        foreach ($builder->get()->getResultArray() as $row) {
            $eventId = (int) $row['id'];
            $row['sport'] = (int) (($row['event_cabor_id'] ?? 0) ?: ($row['nomor_cabor_id'] ?? 0));
            $row['results'] = [];
            $row['lastResult'] = '';
            unset($row['event_cabor_id'], $row['nomor_cabor_id']);
            $events[$eventId] = $row;
        }

        $athletes = [];
        $eventSports = [];
        foreach ((new AtletModel())->getAtletWithEvents($id) as $row) {
            $sportId = (int) ($row['cabor_id'] ?? 0);
            $athlete = [
                'name' => $row['nama'],
                'bib' => $row['no_dada'],
                'school' => $row['nama_sekolah'],
                'schoolId' => (int) $row['sekolah_id'],
                'sport' => $sportId,
                'entries' => [],
            ];
            foreach ($row['events'] as $entry) {
                $eventId = (int) $entry['event_id'];
                if (!isset($events[$eventId])) {
                    continue;
                }
                if (isset($sports[$sportId])) {
                    $eventSports[$eventId][$sportId] = true;
                }
                $participation = ['event' => $eventId, 'heat' => $entry['heat'], 'lane' => $entry['lane'], 'mark' => $entry['prestasi']];
                $athlete['entries'][] = $participation;
                if ($entry['prestasi'] !== null && $entry['prestasi'] !== '') {
                    $events[$eventId]['results'][] = [
                        'name' => $athlete['name'],
                        'school' => $athlete['school'],
                        'schoolId' => $athlete['schoolId'],
                        'mark' => $entry['prestasi'],
                        'rank' => (int) $entry['peringkat'],
                        'medal' => $entry['status_prestasi'] === 'Valid' ? $entry['medali'] : null,
                    ];
                }
            }
            $athletes[] = $athlete;
        }

        $timestamps = $db->table('hasil h')->select('pe.event_id')->selectMax('h.updated_at', 'last_result')
            ->join('peserta_event pe', 'pe.id = h.peserta_event_id')
            ->join('event e', 'e.id = pe.event_id')->where('e.kejuaraan_id', $id)
            ->groupBy('pe.event_id')->get()->getResultArray();
        foreach ($timestamps as $timestamp) {
            if (isset($events[$timestamp['event_id']])) {
                $events[$timestamp['event_id']]['lastResult'] = $timestamp['last_result'] ?? '';
            }
        }

        $usedSports = [];
        $athletics = array_search('atletik', array_map('strtolower', $sports), true);
        foreach ($events as $eventId => &$event) {
            if (!isset($sports[$event['sport']])) {
                $inferred = array_keys($eventSports[$eventId] ?? []);
                $event['sport'] = count($inferred) === 1 ? $inferred[0] : 0;
                // A legacy championship with a single active sport can label its older events.
                if (!$event['sport'] && count($sports) === 1 && $athletics !== false) {
                    $event['sport'] = $athletics;
                }
            }
            $usedSports[$event['sport']] = true;
        }
        unset($event);
        foreach ($athletes as $athlete) {
            $usedSports[$athlete['sport']] = true;
        }

        return [
            'sports' => array_intersect_key($sports, $usedSports),
            'events' => array_values($events),
            'athletes' => $athletes,
        ];
    }
}
