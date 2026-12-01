@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('title', 'Não foi possível abrir')
@section('message', 'Não conseguimos abrir esta página. Volte ao início e tente de novo.')
