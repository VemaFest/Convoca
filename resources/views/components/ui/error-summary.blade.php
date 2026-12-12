@php
    $campos = collect($errors->keys());
@endphp
@if ($campos->isNotEmpty())
    <div class="alert alert-danger mb-4" role="alert">
        <div>
            <p class="font-semibold">Revisá {{ $campos->count() }} {{ $campos->count() === 1 ? 'campo' : 'campos' }}</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($campos as $campo)
                    <li><a href="#{{ $campo }}">{{ $errors->first($campo) }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
