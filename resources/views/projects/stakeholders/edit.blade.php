@extends('layouts.app')

@section('title', 'Editar interesado · '.$project->name.' | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Editar interesado</h1>
        </div>

        @error('initiation')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @include('projects.stakeholders._form', ['action' => route('projects.stakeholders.update', [$project, $stakeholder])])
    </div>
@endsection
