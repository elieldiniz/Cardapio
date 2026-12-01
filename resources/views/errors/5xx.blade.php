@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('title', 'Algo deu errado')
@section('message', 'Tivemos um problema do nosso lado. Tente de novo em alguns minutos.')
