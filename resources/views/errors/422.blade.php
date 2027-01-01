@extends('errors.layout')
@section('code','422')
@section('title','Data tidak dapat diproses')
@section('text')
{{ $exception->getMessage() && ! str_contains($exception->getMessage(), 'No query results') && $exception->getPrevious() === null ? $exception->getMessage().' ' : '' }}Periksa kembali isian Anda, lalu coba lagi.
@endsection
