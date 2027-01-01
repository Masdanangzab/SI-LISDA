@extends('errors.layout')
@section('code','409')
@section('title','Data sudah berubah')
@section('text')
{{ $exception->getMessage() && ! str_contains($exception->getMessage(), 'No query results') && $exception->getPrevious() === null ? $exception->getMessage().' ' : '' }}Muat ulang halaman sebelumnya, lalu periksa keadaan terbaru sebelum mencoba lagi.
@endsection
