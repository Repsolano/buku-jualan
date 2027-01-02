@extends('layout', ['halaman' => 'expenses', 'data' => [
    'rows' => $rows->items(), 'prev' => $rows->previousPageUrl(), 'next' => $rows->nextPageUrl(),
]])