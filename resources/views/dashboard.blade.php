@extends('layout', ['halaman' => 'dashboard', 'data' => [
    'reports' => $reports->map(fn ($r) => ['id' => $r->id, 'mulai' => $r->mulai, 'selesai' => $r->selesai]),
    'report' => $report ? ['mulai' => $report->mulai, 'selesai' => $report->selesai] : null,
    'hasil' => $hasil,
    'proposals' => $proposals,
    'siap' => $siapDiterapkan,
]])