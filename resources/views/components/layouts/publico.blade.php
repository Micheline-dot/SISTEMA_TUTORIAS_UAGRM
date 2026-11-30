{{-- Páginas públicas sin Livewire (p. ej. verificar certificado): mismo diseño que el login. --}}
@props(['titulo' => null])
@include('layouts.auth', ['slot' => $slot])
