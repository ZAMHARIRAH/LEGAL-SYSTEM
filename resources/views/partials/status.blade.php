@php
  $typeClass = match($matter->type){'contract_agreement'=>'badge-contract','advisory'=>'badge-advisory','dispute'=>'badge-dispute',default=>'badge-pending'};
  $showType = $showType ?? false;
  $usePublicStatus = $usePublicStatus ?? (auth()->check() && auth()->user()->role === 'client');
  $label = $usePublicStatus ? $matter->publicStatusGroup() : $matter->statusLabel();
  $statusClass = match($label){
    'Completed' => 'badge-approved',
    'Job Closed by Admin' => 'badge-rejected',
    'Closed by Admin' => 'badge-rejected',
    'In Progress' => 'badge-contract',
    'Work In Progress' => 'badge-contract',
    'Pending' => 'badge-pending',
    default => (str_contains($matter->status,'reject')||str_contains($matter->status,'terminated')?'badge-rejected':((in_array($matter->status, ['completed','advisory_completed','dispute_completed'], true)||str_contains($matter->status,'closed'))?'badge-approved':'badge-pending')),
  };
@endphp
@if($showType)<span class="badge {{ $typeClass }}">{{ $matter->typeLabel() }}</span>@endif
<span class="badge {{ $statusClass }}">{{ $label }}</span>
