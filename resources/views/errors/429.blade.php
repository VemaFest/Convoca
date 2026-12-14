{{-- Límite de peticiones por IP (portal público y login). --}}
@extends('errors::minimal')

@section('title', 'Demasiados intentos')
@section('code', '429')
@section('message', 'Demasiados intentos desde esta conexión. Esperá un momento y volvé a probar.')
