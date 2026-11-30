@foreach(fund_payment_methods($onlyCodes ?? null, $selectedCode ?? null) as $pm)
    <option value="{{ $pm->code }}" @selected((string) ($selectedCode ?? '') === (string) $pm->code)>
        {{ $pm->name }}@if(!empty($showAccount) && $pm->account) ({{ $pm->account->code }} - {{ $pm->account->name }})@endif
    </option>
@endforeach
