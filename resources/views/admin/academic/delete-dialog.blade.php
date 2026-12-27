@can('delete', $record)
    <x-confirm-dialog :name="'delete-'.$record->id" :title="'Delete this '.$singular.'?'" :action="route('admin.'.$uri.'.destroy', $record->id)">
        <p class="text-left font-normal whitespace-normal">“{{ $record->name }}” will be removed permanently. Records that are in use cannot be deleted.</p>
    </x-confirm-dialog>
@endcan
