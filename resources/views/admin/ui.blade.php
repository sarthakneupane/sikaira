@extends('layouts.admin')

@section('title', 'UI components')
@section('description', 'Live reference for the component library. Available locally only.')

@section('actions')
    <x-button variant="outline" type="button" icon="upload" x-on:click="$dispatch('open-modal', 'demo-modal')">Open dialog</x-button>
    <x-button type="button" icon="trash-2" variant="danger" x-on:click="$dispatch('open-modal', 'demo-confirm')">Open confirmation</x-button>
@endsection

@section('content')
    <x-tabs :tabs="['actions' => 'Actions', 'forms' => 'Forms', 'data' => 'Data', 'feedback' => 'Feedback']">
        <x-tabs.panel name="actions" class="space-y-4">
            <x-card title="Buttons">
                <div class="flex flex-wrap items-center gap-3">
                    @foreach (['primary', 'secondary', 'outline', 'ghost', 'danger', 'link'] as $variant)
                        <x-button type="button" :variant="$variant">{{ ucfirst($variant) }}</x-button>
                    @endforeach
                    <x-button type="button" size="sm">Small</x-button>
                    <x-button type="button" size="lg">Large</x-button>
                    <x-button type="button" loading>Saving</x-button>
                    <x-tooltip text="Add something"><x-button type="button" size="icon" icon="plus" aria-label="Add" /></x-tooltip>
                    <x-dropdown label="Row actions" align="left">
                        <x-slot:trigger><x-lucide-ellipsis-vertical class="size-4" aria-hidden="true" /></x-slot:trigger>
                        <x-dropdown.item icon="pencil">Edit</x-dropdown.item>
                        <x-dropdown.item icon="copy">Duplicate</x-dropdown.item>
                    </x-dropdown>
                </div>
            </x-card>
        </x-tabs.panel>
        <x-tabs.panel name="forms" x-cloak>
            <x-card title="Form controls">
                <div class="grid max-w-2xl gap-4 sm:grid-cols-2">
                    <x-input name="demo_name" label="Name" hint="Shown to students." />
                    <x-select name="demo_status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" placeholder="Choose" />
                    <div class="sm:col-span-2"><x-textarea name="demo_description" label="Description" /></div>
                    <x-checkbox name="demo_check" label="Negative marking" />
                    <div class="flex gap-4">
                        <x-radio name="demo_radio" value="easy" label="Easy" checked />
                        <x-radio name="demo_radio" value="hard" label="Hard" />
                    </div>
                </div>
            </x-card>
        </x-tabs.panel>
        <x-tabs.panel name="data" x-cloak class="space-y-4">
            <x-table>
                <x-slot:head><tr><th>Badge</th><th>Colour</th></tr></x-slot:head>
                @foreach (['slate', 'green', 'amber', 'red', 'indigo'] as $color)
                    <tr><td><x-badge :color="$color">{{ ucfirst($color) }}</x-badge></td><td>{{ $color }}</td></tr>
                @endforeach
            </x-table>
            <x-empty-state title="No records yet" description="Empty states say what to do next."><x-button type="button" icon="plus">Add record</x-button></x-empty-state>
        </x-tabs.panel>
        <x-tabs.panel name="feedback" x-cloak class="space-y-4">
            @foreach (['success', 'info', 'warning', 'error'] as $type)
                <x-alert :type="$type" :title="ucfirst($type)" dismissible>An example {{ $type }} message.</x-alert>
            @endforeach
            <x-card title="Loading">
                <div class="space-y-3"><x-spinner /><x-skeleton class="w-2/3" /><x-skeleton class="w-1/2" /></div>
            </x-card>
        </x-tabs.panel>
    </x-tabs>

    <x-modal name="demo-modal" title="Dialog" description="Press Escape or click outside to close.">
        <x-input name="demo_dialog" label="A field inside a dialog" />
    </x-modal>
    <x-confirm-dialog name="demo-confirm" title="Delete record?" :action="route('admin.dashboard')" method="GET">
        This is only a demonstration. Nothing is deleted.
    </x-confirm-dialog>
@endsection
