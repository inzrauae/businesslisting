{{-- One NIC / passbook photo upload in the agent's "My details" ($doc, $label). --}}
<label class="f-block"><span class="f-label">{{ $label }}</span>
  @if ($agent->{$doc})
    <span class="agent-doc-have">✔ Added · <a class="link" href="{{ route('agent.document', $doc) }}" target="_blank" rel="noopener">View</a> · choose a file below to replace it</span>
  @endif
  <input class="input" type="file" name="{{ $doc }}" accept="image/jpeg,image/png,image/webp,application/pdf" @if (! $agent->{$doc}) required @endif>
  @error($doc)<small class="f-msg">{{ $message }}</small>@enderror
</label>
