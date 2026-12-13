{{-- El envío entero supera `post_max_size`: PHP lo descarta antes de que llegue a ningún formulario. --}}
@extends('errors::minimal')

@section('title', 'Archivo muy grande')
@section('code', '413')
@section('message', 'El archivo es muy grande para este servidor. Volvé atrás y elegí uno más liviano.')
