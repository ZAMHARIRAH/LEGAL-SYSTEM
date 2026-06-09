@php $typeClass = match($matter->type){'contract_agreement'=>'badge-contract','advisory'=>'badge-advisory','dispute'=>'badge-dispute',default=>'badge-pending'}; @endphp
<span class="badge {{ $typeClass }}">{{ $matter->typeLabel() }}</span>
<span class="badge {{ str_contains($matter->status,'reject')||str_contains($matter->status,'terminated')?'badge-rejected':((in_array($matter->status, ['completed','advisory_completed','dispute_completed'], true)||str_contains($matter->status,'closed'))?'badge-approved':'badge-pending') }}">{{ $matter->statusLabel() }}</span>
