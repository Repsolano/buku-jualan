@extends('layout', ['halaman' => 'sales', 'data' => [
    'rows' => $rows->items(), 'prev' => $rows->previousPageUrl(), 'next' => $rows->nextPageUrl(),
    'edit' => $edit, 'cari' => $cari,
]])