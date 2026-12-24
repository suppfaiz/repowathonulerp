@php $formId = $action.'-'.$row->public_id; @endphp
<form id="{{ $formId }}" method="POST" action="{{ route('system.users.'.$action, $row) }}" class="inline" x-data>
    @csrf
    @method($action === 'archive' ? 'DELETE' : 'PATCH')
    <button type="button"
        @click="$dispatch('confirm-action', {
            title: @js($label.' akun '.$row->username.'?'),
            message: @js($message), confirmLabel: @js($label), formId: @js($formId),
            variant: @js($danger ? 'danger' : 'primary')
        })"
        @class(['cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium hover:bg-slate-50', 'text-red-700' => $danger, 'text-emerald-700' => !$danger])>
        {{ $label }}
    </button>
</form>
